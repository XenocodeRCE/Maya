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
            'SELECT c.id, c.status, c.updated_at, c.student_id, c.student_comment,
                    s.display_name AS student_name, a.title AS assignment_title
             FROM corrections c
             INNER JOIN students   s ON s.id = c.student_id
             INNER JOIN assignments a ON a.id = c.assignment_id
             WHERE c.teacher_id = ?
             ORDER BY c.updated_at DESC
             LIMIT 10',
            [$teacherId]
        );

        // Weekly activity (last 7 days)
        $weekDayKeys = [];
        for ($i = 6; $i >= 0; $i--) {
            $weekDayKeys[] = date('Y-m-d', strtotime("-{$i} days"));
        }
        $dayMap = [1 => 'LUN', 2 => 'MAR', 3 => 'MER', 4 => 'JEU', 5 => 'VEN', 6 => 'SAM', 7 => 'DIM'];

        $updRaw    = $db->fetchAll(
            'SELECT date(updated_at) AS d, COUNT(*) AS n FROM corrections
             WHERE teacher_id = ? AND updated_at >= date("now","-7 days")
             GROUP BY date(updated_at)',
            [$teacherId]
        );
        $pubRaw    = $db->fetchAll(
            'SELECT date(published_at) AS d, COUNT(*) AS n FROM corrections
             WHERE teacher_id = ? AND status = "published" AND published_at >= date("now","-7 days")
             GROUP BY date(published_at)',
            [$teacherId]
        );
        $updMap    = array_column($updRaw, 'n', 'd');
        $pubMap    = array_column($pubRaw, 'n', 'd');

        $weeklyLabels    = [];
        $weeklyUpdated   = [];
        $weeklyPublished = [];
        foreach ($weekDayKeys as $d) {
            $weeklyLabels[]    = $dayMap[(int) date('N', strtotime($d))];
            $weeklyUpdated[]   = (int) ($updMap[$d] ?? 0);
            $weeklyPublished[] = (int) ($pubMap[$d] ?? 0);
        }

        // Monthly corrections (last 6 months)
        $monthNames  = ['01' => 'Jan', '02' => 'Fév', '03' => 'Mar', '04' => 'Avr',
                        '05' => 'Mai', '06' => 'Juin', '07' => 'Juil', '08' => 'Aoû',
                        '09' => 'Sep', '10' => 'Oct', '11' => 'Nov', '12' => 'Déc'];
        $monthlyRaw  = $db->fetchAll(
            'SELECT strftime("%Y-%m", published_at) AS m, COUNT(*) AS n FROM corrections
             WHERE teacher_id = ? AND status = "published"
               AND published_at >= date("now","-6 months")
             GROUP BY m ORDER BY m ASC',
            [$teacherId]
        );
        $monthlyLabels = [];
        $monthlyCounts = [];
        foreach ($monthlyRaw as $row) {
            [, $mon]         = explode('-', $row['m']);
            $monthlyLabels[] = $monthNames[$mon] ?? $row['m'];
            $monthlyCounts[] = (int) $row['n'];
        }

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
        $competencyScale = ['not_acquired' => 0, 'in_progress' => 1, 'acquired' => 2, 'exceeds' => 3];

        // Detect whether both evaluation modes are present
        $modesUsed     = array_unique(array_column($progressions, 'global_evaluation_mode'));
        $hasNumeric    = in_array('numeric',    $modesUsed, true) || (!in_array('competency', $modesUsed, true));
        $hasCompetency = in_array('competency', $modesUsed, true);
        $isMixed       = $hasNumeric && $hasCompetency;

        // Shared x-axis labels (one per correction)
        $chartLabels  = [];
        // Numeric chart data (null where the correction is competency-based)
        $chartGrades  = [];
        $chartMaxPts  = [];
        // Competency chart data (null where the correction is numeric)
        $chartGradesComp = [];

        $criteriaNames = [];

        foreach ($progressions as $c) {
            $chartLabels[] = htmlspecialchars(mb_substr($c['assignment_title'], 0, 20));
            $chartMaxPts[] = (int)$c['global_max_points'];

            if ($c['global_evaluation_mode'] === 'competency') {
                $compVal = $c['global_competency_level'] !== null
                    ? ($competencyScale[$c['global_competency_level']] ?? null)
                    : null;
                $chartGrades[]     = $isMixed ? null : $compVal;
                $chartGradesComp[] = $compVal;
            } else {
                $numVal = $c['global_grade'] !== null ? (float)$c['global_grade'] : null;
                $chartGrades[]     = $numVal;
                $chartGradesComp[] = $isMixed ? null : null;
            }

            foreach ($c['criteria'] as $cr) {
                $criteriaNames[$cr['name']] = $cr['color'] ?? '#6366f1';
            }
        }

        // Per-criterion datasets (keep only criteria of the dominant mode to avoid mixing)
        // If mixed: split criteria datasets by mode as well
        $criteriaDatasets     = [];  // numeric criteria
        $criteriaDatasetsCom  = [];  // competency criteria (only used when $isMixed)

        foreach ($criteriaNames as $name => $color) {
            $numPoints  = [];
            $compPoints = [];
            $hasNum     = false;
            $hasCom     = false;

            foreach ($progressions as $c) {
                $numFound  = null;
                $compFound = null;
                foreach ($c['criteria'] as $cr) {
                    if ($cr['name'] === $name) {
                        if ($cr['grade'] !== null) {
                            $numFound = (float)$cr['grade'];
                            $hasNum   = true;
                        } elseif ($cr['competency_level'] !== null) {
                            $compFound = $competencyScale[$cr['competency_level']] ?? null;
                            $hasCom    = true;
                        }
                        break;
                    }
                }
                $numPoints[]  = $numFound;
                $compPoints[] = $compFound;
            }

            if ($hasNum) {
                $criteriaDatasets[] = ['label' => $name, 'data' => $numPoints, 'color' => $color];
            }
            if ($hasCom && $isMixed) {
                $criteriaDatasetsCom[] = ['label' => $name, 'data' => $compPoints, 'color' => $color];
            } elseif ($hasCom && !$isMixed) {
                $criteriaDatasets[] = ['label' => $name, 'data' => $compPoints, 'color' => $color];
            }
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
        $criteriaAverages         = [];
        $criteriaCompMap          = [];
        $gradeDistribution        = [];
        $selectedAssignment       = null;

        if ($selectedAssignmentId) {
            $criteriaAverages  = $svc->criteriaClassAverages($selectedAssignmentId, $teacherId);
            $gradeDistribution = $svc->gradeDistribution($selectedAssignmentId, $teacherId);
            $selectedAssignment = $db->fetchOne(
                'SELECT id, title, global_max_points, global_evaluation_mode FROM assignments WHERE id = ? AND teacher_id = ?',
                [$selectedAssignmentId, $teacherId]
            );
            // Pivot competency distribution by criterion id → level → count
            $compDist = $svc->criteriaCompetencyDistribution($selectedAssignmentId, $teacherId);
            foreach ($compDist as $row) {
                $criteriaCompMap[$row['id']][$row['competency_level']] = (int)$row['count'];
            }
        }

        // Group KPI stats derived from already-loaded data
        $totalStudents = count($studentSummary);
        $participating = count(array_filter($studentSummary, fn($s) => (int)$s['total_corrections'] > 0));
        $allAvgs       = array_filter(array_column($studentSummary, 'avg_grade'), fn($v) => $v !== null);
        $globalAvg     = $allAvgs ? round(array_sum($allAvgs) / count($allAvgs), 1) : null;
        $totalListens  = (int) array_sum(array_column($studentSummary, 'total_listens'));
        $totalCorr     = (int) array_sum(array_column($studentSummary, 'total_corrections'));
        $feedbackCount = (int) array_sum(array_column($studentSummary, 'feedback_count'));

        $groupKpi = [
            'total_corrections' => $totalCorr,
            'participating'     => $participating,
            'total_students'    => $totalStudents,
            'global_avg'        => $globalAvg,
            'total_listens'     => $totalListens,
            'num_assignments'   => count($assignmentStats),
            'feedback_count'    => $feedbackCount,
        ];

        // Class progression chart: one point per assignment (avg grade)
        $classChartLabels = array_map(fn($r) => mb_substr($r['title'], 0, 20), $assignmentStats);
        $classChartAvgs   = array_map(fn($r) => $r['avg_grade'], $assignmentStats);
        $classChartCounts = array_map(fn($r) => $r['count'], $assignmentStats);

        $pageTitle = htmlspecialchars($group['name']) . ' — Suivi classe — ' . APP_NAME;
        require __DIR__ . '/../views/dashboard/group.php';
    }
}
