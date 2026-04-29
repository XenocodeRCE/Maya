<?php

declare(strict_types=1);

namespace Maya\Controllers;

use Maya\Auth;
use Maya\Database;
use Maya\Services\DashboardService;
use Maya\Services\AIService;

/**
 * Bulletin (report card) generation — per-group or per-student.
 * Shows a form to select period, then calls AIService::generateReportCard()
 * for each student in the group.
 */
class BulletinController
{
    // GET /bulletins/:groupId  — show form + existing results
    public function show(array $params): void
    {
        Auth::requireTeacher();
        $teacherId = Auth::teacherId();
        $db        = Database::getInstance();

        $group = $db->fetchOne(
            'SELECT * FROM groups WHERE id = ? AND teacher_id = ?',
            [$params['id'], $teacherId]
        );
        if (!$group) {
            http_response_code(404);
            require __DIR__ . '/../views/errors/404.php';
            return;
        }

        // Default period: current school year
        $year      = (int)date('Y');
        $month     = (int)date('n');
        $schoolYear = $month >= 9 ? $year : $year - 1;

        $defaultFrom = ($schoolYear) . '-09-01';
        $defaultTo   = ($schoolYear + 1) . '-06-30';

        $fromDate = $_GET['from'] ?? $defaultFrom;
        $toDate   = $_GET['to']   ?? $defaultTo;
        $period   = $_GET['period'] ?? 'Année ' . $schoolYear . '-' . ($schoolYear + 1);

        $svc      = new DashboardService();
        $students = $svc->groupStudentsWithSyntheses($group['id'], $teacherId, $fromDate, $toDate);

        // Count students with at least one synthesis
        $studentsWithData = array_filter($students, fn($s) => !empty($s['syntheses']));

        $pageTitle = 'Bulletins — ' . htmlspecialchars($group['name']) . ' — ' . APP_NAME;
        require __DIR__ . '/../views/bulletins/show.php';
    }

    // POST /bulletins/:groupId/generate  — generate appreciations via AI
    public function generate(array $params): void
    {
        Auth::requireTeacher();
        $teacherId = Auth::teacherId();
        $db        = Database::getInstance();

        $group = $db->fetchOne(
            'SELECT * FROM groups WHERE id = ? AND teacher_id = ?',
            [$params['id'], $teacherId]
        );
        if (!$group) { http_response_code(403); return; }

        $fromDate = $_POST['from']   ?? date('Y') . '-09-01';
        $toDate   = $_POST['to']     ?? date('Y') . '-06-30';
        $period   = $_POST['period'] ?? 'Année scolaire';

        $svc      = new DashboardService();
        $ai       = new AIService();
        $students = $svc->groupStudentsWithSyntheses($group['id'], $teacherId, $fromDate, $toDate);

        $results = [];
        foreach ($students as $student) {
            if (empty($student['syntheses'])) {
                $results[] = [
                    'student_id'   => $student['id'],
                    'student_name' => $student['display_name'],
                    'appreciation' => null,
                    'error'        => 'Pas de synthèse IA disponible sur cette période.',
                ];
                continue;
            }

            try {
                $syntheses     = array_column($student['syntheses'], 'ai_suggested_comment');
                $appreciation  = $ai->generateReportCard($syntheses, $student['display_name'], $period);
                $results[] = [
                    'student_id'   => $student['id'],
                    'student_name' => $student['display_name'],
                    'appreciation' => $appreciation,
                    'error'        => null,
                    'correction_count' => count($student['syntheses']),
                ];
            } catch (\Throwable $e) {
                $results[] = [
                    'student_id'   => $student['id'],
                    'student_name' => $student['display_name'],
                    'appreciation' => null,
                    'error'        => 'Erreur IA : ' . $e->getMessage(),
                ];
            }
        }

        $pageTitle = 'Bulletins générés — ' . htmlspecialchars($group['name']) . ' — ' . APP_NAME;
        require __DIR__ . '/../views/bulletins/results.php';
    }
}
