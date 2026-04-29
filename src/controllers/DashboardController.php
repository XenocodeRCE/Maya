<?php

declare(strict_types=1);

namespace Maya\Controllers;

use Maya\Auth;
use Maya\Database;
use Maya\Services\DashboardService;

class DashboardController
{
    public function index(array $params): void
    {
        Auth::requireTeacher();
        $teacherId = Auth::teacherId();
        $db        = Database::getInstance();

        // Quick stats
        $stats = [
            'groups'      => (int) ($db->fetchOne(
                'SELECT COUNT(*) AS n FROM groups WHERE teacher_id = ? AND is_archived = 0',
                [$teacherId]
            )['n'] ?? 0),
            'students'    => (int) ($db->fetchOne(
                'SELECT COUNT(*) AS n FROM students WHERE teacher_id = ?',
                [$teacherId]
            )['n'] ?? 0),
            'assignments' => (int) ($db->fetchOne(
                'SELECT COUNT(*) AS n FROM assignments WHERE teacher_id = ? AND is_archived = 0',
                [$teacherId]
            )['n'] ?? 0),
            'corrections_published' => (int) ($db->fetchOne(
                'SELECT COUNT(*) AS n FROM corrections WHERE teacher_id = ? AND status = "published"',
                [$teacherId]
            )['n'] ?? 0),
            'pending_feedback' => (int) ($db->fetchOne(
                'SELECT COUNT(*) AS n FROM corrections
                 WHERE teacher_id = ? AND student_comment IS NOT NULL AND teacher_read_comment = 0',
                [$teacherId]
            )['n'] ?? 0),
        ];

        // Recent corrections
        $recentCorrections = $db->fetchAll(
            'SELECT c.id, c.status, c.updated_at, c.student_id,
                    s.display_name AS student_name, a.title AS assignment_title
             FROM corrections c
             INNER JOIN students   s ON s.id = c.student_id
             INNER JOIN assignments a ON a.id = c.assignment_id
             WHERE c.teacher_id = ?
             ORDER BY c.updated_at DESC
             LIMIT 10',
            [$teacherId]
        );

        $pageTitle = 'Tableau de bord — ' . APP_NAME;
        require __DIR__ . '/../views/dashboard/index.php';
    }

    // -------------------------------------------------------------------------
    // Per-student longitudinal view
    // -------------------------------------------------------------------------

    public function student(array $params): void
    {
        Auth::requireTeacher();
        $teacherId = Auth::teacherId();
        $svc       = new DashboardService();

        $studentInfo = $svc->studentInfo($params['id'], $teacherId);
        if (!$studentInfo) {
            http_response_code(404);
            require __DIR__ . '/../views/errors/404.php';
            return;
        }

        $progressions = $svc->studentProgressions($params['id'], $teacherId);

        // Build Chart.js datasets
        $chartLabels   = [];
        $chartGrades   = [];
        $chartMaxPts   = [];
        $criteriaNames = [];

        $competencyScale = ['not_acquired' => 0, 'in_progress' => 1, 'acquired' => 2, 'exceeds' => 3];

        foreach ($progressions as $c) {
            $chartLabels[] = htmlspecialchars(mb_substr($c['assignment_title'], 0, 20));
            if ($c['global_evaluation_mode'] === 'competency') {
                $chartGrades[] = $c['global_competency_level'] !== null
                    ? $competencyScale[$c['global_competency_level']] ?? null
                    : null;
            } else {
                $chartGrades[] = $c['global_grade'] !== null ? (float)$c['global_grade'] : null;
            }
            $chartMaxPts[] = (int)$c['global_max_points'];
            foreach ($c['criteria'] as $cr) {
                $criteriaNames[$cr['name']] = $cr['color'] ?? '#6366f1';
            }
        }

        // Per-criterion datasets
        $criteriaDatasets = [];
        foreach ($criteriaNames as $name => $color) {
            $points = [];
            foreach ($progressions as $c) {
                $found = null;
                foreach ($c['criteria'] as $cr) {
                    if ($cr['name'] === $name) {
                        if ($cr['grade'] !== null) {
                            $found = (float)$cr['grade'];
                        } elseif ($cr['competency_level'] !== null) {
                            $found = $competencyScale[$cr['competency_level']] ?? null;
                        }
                        break;
                    }
                }
                $points[] = $found;
            }
            $criteriaDatasets[] = [
                'label'  => $name,
                'data'   => $points,
                'color'  => $color,
            ];
        }

        $pageTitle = htmlspecialchars($studentInfo['display_name']) . ' — Suivi — ' . APP_NAME;
        require __DIR__ . '/../views/dashboard/student.php';
    }

    // -------------------------------------------------------------------------
    // Per-group longitudinal view
    // -------------------------------------------------------------------------

    public function group(array $params): void
    {
        Auth::requireTeacher();
        $teacherId = Auth::teacherId();
        $db        = Database::getInstance();
        $svc       = new DashboardService();

        $group = $db->fetchOne(
            'SELECT * FROM groups WHERE id = ? AND teacher_id = ?',
            [$params['id'], $teacherId]
        );
        if (!$group) {
            http_response_code(404);
            require __DIR__ . '/../views/errors/404.php';
            return;
        }

        $assignmentStats = $svc->groupAssignmentStats($params['id'], $teacherId);
        $studentSummary  = $svc->groupStudentSummary($params['id'], $teacherId);

        // Assignment selected for criterion detail
        $selectedAssignmentId = $_GET['assignment'] ?? ($assignmentStats[0]['id'] ?? null);
        $criteriaAverages       = [];
        $gradeDistribution      = [];
        $selectedAssignment     = null;

        if ($selectedAssignmentId) {
            $criteriaAverages  = $svc->criteriaClassAverages($selectedAssignmentId, $teacherId);
            $gradeDistribution = $svc->gradeDistribution($selectedAssignmentId, $teacherId);
            $selectedAssignment = $db->fetchOne(
                'SELECT id, title, global_max_points FROM assignments WHERE id = ? AND teacher_id = ?',
                [$selectedAssignmentId, $teacherId]
            );
        }

        // Class progression chart: one point per assignment (avg grade)
        $classChartLabels = array_map(fn($r) => mb_substr($r['title'], 0, 20), $assignmentStats);
        $classChartAvgs   = array_map(fn($r) => $r['avg_grade'], $assignmentStats);
        $classChartCounts = array_map(fn($r) => $r['count'], $assignmentStats);

        $pageTitle = htmlspecialchars($group['name']) . ' — Suivi classe — ' . APP_NAME;
        require __DIR__ . '/../views/dashboard/group.php';
    }
}
