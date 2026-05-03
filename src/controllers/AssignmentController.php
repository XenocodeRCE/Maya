<?php

declare(strict_types=1);

namespace Maya\Controllers;

use Maya\Auth;
use Maya\Database;

class AssignmentController
{
    private function db(): Database
    {
        return Database::getInstance();
    }

    // -----------------------------------------------------------------------
    // List
    // -----------------------------------------------------------------------

    public function index(array $params): void
    {
        Auth::requireTeacher();
        $teacherId = Auth::teacherId();
        $db        = $this->db();

        $assignments = $db->fetchAll(
            'SELECT a.*,
                    GROUP_CONCAT(g.name, ", ") AS group_names,
                    COUNT(DISTINCT c.id)                                    AS correction_count,
                    SUM(CASE WHEN c.status = "published" THEN 1 ELSE 0 END) AS published_count
             FROM assignments a
             LEFT JOIN assignment_groups ag ON ag.assignment_id = a.id
             LEFT JOIN groups     g ON g.id = ag.group_id
             LEFT JOIN corrections c ON c.assignment_id = a.id
             WHERE a.teacher_id = ? AND a.is_archived = 0
             GROUP BY a.id
             ORDER BY a.created_at DESC',
            [$teacherId]
        );

        $flash = $_SESSION['flash'] ?? null;
        unset($_SESSION['flash']);
        require __DIR__ . '/../views/assignments/index.php';
    }

    // -----------------------------------------------------------------------
    // Create
    // -----------------------------------------------------------------------

    public function showCreate(array $params): void
    {
        Auth::requireTeacher();
        $teacherId = Auth::teacherId();
        $db        = $this->db();

        $groups    = $db->fetchAll(
            'SELECT id, name FROM groups WHERE teacher_id = ? AND is_archived = 0 ORDER BY name',
            [$teacherId]
        );
        $templates = $db->fetchAll(
            'SELECT id, title FROM assignment_templates WHERE teacher_id = ? AND is_archived = 0 ORDER BY title',
            [$teacherId]
        );

        $error = $_SESSION['flash_error'] ?? null;
        unset($_SESSION['flash_error']);
        require __DIR__ . '/../views/assignments/create.php';
    }

    public function create(array $params): void
    {
        Auth::requireTeacher();
        Auth::verifyCsrf();

        $teacherId = Auth::teacherId();
        $db        = $this->db();

        $title       = trim($_POST['title'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $groupIds    = array_filter(array_map('trim', (array) ($_POST['group_ids'] ?? [])));
        $subject     = trim($_POST['subject'] ?? '');
        $dueDate     = trim($_POST['due_date'] ?? '');
        $evalMode    = in_array($_POST['global_evaluation_mode'] ?? '', ['numerical', 'competency', 'none'])
                        ? $_POST['global_evaluation_mode']
                        : 'numerical';
        $maxPoints   = ($evalMode === 'numerical') ? max(1, (int) ($_POST['global_max_points'] ?? 20)) : 20;
        $criteriaMode  = in_array($_POST['criteria_evaluation_mode'] ?? '', ['numerical', 'competency', 'none'])
                        ? $_POST['criteria_evaluation_mode']
                        : 'none';
        $criteriaMax   = max(1, (int) ($_POST['criteria_max_points'] ?? 5));
        $allowFeedback = isset($_POST['allow_feedback']) ? 1 : 0;
        $allowDownload = isset($_POST['allow_download']) ? 1 : 0;
        $coefficient   = max(0.5, (float) ($_POST['coefficient'] ?? 1));

        if ($title === '') {
            $_SESSION['flash_error'] = 'Le titre est obligatoire.';
            header('Location: /assignments/create');
            exit;
        }

        // Validate group ownership
        $validGroupIds = [];
        foreach ($groupIds as $gid) {
            $g = $db->fetchOne('SELECT id FROM groups WHERE id = ? AND teacher_id = ?', [$gid, $teacherId]);
            if ($g) { $validGroupIds[] = $gid; }
        }
        $primaryGroupId = $validGroupIds[0] ?? null;

        $id  = Database::cuid();
        $now = date('Y-m-d\TH:i:s\Z');

        $db->execute(
            'INSERT INTO assignments
                (id, title, description, subject, teacher_id, group_id, due_date,
                 global_evaluation_mode, global_max_points, coefficient,
                 criteria_evaluation_mode, criteria_max_points,
                 allow_feedback, allow_download, created_at, updated_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
            [
                $id, $title, $description ?: null, $subject ?: null,
                $teacherId, $primaryGroupId, $dueDate ?: null,
                $evalMode, $maxPoints, $coefficient, $criteriaMode, $criteriaMax,
                $allowFeedback, $allowDownload, $now, $now,
            ]
        );

        // Link to selected groups
        foreach ($validGroupIds as $gid) {
            $db->execute(
                'INSERT OR IGNORE INTO assignment_groups (assignment_id, group_id) VALUES (?, ?)',
                [$id, $gid]
            );
        }

        // Criteria rows
        $criteriaNames = $_POST['criteria_name'] ?? [];
        foreach ($criteriaNames as $idx => $cname) {
            $cname = trim($cname);
            if ($cname === '') continue;
            $db->execute(
                'INSERT INTO criteria (id, name, description, max_points, sort_order, color, assignment_id, created_at, updated_at)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)',
                [
                    Database::cuid(),
                    $cname,
                    trim($_POST['criteria_desc'][$idx]  ?? '') ?: null,
                    max(1, (int) ($_POST['criteria_points'][$idx] ?? $criteriaMax)),
                    (int) $idx,
                    $_POST['criteria_color'][$idx] ?? null,
                    $id, $now, $now,
                ]
            );
        }

        $_SESSION['flash'] = ['type' => 'success', 'msg' => "Devoir « $title » créé."];
        header('Location: /assignments/' . $id);
        exit;
    }

    // -----------------------------------------------------------------------
    // Edit
    // -----------------------------------------------------------------------

    public function showEdit(array $params): void
    {
        Auth::requireTeacher();
        $teacherId    = Auth::teacherId();
        $db           = $this->db();
        $assignmentId = $params['id'];

        $assignment = $db->fetchOne(
            'SELECT a.* FROM assignments a WHERE a.id = ? AND a.teacher_id = ?',
            [$assignmentId, $teacherId]
        );
        if (!$assignment) { $this->notFound(); return; }

        $groups = $db->fetchAll(
            'SELECT id, name FROM groups WHERE teacher_id = ? AND is_archived = 0 ORDER BY name',
            [$teacherId]
        );

        $selectedGroupIds = array_column($db->fetchAll(
            'SELECT group_id FROM assignment_groups WHERE assignment_id = ?',
            [$assignmentId]
        ), 'group_id');

        $criteria = $db->fetchAll(
            'SELECT * FROM criteria WHERE assignment_id = ? ORDER BY sort_order',
            [$assignmentId]
        );

        $flash = $_SESSION['flash'] ?? null;
        unset($_SESSION['flash']);
        require __DIR__ . '/../views/assignments/edit.php';
    }

    public function update(array $params): void
    {
        Auth::requireTeacher();
        Auth::verifyCsrf();

        $teacherId    = Auth::teacherId();
        $db           = $this->db();
        $assignmentId = $params['id'];

        $assignment = $db->fetchOne(
            'SELECT id FROM assignments WHERE id = ? AND teacher_id = ?',
            [$assignmentId, $teacherId]
        );
        if (!$assignment) { $this->notFound(); return; }

        $title       = trim($_POST['title'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $groupIds    = array_filter(array_map('trim', (array) ($_POST['group_ids'] ?? [])));
        $subject     = trim($_POST['subject'] ?? '');
        $dueDate     = trim($_POST['due_date'] ?? '');
        $evalMode    = in_array($_POST['global_evaluation_mode'] ?? '', ['numerical', 'competency', 'none'])
                        ? $_POST['global_evaluation_mode'] : 'numerical';
        $maxPoints   = ($evalMode === 'numerical') ? max(1, (int) ($_POST['global_max_points'] ?? 20)) : 20;
        $criteriaMode  = in_array($_POST['criteria_evaluation_mode'] ?? '', ['numerical', 'competency', 'none'])
                        ? $_POST['criteria_evaluation_mode'] : 'none';
        $criteriaMax   = max(1, (int) ($_POST['criteria_max_points'] ?? 5));
        $allowFeedback = isset($_POST['allow_feedback']) ? 1 : 0;
        $allowDownload = isset($_POST['allow_download']) ? 1 : 0;
        $coefficient   = max(0.5, (float) ($_POST['coefficient'] ?? 1));

        if ($title === '') {
            $_SESSION['flash'] = ['type' => 'error', 'msg' => 'Le titre est obligatoire.'];
            header('Location: /assignments/' . $assignmentId . '/edit');
            exit;
        }

        $now = date('Y-m-d\TH:i:s\Z');

        $db->execute(
            'UPDATE assignments SET
                title = ?, description = ?, subject = ?, due_date = ?,
                global_evaluation_mode = ?, global_max_points = ?, coefficient = ?,
                criteria_evaluation_mode = ?, criteria_max_points = ?,
                allow_feedback = ?, allow_download = ?, updated_at = ?
             WHERE id = ? AND teacher_id = ?',
            [
                $title, $description ?: null, $subject ?: null, $dueDate ?: null,
                $evalMode, $maxPoints, $coefficient,
                $criteriaMode, $criteriaMax,
                $allowFeedback, $allowDownload, $now,
                $assignmentId, $teacherId,
            ]
        );

        // Sync groups
        $validGroupIds = [];
        foreach ($groupIds as $gid) {
            $g = $db->fetchOne('SELECT id FROM groups WHERE id = ? AND teacher_id = ?', [$gid, $teacherId]);
            if ($g) $validGroupIds[] = $gid;
        }
        $db->execute('DELETE FROM assignment_groups WHERE assignment_id = ?', [$assignmentId]);
        foreach ($validGroupIds as $gid) {
            $db->execute(
                'INSERT OR IGNORE INTO assignment_groups (assignment_id, group_id) VALUES (?, ?)',
                [$assignmentId, $gid]
            );
        }
        // Keep group_id column in sync with first selected group
        $primaryGroupId = $validGroupIds[0] ?? null;
        $db->execute(
            'UPDATE assignments SET group_id = ? WHERE id = ?',
            [$primaryGroupId, $assignmentId]
        );

        // Sync criteria: update existing, insert new, delete removed (if unused)
        $submittedIds   = $_POST['criteria_id']     ?? [];
        $criteriaNames  = $_POST['criteria_name']   ?? [];
        $criteriaPoints = $_POST['criteria_points'] ?? [];
        $criteriaColors = $_POST['criteria_color']  ?? [];

        // Existing criteria IDs in DB
        $existingCriteria = $db->fetchAll(
            'SELECT id FROM criteria WHERE assignment_id = ?',
            [$assignmentId]
        );
        $existingIds = array_column($existingCriteria, 'id');
        $keptIds     = [];

        foreach ($criteriaNames as $idx => $cname) {
            $cname = trim($cname);
            if ($cname === '') continue;
            $cid    = trim($submittedIds[$idx] ?? '');
            $cpts   = max(1, (int) ($criteriaPoints[$idx] ?? $criteriaMax));
            $ccolor = $criteriaColors[$idx] ?? '#6366f1';

            if ($cid !== '' && in_array($cid, $existingIds, true)) {
                // Update existing
                $db->execute(
                    'UPDATE criteria SET name = ?, max_points = ?, color = ?, sort_order = ?, updated_at = ?
                     WHERE id = ? AND assignment_id = ?',
                    [$cname, $cpts, $ccolor, (int)$idx, $now, $cid, $assignmentId]
                );
                $keptIds[] = $cid;
            } else {
                // Insert new
                $newId = Database::cuid();
                $db->execute(
                    'INSERT INTO criteria (id, name, max_points, color, sort_order, assignment_id, created_at, updated_at)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
                    [$newId, $cname, $cpts, $ccolor, (int)$idx, $assignmentId, $now, $now]
                );
                $keptIds[] = $newId;
            }
        }

        // Delete criteria not kept, but only if they have no grade entries
        foreach ($existingIds as $eid) {
            if (!in_array($eid, $keptIds, true)) {
                $hasGrades = $db->fetchOne(
                    'SELECT COUNT(*) AS n FROM criterion_grades WHERE criterion_id = ?',
                    [$eid]
                );
                if ((int)($hasGrades['n'] ?? 0) === 0) {
                    $db->execute('DELETE FROM criteria WHERE id = ?', [$eid]);
                }
            }
        }

        $_SESSION['flash'] = ['type' => 'success', 'msg' => "Devoir « $title » mis à jour."];
        header('Location: /assignments/' . $assignmentId);
        exit;
    }

    // -----------------------------------------------------------------------
    // Show
    // -----------------------------------------------------------------------

    public function show(array $params): void
    {
        Auth::requireTeacher();
        $teacherId    = Auth::teacherId();
        $db           = $this->db();
        $assignmentId = $params['id'];

        $assignment = $db->fetchOne(
            'SELECT a.* FROM assignments a WHERE a.id = ? AND a.teacher_id = ?',
            [$assignmentId, $teacherId]
        );
        if (!$assignment) { $this->notFound(); return; }

        $assignmentGroups = $db->fetchAll(
            'SELECT g.* FROM groups g
             INNER JOIN assignment_groups ag ON ag.group_id = g.id
             WHERE ag.assignment_id = ?',
            [$assignmentId]
        );

        $criteria = $db->fetchAll(
            'SELECT * FROM criteria WHERE assignment_id = ? ORDER BY sort_order',
            [$assignmentId]
        );

        $corrections = $db->fetchAll(
            'SELECT c.*, s.display_name AS student_name
             FROM corrections c
             INNER JOIN students s ON s.id = c.student_id
             WHERE c.assignment_id = ?
             ORDER BY s.display_name',
            [$assignmentId]
        );

        // Students in linked groups not yet having a correction
        $studentsWithoutCorrection = [];
        if (!empty($assignmentGroups)) {
            $gids = array_column($assignmentGroups, 'id');
            $placeholders = implode(',', array_fill(0, count($gids), '?'));
            $studentsWithoutCorrection = $db->fetchAll(
                "SELECT DISTINCT s.* FROM students s
                 INNER JOIN group_members gm ON gm.student_id = s.id AND gm.group_id IN ($placeholders)
                 WHERE s.id NOT IN (
                     SELECT student_id FROM corrections WHERE assignment_id = ?
                 )
                 ORDER BY s.display_name",
                [...$gids, $assignmentId]
            );
        }

        $flash = $_SESSION['flash'] ?? null;
        unset($_SESSION['flash']);
        require __DIR__ . '/../views/assignments/show.php';
    }

    // -----------------------------------------------------------------------
    // Archive
    // -----------------------------------------------------------------------

    public function archive(array $params): void
    {
        Auth::requireTeacher();
        Auth::verifyCsrf();

        $teacherId = Auth::teacherId();
        $db        = $this->db();

        $db->execute(
            'UPDATE assignments SET is_archived = 1, updated_at = ? WHERE id = ? AND teacher_id = ?',
            [date('Y-m-d\TH:i:s\Z'), $params['id'], $teacherId]
        );

        $_SESSION['flash'] = ['type' => 'success', 'msg' => 'Devoir archivé.'];
        header('Location: /assignments');
        exit;
    }

    public function qrPrint(array $params): void
    {
        Auth::requireTeacher();
        $teacherId    = Auth::teacherId();
        $db           = $this->db();
        $assignmentId = $params['id'];

        $assignment = $db->fetchOne(
            'SELECT a.* FROM assignments a WHERE a.id = ? AND a.teacher_id = ?',
            [$assignmentId, $teacherId]
        );
        if (!$assignment) { $this->notFound(); return; }

        $corrections = $db->fetchAll(
            'SELECT c.id, c.access_code, s.display_name AS student_name
             FROM corrections c
             INNER JOIN students s ON s.id = c.student_id
             WHERE c.assignment_id = ?
             ORDER BY s.display_name',
            [$assignmentId]
        );

        $scheme   = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
        $host     = $_SERVER['HTTP_HOST'] ?? parse_url(APP_URL, PHP_URL_HOST);
        $baseUrl  = $scheme . '://' . $host;

        $pageTitle = 'QR Codes — ' . htmlspecialchars($assignment['title']);
        require __DIR__ . '/../views/assignments/qr_print.php';
    }

    private function notFound(): void
    {
        http_response_code(404);
        echo '<h1>404 — Devoir introuvable</h1>';
    }
}
