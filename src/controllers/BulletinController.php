<?php

declare(strict_types=1);

namespace Maya\Controllers;

use Maya\Auth;
use Maya\Database;
use Maya\Services\DashboardService;
use Maya\Services\AIService;

class BulletinController
{
    private function group(string $groupId, string $teacherId): ?array
    {
        return Database::getInstance()->fetchOne(
            'SELECT * FROM groups WHERE id = ? AND teacher_id = ?',
            [$groupId, $teacherId]
        );
    }

    // -----------------------------------------------------------------------
    // GET /bulletins/:id  — form + saved bulletins
    // -----------------------------------------------------------------------
    public function show(array $params): void
    {
        Auth::requireTeacher();
        $teacherId = Auth::teacherId();
        $db        = Database::getInstance();

        $group = $this->group($params['id'], $teacherId);
        if (!$group) {
            http_response_code(404);
            require __DIR__ . '/../views/errors/404.php';
            return;
        }

        $year       = (int)date('Y');
        $month      = (int)date('n');
        $schoolYear = $month >= 9 ? $year : $year - 1;

        $defaultFrom = $schoolYear . '-09-01';
        $defaultTo   = ($schoolYear + 1) . '-06-30';

        $fromDate = $_GET['from']   ?? $defaultFrom;
        $toDate   = $_GET['to']     ?? $defaultTo;
        $period   = $_GET['period'] ?? 'Année ' . $schoolYear . '-' . ($schoolYear + 1);

        $svc      = new DashboardService();
        $students = $svc->groupStudentsWithSyntheses($group['id'], $teacherId, $fromDate, $toDate);

        $studentsWithData = array_filter($students, fn($s) => !empty($s['syntheses']));

        // Load saved bulletins for selected period
        $savedBulletins = $db->fetchAll(
            'SELECT b.*, s.display_name AS student_name
             FROM bulletins b
             INNER JOIN students s ON s.id = b.student_id
             WHERE b.group_id = ? AND b.teacher_id = ? AND b.period = ?
             ORDER BY s.display_name ASC',
            [$group['id'], $teacherId, $period]
        );

        // Custom prompt for this teacher
        $teacher      = Auth::teacher();
        $customPrompt = $teacher['bulletin_prompt'] ?? null;

        $flash = $_SESSION['flash'] ?? null;
        unset($_SESSION['flash']);

        $pageTitle = 'Bulletins — ' . htmlspecialchars($group['name']) . ' — ' . APP_NAME;
        require __DIR__ . '/../views/bulletins/show.php';
    }

    // -----------------------------------------------------------------------
    // POST /bulletins/:id/generate  — generate via AI (does NOT auto-save)
    // -----------------------------------------------------------------------
    public function generate(array $params): void
    {
        Auth::requireTeacher();
        $teacherId = Auth::teacherId();
        $db        = Database::getInstance();

        $group = $this->group($params['id'], $teacherId);
        if (!$group) { http_response_code(403); return; }

        $fromDate = $_POST['from']         ?? date('Y') . '-09-01';
        $toDate   = $_POST['to']           ?? date('Y') . '-06-30';
        $period   = $_POST['period']       ?? 'Année scolaire';
        $customPrompt = trim($_POST['custom_prompt'] ?? '');

        $svc      = new DashboardService();
        $ai       = new AIService();
        $students = $svc->groupStudentsWithSyntheses($group['id'], $teacherId, $fromDate, $toDate);

        // Load already-saved bulletins for this period (to show alongside new ones)
        $existingMap = [];
        $existingRows = $db->fetchAll(
            'SELECT * FROM bulletins WHERE group_id = ? AND teacher_id = ? AND period = ?',
            [$group['id'], $teacherId, $period]
        );
        foreach ($existingRows as $row) {
            $existingMap[$row['student_id']] = $row;
        }

        $results = [];
        foreach ($students as $student) {
            if (empty($student['syntheses'])) {
                $results[] = [
                    'student_id'       => $student['id'],
                    'student_name'     => $student['display_name'],
                    'appreciation'     => null,
                    'saved_id'         => $existingMap[$student['id']]['id']         ?? null,
                    'saved_text'       => $existingMap[$student['id']]['appreciation'] ?? null,
                    'error'            => 'Pas de synthèse IA disponible sur cette période.',
                    'correction_count' => 0,
                ];
                continue;
            }
            try {
                $syntheses    = array_column($student['syntheses'], 'ai_suggested_comment');
                $appreciation = $ai->generateReportCard(
                    $syntheses,
                    $student['display_name'],
                    $period,
                    $customPrompt ?: null
                );
                $results[] = [
                    'student_id'       => $student['id'],
                    'student_name'     => $student['display_name'],
                    'appreciation'     => $appreciation,
                    'saved_id'         => $existingMap[$student['id']]['id']           ?? null,
                    'saved_text'       => $existingMap[$student['id']]['appreciation'] ?? null,
                    'error'            => null,
                    'correction_count' => count($student['syntheses']),
                ];
            } catch (\Throwable $e) {
                $results[] = [
                    'student_id'       => $student['id'],
                    'student_name'     => $student['display_name'],
                    'appreciation'     => null,
                    'saved_id'         => $existingMap[$student['id']]['id']           ?? null,
                    'saved_text'       => $existingMap[$student['id']]['appreciation'] ?? null,
                    'error'            => 'Erreur IA : ' . $e->getMessage(),
                    'correction_count' => 0,
                ];
            }
        }

        $pageTitle = 'Bulletins générés — ' . htmlspecialchars($group['name']) . ' — ' . APP_NAME;
        require __DIR__ . '/../views/bulletins/results.php';
    }

    // -----------------------------------------------------------------------
    // POST /bulletins/:id/save  — bulk save all generated appreciations
    // -----------------------------------------------------------------------
    public function save(array $params): void
    {
        Auth::requireTeacher();
        Auth::verifyCsrf();
        $teacherId = Auth::teacherId();
        $db        = Database::getInstance();

        $group = $this->group($params['id'], $teacherId);
        if (!$group) { http_response_code(403); return; }

        $period   = trim($_POST['period']   ?? '');
        $fromDate = trim($_POST['from']     ?? '');
        $toDate   = trim($_POST['to']       ?? '');
        $texts    = $_POST['appreciation']  ?? [];   // [student_id => text]

        if ($period === '') { http_response_code(400); return; }

        $now = date('Y-m-d\TH:i:s\Z');
        foreach ($texts as $studentId => $text) {
            $text = trim($text);
            if ($text === '') continue;

            // Verify student belongs to teacher
            $st = $db->fetchOne(
                'SELECT id FROM students WHERE id = ? AND teacher_id = ?',
                [$studentId, $teacherId]
            );
            if (!$st) continue;

            $existing = $db->fetchOne(
                'SELECT id FROM bulletins WHERE group_id = ? AND student_id = ? AND period = ?',
                [$group['id'], $studentId, $period]
            );
            if ($existing) {
                $db->execute(
                    'UPDATE bulletins SET appreciation = ?, from_date = ?, to_date = ?, updated_at = ? WHERE id = ?',
                    [$text, $fromDate, $toDate, $now, $existing['id']]
                );
            } else {
                $db->execute(
                    'INSERT INTO bulletins (id, group_id, student_id, teacher_id, period, from_date, to_date, appreciation, generated_at, updated_at)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
                    [Database::cuid(), $group['id'], $studentId, $teacherId, $period, $fromDate, $toDate, $text, $now, $now]
                );
            }
        }

        $_SESSION['flash'] = ['type' => 'success', 'msg' => 'Bulletins sauvegardés.'];
        header('Location: /bulletins/' . $group['id'] . '?period=' . urlencode($period) . '&from=' . urlencode($fromDate) . '&to=' . urlencode($toDate));
        exit;
    }

    // -----------------------------------------------------------------------
    // POST /bulletins/:id/bulletin/:bulletinId  — update a single saved bulletin
    // -----------------------------------------------------------------------
    public function updateOne(array $params): void
    {
        Auth::requireTeacher();
        Auth::verifyCsrf();
        $teacherId  = Auth::teacherId();
        $db         = Database::getInstance();
        $bulletinId = $params['bulletinId'];

        $bulletin = $db->fetchOne(
            'SELECT * FROM bulletins WHERE id = ? AND teacher_id = ?',
            [$bulletinId, $teacherId]
        );
        if (!$bulletin) { http_response_code(403); return; }

        $text = trim($_POST['appreciation'] ?? '');
        $now  = date('Y-m-d\TH:i:s\Z');
        $db->execute(
            'UPDATE bulletins SET appreciation = ?, updated_at = ? WHERE id = ?',
            [$text, $now, $bulletinId]
        );

        $_SESSION['flash'] = ['type' => 'success', 'msg' => 'Bulletin mis à jour.'];
        header('Location: /bulletins/' . $bulletin['group_id'] . '?period=' . urlencode($bulletin['period']) . '&from=' . urlencode($bulletin['from_date']) . '&to=' . urlencode($bulletin['to_date']));
        exit;
    }

    // -----------------------------------------------------------------------
    // POST /bulletins/:id/prompt  — save teacher's custom bulletin prompt
    // -----------------------------------------------------------------------
    public function savePrompt(array $params): void
    {
        Auth::requireTeacher();
        Auth::verifyCsrf();
        $teacherId = Auth::teacherId();
        $db        = Database::getInstance();

        $prompt = trim($_POST['bulletin_prompt'] ?? '');
        // If the teacher saved the default prompt verbatim, store null (no override)
        if ($prompt === \Maya\Services\AIService::DEFAULT_BULLETIN_PROMPT) {
            $prompt = '';
        }
        $db->execute(
            'UPDATE teachers SET bulletin_prompt = ?, updated_at = ? WHERE id = ?',
            [$prompt ?: null, date('Y-m-d\TH:i:s\Z'), $teacherId]
        );

        // Redirect back with period params preserved
        $qs = http_build_query(array_intersect_key($_POST, array_flip(['period', 'from', 'to'])));
        header('Location: /bulletins/' . $params['id'] . ($qs ? '?' . $qs : ''));
        exit;
    }
}
