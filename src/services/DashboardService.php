<?php

declare(strict_types=1);

namespace Maya\Services;

use Maya\Database;

/**
 * DashboardService — aggregations for longitudinal progress views.
 */
class DashboardService
{
    private Database $db;

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    // -------------------------------------------------------------------------
    // Per-student: one row per published correction, ordered by date
    // -------------------------------------------------------------------------

    /**
     * Returns all published corrections for a student (belonging to this teacher),
     * with their global grade and per-criterion grades.
     */
    public function studentProgressions(string $studentId, string $teacherId): array
    {
        $corrections = $this->db->fetchAll(
            'SELECT c.id, c.published_at, c.global_grade, c.global_competency_level,
                    a.global_evaluation_mode, a.global_max_points,
                    a.title AS assignment_title, a.id AS assignment_id
             FROM corrections c
             INNER JOIN assignments a ON a.id = c.assignment_id
             WHERE c.student_id = ? AND c.teacher_id = ? AND c.status = "published"
             ORDER BY c.published_at ASC',
            [$studentId, $teacherId]
        );

        if (!$corrections) return [];

        // Attach per-criterion grades for each correction
        foreach ($corrections as &$corr) {
            $corr['criteria'] = $this->db->fetchAll(
                'SELECT cr.name, cr.color, cr.max_points, cg.grade, cg.competency_level
                 FROM criterion_grades cg
                 INNER JOIN criteria cr ON cr.id = cg.criterion_id
                 WHERE cg.correction_id = ?
                 ORDER BY cr.sort_order',
                [$corr['id']]
            );
        }
        unset($corr);

        return $corrections;
    }

    /**
     * Returns student info + group memberships.
     */
    public function studentInfo(string $studentId, string $teacherId): ?array
    {
        $student = $this->db->fetchOne(
            'SELECT s.*, COUNT(DISTINCT c.id) AS total_corrections,
                    COUNT(DISTINCT CASE WHEN c.status = "published" THEN c.id END) AS published_corrections
             FROM students s
             LEFT JOIN corrections c ON c.student_id = s.id AND c.teacher_id = ?
             WHERE s.id = ? AND s.teacher_id = ?
             GROUP BY s.id',
            [$teacherId, $studentId, $teacherId]
        );
        if (!$student) return null;

        $student['groups'] = $this->db->fetchAll(
            'SELECT g.id, g.name FROM groups g
             INNER JOIN group_members gm ON gm.group_id = g.id
             WHERE gm.student_id = ? AND g.teacher_id = ?',
            [$studentId, $teacherId]
        );

        return $student;
    }

    // -------------------------------------------------------------------------
    // Per-group: class-level aggregations
    // -------------------------------------------------------------------------

    /**
     * Returns per-assignment class statistics (mean, min, max, count) for a group.
     * Only considers numerical grades on published corrections.
     */
    public function groupAssignmentStats(string $groupId, string $teacherId): array
    {
        return $this->db->fetchAll(
            'SELECT a.id, a.title, a.global_max_points,
                    COUNT(c.id)           AS count,
                    ROUND(AVG(CAST(c.global_grade AS REAL)), 2) AS avg_grade,
                    MIN(CAST(c.global_grade AS REAL))           AS min_grade,
                    MAX(CAST(c.global_grade AS REAL))           AS max_grade,
                    ROUND(AVG(le.listen_count), 1)              AS avg_listens
             FROM assignments a
             INNER JOIN corrections c ON c.assignment_id = a.id
                        AND c.status = "published"
                        AND c.global_grade IS NOT NULL
             INNER JOIN group_members gm ON gm.student_id = c.student_id AND gm.group_id = ?
             LEFT  JOIN listen_events le ON le.correction_id = c.id
             WHERE a.teacher_id = ?
             GROUP BY a.id
             ORDER BY a.created_at DESC',
            [$groupId, $teacherId]
        );
    }

    /**
     * Grade distribution for a given assignment (for histogram).
     */
    public function gradeDistribution(string $assignmentId, string $teacherId): array
    {
        $rows = $this->db->fetchAll(
            'SELECT c.global_grade, a.global_max_points,
                    s.display_name AS student_name
             FROM corrections c
             INNER JOIN students s ON s.id = c.student_id
             INNER JOIN assignments a ON a.id = c.assignment_id
             WHERE c.assignment_id = ? AND c.teacher_id = ?
               AND c.status = "published" AND c.global_grade IS NOT NULL
             ORDER BY CAST(c.global_grade AS REAL) ASC',
            [$assignmentId, $teacherId]
        );

        return $rows;
    }

    /**
     * Per-criterion class averages for a given assignment.
     * Includes both numeric grades and competency-level criteria.
     */
    public function criteriaClassAverages(string $assignmentId, string $teacherId): array
    {
        return $this->db->fetchAll(
            'SELECT cr.id, cr.name, cr.color, cr.max_points,
                    ROUND(AVG(CAST(cg.grade AS REAL)), 2) AS avg_grade,
                    COUNT(CASE WHEN cg.grade IS NOT NULL THEN 1 END)             AS grade_count,
                    COUNT(CASE WHEN cg.competency_level IS NOT NULL THEN 1 END)  AS comp_count
             FROM criterion_grades cg
             INNER JOIN criteria cr ON cr.id = cg.criterion_id
             INNER JOIN corrections c ON c.id = cg.correction_id
             WHERE c.assignment_id = ? AND c.teacher_id = ?
               AND c.status = "published"
               AND (cg.grade IS NOT NULL OR cg.competency_level IS NOT NULL)
             GROUP BY cr.id
             ORDER BY cr.sort_order',
            [$assignmentId, $teacherId]
        );
    }

    /**
     * Competency level counts per criterion for an assignment.
     */
    public function criteriaCompetencyDistribution(string $assignmentId, string $teacherId): array
    {
        return $this->db->fetchAll(
            'SELECT cr.id, cr.name, cr.color,
                    cg.competency_level,
                    COUNT(*) AS count
             FROM criterion_grades cg
             INNER JOIN criteria cr ON cr.id = cg.criterion_id
             INNER JOIN corrections c ON c.id = cg.correction_id
             WHERE c.assignment_id = ? AND c.teacher_id = ?
               AND c.status = "published" AND cg.competency_level IS NOT NULL
             GROUP BY cr.id, cg.competency_level',
            [$assignmentId, $teacherId]
        );
    }

    /**
     * Per-student summary for a group: last grade, listen count, feedback given.
     */
    public function groupStudentSummary(string $groupId, string $teacherId): array
    {
        return $this->db->fetchAll(
            'SELECT s.id, s.display_name,
                    COUNT(DISTINCT c.id)    AS total_corrections,
                    MAX(c.published_at)     AS last_correction_date,
                    ROUND(AVG(CAST(c.global_grade AS REAL)), 1) AS avg_grade,
                    SUM(le.listen_count)    AS total_listens,
                    COUNT(DISTINCT CASE WHEN c.student_comment IS NOT NULL THEN c.id END) AS feedback_count
             FROM students s
             INNER JOIN group_members gm ON gm.student_id = s.id AND gm.group_id = ?
             LEFT  JOIN corrections c ON c.student_id = s.id AND c.teacher_id = ?
                        AND c.status = "published"
             LEFT  JOIN listen_events le ON le.correction_id = c.id
             GROUP BY s.id
             ORDER BY s.display_name ASC',
            [$groupId, $teacherId]
        );
    }

    // -------------------------------------------------------------------------
    // Bulletin helpers
    // -------------------------------------------------------------------------

    /**
     * Returns all AI syntheses for a student in a given period (by assignment dates).
     */
    public function studentSynthesesForPeriod(
        string $studentId,
        string $teacherId,
        string $fromDate,
        string $toDate
    ): array {
        return $this->db->fetchAll(
            'SELECT c.id, c.published_at, c.ai_suggested_comment,
                    c.global_grade, a.global_max_points,
                    a.title AS assignment_title
             FROM corrections c
             INNER JOIN assignments a ON a.id = c.assignment_id
             WHERE c.student_id = ? AND c.teacher_id = ?
               AND c.status = "published"
               AND c.ai_suggested_comment IS NOT NULL
               AND DATE(c.published_at) BETWEEN ? AND ?
             ORDER BY c.published_at ASC',
            [$studentId, $teacherId, $fromDate, $toDate]
        );
    }

    /**
     * All students in a group with their syntheses ready for batch bulletin generation.
     */
    public function groupStudentsWithSyntheses(
        string $groupId,
        string $teacherId,
        string $fromDate,
        string $toDate
    ): array {
        $students = $this->db->fetchAll(
            'SELECT s.id, s.display_name FROM students s
             INNER JOIN group_members gm ON gm.student_id = s.id AND gm.group_id = ?
             WHERE s.teacher_id = ?
             ORDER BY s.display_name ASC',
            [$groupId, $teacherId]
        );

        foreach ($students as &$student) {
            $student['syntheses'] = $this->studentSynthesesForPeriod(
                $student['id'], $teacherId, $fromDate, $toDate
            );
        }
        unset($student);

        return $students;
    }
}
