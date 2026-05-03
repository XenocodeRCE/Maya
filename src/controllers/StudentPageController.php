<?php

declare(strict_types=1);

namespace Maya\Controllers;

use Maya\Database;

/**
 * StudentPageController — Public page (no teacher auth required).
 *
 * Accessed via /s/:code  (QR code or direct link).
 */
class StudentPageController
{
    private function db(): Database
    {
        return Database::getInstance();
    }

    public function home(array $params): void
    {
        // If a code is submitted via GET, redirect directly
        $code = strtoupper(trim($_GET['code'] ?? ''));
        if ($code !== '') {
            header('Location: /s/' . rawurlencode($code));
            exit;
        }
        $pageTitle = 'Accéder à ma correction';
        require __DIR__ . '/../views/student/home.php';
    }

    public function show(array $params): void
    {
        $db   = $this->db();
        $code = strtoupper(trim($params['code'] ?? ''));

        $correction = $db->fetchOne(
            'SELECT c.*,
                    s.display_name AS student_name,
                    a.title        AS assignment_title,
                    a.allow_feedback,
                    a.allow_download,
                    a.global_max_points,
                    a.global_evaluation_mode,
                    a.criteria_evaluation_mode
             FROM corrections c
             INNER JOIN students    s ON s.id = c.student_id
             INNER JOIN assignments a ON a.id = c.assignment_id
             WHERE c.access_code = ? AND c.status = "published"',
            [$code]
        );

        if (!$correction) {
            http_response_code(404);
            $pageTitle = 'Correction introuvable';
            require __DIR__ . '/../views/errors/404.php';
            return;
        }

        // Record first view
        if (!$correction['viewed_at']) {
            $db->execute(
                'UPDATE corrections SET viewed_at = ?, updated_at = ? WHERE id = ?',
                [date('Y-m-d\TH:i:s\Z'), date('Y-m-d\TH:i:s\Z'), $correction['id']]
            );
        }

        $criteria = $db->fetchAll(
            'SELECT cr.*, cg.grade, cg.competency_level, cg.comment,
                    cg.ai_suggested_grade, cg.ai_suggested_comment
             FROM criteria cr
             LEFT JOIN criterion_grades cg ON cg.criterion_id = cr.id AND cg.correction_id = ?
             WHERE cr.assignment_id = ?
             ORDER BY cr.sort_order',
            [$correction['id'], $correction['assignment_id']]
        );

        $timeline = $db->fetchAll(
            'SELECT ti.*, seg.source_url, seg.duration AS seg_duration, seg.mime_type
             FROM audio_timeline_items ti
             INNER JOIN audio_segments seg ON seg.id = ti.segment_id
             WHERE ti.correction_id = ?
             ORDER BY ti.sort_order',
            [$correction['id']]
        );

        $listenEvent = $db->fetchOne(
            'SELECT * FROM listen_events WHERE correction_id = ?',
            [$correction['id']]
        );

        $flash = $_SESSION['flash'] ?? null;
        unset($_SESSION['flash']);

        // Attached remediation folios (titles + ids only)
        $attachedFolios = $db->fetchAll(
            'SELECT f.id, f.code, f.title
             FROM folios f
             INNER JOIN correction_folios cf ON cf.folio_id = f.id
             WHERE cf.correction_id = ?
             ORDER BY f.sort_order ASC, f.code ASC',
            [$correction['id']]
        );

        $pageTitle = 'Correction de ' . htmlspecialchars($correction['student_name']);
        $bodyClass = 'student-page';
        require __DIR__ . '/../views/student/show.php';
    }

    public function submitFeedback(array $params): void
    {
        \Maya\Auth::verifyCsrf();
        $db   = $this->db();
        $code = strtoupper(trim($params['code'] ?? ''));

        $correction = $db->fetchOne(
            'SELECT c.id, a.allow_feedback
             FROM corrections c
             INNER JOIN assignments a ON a.id = c.assignment_id
             WHERE c.access_code = ? AND c.status = "published"',
            [$code]
        );

        if (!$correction || !$correction['allow_feedback']) {
            header('Location: /s/' . rawurlencode($code));
            exit;
        }

        $comment = trim($_POST['comment'] ?? '');
        if ($comment !== '') {
            $now = date('Y-m-d\TH:i:s\Z');
            // Accumulate messages as JSON array (backward-compat: legacy plain text wrapped)
            $existing = $correction['student_comment'] ?? null;
            $messages = [];
            if ($existing !== null) {
                $decoded = json_decode($existing, true);
                if (is_array($decoded)) {
                    $messages = $decoded;
                } else {
                    $messages[] = ['msg' => $existing, 'at' => $correction['student_commented_at'] ?? $now];
                }
            }
            $messages[] = ['msg' => substr($comment, 0, 2000), 'at' => $now];
            $db->execute(
                'UPDATE corrections
                 SET student_comment = ?, student_commented_at = ?, teacher_read_comment = 0, updated_at = ?
                 WHERE id = ?',
                [json_encode($messages, JSON_UNESCAPED_UNICODE), $now, $now, $correction['id']]
            );
        }

        $_SESSION['flash'] = ['type' => 'success', 'msg' => 'Votre message a été envoyé à l\'enseignant.'];
        header('Location: /s/' . rawurlencode($code));
        exit;
    }

    public function trackListen(array $params): void
    {
        header('Content-Type: application/json');
        $db   = $this->db();
        $code = strtoupper(trim($params['code'] ?? ''));

        $correction = $db->fetchOne(
            'SELECT id FROM corrections WHERE access_code = ? AND status = "published"',
            [$code]
        );
        if (!$correction) {
            echo json_encode(['ok' => false]);
            return;
        }

        $correctionId = $correction['id'];
        $now          = date('Y-m-d\TH:i:s\Z');
        $existing     = $db->fetchOne(
            'SELECT * FROM listen_events WHERE correction_id = ?',
            [$correctionId]
        );

        if ($existing) {
            $db->execute(
                'UPDATE listen_events
                 SET listen_count = listen_count + 1, last_listened_at = ?, updated_at = ?
                 WHERE correction_id = ?',
                [$now, $now, $correctionId]
            );
        } else {
            $db->execute(
                'INSERT INTO listen_events (id, correction_id, listen_count, first_listened_at, last_listened_at)
                 VALUES (?, ?, 1, ?, ?)',
                [Database::cuid(), $correctionId, $now, $now]
            );
        }

        $reaction = $_POST['reaction'] ?? null;
        if ($reaction && in_array($reaction, ['understood', 'confused', 'noted'], true)) {
            $db->execute(
                'UPDATE listen_events SET reaction = ? WHERE correction_id = ?',
                [$reaction, $correctionId]
            );
        }

        // Track full listen
        $listenedFull = ($_POST['listened_full'] ?? '') === '1';
        if ($listenedFull) {
            $db->execute(
                'UPDATE listen_events SET listened_full = 1, listened_full_at = ? WHERE correction_id = ? AND listened_full = 0',
                [$now, $correctionId]
            );
        }

        echo json_encode(['ok' => true]);
    }
}
