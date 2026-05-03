<?php

declare(strict_types=1);

namespace Maya\Controllers;

use Maya\Auth;
use Maya\Database;

/**
 * CorrectionController — Phase 2 (audio recording & editing).
 *
 * Methods showCreate, create, show, and publish are stubbed here.
 * Full implementation (audio upload, waveform editor, AI pipeline)
 * is added in Phase 2.
 */
class CorrectionController
{
    private function db(): Database
    {
        return Database::getInstance();
    }

    // -----------------------------------------------------------------------
    // Create (stub — redirects to full recorder once Phase 2 is ready)
    // -----------------------------------------------------------------------

    public function showCreate(array $params): void
    {
        Auth::requireTeacher();
        $teacherId    = Auth::teacherId();
        $db           = $this->db();
        $assignmentId = $_GET['assignment_id'] ?? '';
        $studentId    = $_GET['student_id'] ?? '';

        // Validate ownership
        $assignment = $assignmentId ? $db->fetchOne(
            'SELECT * FROM assignments WHERE id = ? AND teacher_id = ?',
            [$assignmentId, $teacherId]
        ) : null;

        $students = $teacherId ? $db->fetchAll(
            'SELECT * FROM students WHERE teacher_id = ? ORDER BY display_name',
            [$teacherId]
        ) : [];

        $criteria = $assignmentId ? $db->fetchAll(
            'SELECT * FROM criteria WHERE assignment_id = ? ORDER BY sort_order',
            [$assignmentId]
        ) : [];

        $groups = $db->fetchAll(
            'SELECT * FROM groups WHERE teacher_id = ? AND is_archived = 0 ORDER BY name',
            [$teacherId]
        );

        $assignments = $db->fetchAll(
            'SELECT * FROM assignments WHERE teacher_id = ? AND is_archived = 0 ORDER BY created_at DESC',
            [$teacherId]
        );

        $pageTitle = 'Nouvelle correction — ' . APP_NAME;
        $bodyClass = 'app-page';
        require __DIR__ . '/../views/corrections/create.php';
    }

    public function create(array $params): void
    {
        Auth::requireTeacher();
        Auth::verifyCsrf();

        $teacherId    = Auth::teacherId();
        $db           = $this->db();
        $assignmentId = $_POST['assignment_id'] ?? '';
        $studentId    = $_POST['student_id'] ?? '';

        // Validate
        $assignment = $db->fetchOne(
            'SELECT * FROM assignments WHERE id = ? AND teacher_id = ?',
            [$assignmentId, $teacherId]
        );
        $student = $db->fetchOne(
            'SELECT * FROM students WHERE id = ? AND teacher_id = ?',
            [$studentId, $teacherId]
        );

        if (!$assignment || !$student) {
            http_response_code(400);
            echo 'Paramètres invalides.';
            return;
        }

        // Check for existing correction
        $existing = $db->fetchOne(
            'SELECT id FROM corrections WHERE assignment_id = ? AND student_id = ?',
            [$assignmentId, $studentId]
        );
        if ($existing) {
            header('Location: /corrections/' . $existing['id']);
            exit;
        }

        $id   = Database::cuid();
        $code = self::generateAccessCode($db);
        $now  = date('Y-m-d\TH:i:s\Z');

        $db->execute(
            'INSERT INTO corrections
                (id, status, access_code, assignment_id, student_id, teacher_id, created_at, updated_at)
             VALUES (?, "draft", ?, ?, ?, ?, ?, ?)',
            [$id, $code, $assignmentId, $studentId, $teacherId, $now, $now]
        );

        // Pre-create criterion_grades rows
        $criteria = $db->fetchAll(
            'SELECT id FROM criteria WHERE assignment_id = ?',
            [$assignmentId]
        );
        foreach ($criteria as $criterion) {
            $db->execute(
                'INSERT INTO criterion_grades (id, correction_id, criterion_id) VALUES (?, ?, ?)',
                [Database::cuid(), $id, $criterion['id']]
            );
        }

        header('Location: /corrections/' . $id);
        exit;
    }

    // -----------------------------------------------------------------------
    // Show — full correction editor
    // -----------------------------------------------------------------------

    public function show(array $params): void
    {
        Auth::requireTeacher();
        $teacherId    = Auth::teacherId();
        $db           = $this->db();
        $correctionId = $params['id'];

        $correction = $db->fetchOne(
            'SELECT c.*,
                    s.display_name AS student_name,
                    a.title        AS assignment_title,
                    a.global_max_points,
                    a.global_evaluation_mode,
                    a.criteria_max_points,
                    a.criteria_evaluation_mode,
                    a.allow_feedback,
                    a.allow_download
             FROM corrections c
             INNER JOIN students    s ON s.id = c.student_id
             INNER JOIN assignments a ON a.id = c.assignment_id
             WHERE c.id = ? AND c.teacher_id = ?',
            [$correctionId, $teacherId]
        );
        if (!$correction) { $this->notFound(); return; }

        $criteria = $db->fetchAll(
            'SELECT cr.*, cg.grade, cg.competency_level, cg.comment,
                    cg.ai_suggested_grade, cg.ai_suggested_comment
             FROM criteria cr
             LEFT JOIN criterion_grades cg ON cg.criterion_id = cr.id AND cg.correction_id = ?
             WHERE cr.assignment_id = ?
             ORDER BY cr.sort_order',
            [$correctionId, $correction['assignment_id']]
        );

        $segments = $db->fetchAll(
            'SELECT * FROM audio_segments WHERE correction_id = ? ORDER BY created_at',
            [$correctionId]
        );

        $timeline = $db->fetchAll(
            'SELECT ti.*, seg.source_url, seg.duration AS seg_duration
             FROM audio_timeline_items ti
             INNER JOIN audio_segments seg ON seg.id = ti.segment_id
             WHERE ti.correction_id = ?
             ORDER BY ti.sort_order',
            [$correctionId]
        );

        $markers = $db->fetchAll(
            'SELECT * FROM audio_markers WHERE correction_id = ? ORDER BY time_pos',
            [$correctionId]
        );

        $flash = $_SESSION['flash'] ?? null;
        unset($_SESSION['flash']);

        $listenEvent = $db->fetchOne(
            'SELECT * FROM listen_events WHERE correction_id = ?',
            [$correctionId]
        );

        // Folios attached to this correction
        $attachedFolios = $db->fetchAll(
            'SELECT f.id, f.code, f.title
             FROM folios f
             INNER JOIN correction_folios cf ON cf.folio_id = f.id
             WHERE cf.correction_id = ?
             ORDER BY f.sort_order ASC, f.code ASC',
            [$correctionId]
        );

        $pageTitle = htmlspecialchars($correction['student_name']) . ' — ' . APP_NAME;
        $bodyClass = 'app-page correction-page';
        require __DIR__ . '/../views/corrections/show.php';
    }

    // -----------------------------------------------------------------------
    // Publish
    // -----------------------------------------------------------------------

    public function publish(array $params): void
    {
        Auth::requireTeacher();
        Auth::verifyCsrf();

        $teacherId    = Auth::teacherId();
        $db           = $this->db();
        $correctionId = $params['id'];

        $correction = $db->fetchOne(
            'SELECT id, status FROM corrections WHERE id = ? AND teacher_id = ?',
            [$correctionId, $teacherId]
        );
        if (!$correction) { $this->notFound(); return; }

        $now = date('Y-m-d\TH:i:s\Z');
        $db->execute(
            'UPDATE corrections SET status = "published", published_at = ?, updated_at = ? WHERE id = ?',
            [$now, $now, $correctionId]
        );

        // Save grades if submitted
        $globalGrade   = trim($_POST['global_grade'] ?? '');
        $globalComment = trim($_POST['global_comment'] ?? '');

        // Criterion grades
        $correction = $db->fetchOne(
            'SELECT a.criteria_evaluation_mode, a.global_evaluation_mode
             FROM corrections c INNER JOIN assignments a ON a.id = c.assignment_id
             WHERE c.id = ?',
            [$correctionId]
        );
        $criteriaMode = $correction['criteria_evaluation_mode'] ?? 'numerical';
        $globalMode   = $correction['global_evaluation_mode']   ?? 'numerical';

        $cGrades   = $_POST['criterion_grade'] ?? [];
        $cComments = $_POST['criterion_comment'] ?? [];
        foreach ($cGrades as $criterionId => $value) {
            if ($criteriaMode === 'competency') {
                $db->execute(
                    'UPDATE criterion_grades SET competency_level = ?, comment = ?
                     WHERE correction_id = ? AND criterion_id = ?',
                    [$value !== '' ? $value : null,
                     trim($cComments[$criterionId] ?? '') ?: null,
                     $correctionId, $criterionId]
                );
            } else {
                $db->execute(
                    'UPDATE criterion_grades SET grade = ?, comment = ?
                     WHERE correction_id = ? AND criterion_id = ?',
                    [$value !== '' ? (float)$value : null,
                     trim($cComments[$criterionId] ?? '') ?: null,
                     $correctionId, $criterionId]
                );
            }
        }

        // Global grade/competency
        if ($globalMode === 'competency') {
            $db->execute(
                'UPDATE corrections SET global_competency_level = ?, global_comment = ?, updated_at = ? WHERE id = ?',
                [$globalGrade ?: null, $globalComment ?: null, $now, $correctionId]
            );
        } else {
            $db->execute(
                'UPDATE corrections SET global_grade = ?, global_comment = ?, updated_at = ? WHERE id = ?',
                [$globalGrade !== '' ? (float)$globalGrade : null, $globalComment ?: null, $now, $correctionId]
            );
        }

        $_SESSION['flash'] = ['type' => 'success', 'msg' => 'Correction publiée. L\'élève peut maintenant y accéder.'];
        header('Location: /corrections/' . $correctionId);
        exit;
    }

    public function replyComment(array $params): void
    {
        Auth::requireTeacher();
        Auth::verifyCsrf();

        $teacherId    = Auth::teacherId();
        $db           = $this->db();
        $correctionId = $params['id'];

        $correction = $db->fetchOne(
            'SELECT id FROM corrections WHERE id = ? AND teacher_id = ?',
            [$correctionId, $teacherId]
        );
        if (!$correction) { $this->notFound(); return; }

        $reply = trim($_POST['teacher_reply'] ?? '');
        $db->execute(
            'UPDATE corrections SET teacher_reply = ?, teacher_replied_at = ?, teacher_read_comment = 1, updated_at = ? WHERE id = ?',
            [$reply ?: null, $reply ? date('Y-m-d\TH:i:s\Z') : null, date('Y-m-d\TH:i:s\Z'), $correctionId]
        );

        $_SESSION['flash'] = ['type' => 'success', 'msg' => 'Réponse envoyée.'];
        header('Location: /corrections/' . $correctionId);
        exit;
    }

    // -----------------------------------------------------------------------
    // API: save grades (AJAX, JSON response)
    // -----------------------------------------------------------------------

    public function saveGrades(array $params): void
    {
        header('Content-Type: application/json; charset=utf-8');
        Auth::requireTeacher();
        Auth::verifyCsrf();

        $teacherId    = Auth::teacherId();
        $db           = $this->db();
        $correctionId = $params['id'];

        $correction = $db->fetchOne(
            'SELECT c.id, a.criteria_evaluation_mode, a.global_evaluation_mode
             FROM corrections c
             INNER JOIN assignments a ON a.id = c.assignment_id
             WHERE c.id = ? AND c.teacher_id = ?',
            [$correctionId, $teacherId]
        );
        if (!$correction) {
            http_response_code(404);
            echo json_encode(['error' => 'Correction introuvable']);
            return;
        }

        $now          = date('Y-m-d\TH:i:s\Z');
        $criteriaMode = $correction['criteria_evaluation_mode'] ?? 'numerical';
        $globalMode   = $correction['global_evaluation_mode']   ?? 'numerical';

        // Criterion grades
        $cGrades = $_POST['criterion_grade'] ?? [];
        foreach ($cGrades as $criterionId => $value) {
            if ($criteriaMode === 'competency') {
                $db->execute(
                    'UPDATE criterion_grades SET competency_level = ?
                     WHERE correction_id = ? AND criterion_id = ?',
                    [$value !== '' ? $value : null, $correctionId, $criterionId]
                );
            } else {
                $db->execute(
                    'UPDATE criterion_grades SET grade = ?
                     WHERE correction_id = ? AND criterion_id = ?',
                    [$value !== '' ? (float)$value : null, $correctionId, $criterionId]
                );
            }
        }

        // Global grade / competency
        $globalGrade   = $_POST['global_grade']   ?? null;
        $globalComment = $_POST['global_comment'] ?? null;

        $updates = ['updated_at = ?'];
        $binds   = [$now];

        if ($globalGrade !== null) {
            if ($globalMode === 'competency') {
                $updates[] = 'global_competency_level = ?';
                $binds[]   = $globalGrade !== '' ? $globalGrade : null;
            } else {
                $updates[] = 'global_grade = ?';
                $binds[]   = $globalGrade !== '' ? (float)$globalGrade : null;
            }
        }
        if ($globalComment !== null) {
            $updates[] = 'global_comment = ?';
            $binds[]   = $globalComment !== '' ? $globalComment : null;
        }

        $binds[] = $correctionId;
        $db->execute(
            'UPDATE corrections SET ' . implode(', ', $updates) . ' WHERE id = ?',
            $binds
        );

        echo json_encode(['ok' => true]);
    }

    // -----------------------------------------------------------------------
    // Helpers
    // -----------------------------------------------------------------------

    private static function generateAccessCode(Database $db): string
    {
        do {
            $code = strtoupper(bin2hex(random_bytes(3))); // 6-char hex
            $exists = $db->fetchOne(
                'SELECT id FROM corrections WHERE access_code = ?',
                [$code]
            );
        } while ($exists);
        return $code;
    }

    private function notFound(): void
    {
        http_response_code(404);
        require __DIR__ . '/../views/errors/404.php';
    }
}
