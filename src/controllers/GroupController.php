<?php

declare(strict_types=1);

namespace Maya\Controllers;

use Maya\Auth;
use Maya\Database;

class GroupController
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

        $groups = $db->fetchAll(
            'SELECT g.*,
                    COUNT(DISTINCT gm.student_id) AS student_count,
                    COUNT(DISTINCT a.id)           AS assignment_count
             FROM groups g
             LEFT JOIN group_members gm ON gm.group_id = g.id
             LEFT JOIN assignments   a  ON a.group_id  = g.id AND a.is_archived = 0
             WHERE g.teacher_id = ? AND g.is_archived = 0
             GROUP BY g.id
             ORDER BY g.created_at DESC',
            [$teacherId]
        );

        $flash = $_SESSION['flash'] ?? null;
        unset($_SESSION['flash']);
        require __DIR__ . '/../views/groups/index.php';
    }

    // -----------------------------------------------------------------------
    // Create
    // -----------------------------------------------------------------------

    public function showCreate(array $params): void
    {
        Auth::requireTeacher();
        $error = $_SESSION['flash_error'] ?? null;
        unset($_SESSION['flash_error']);
        require __DIR__ . '/../views/groups/create.php';
    }

    public function create(array $params): void
    {
        Auth::requireTeacher();
        Auth::verifyCsrf();

        $teacherId  = Auth::teacherId();
        $name       = trim($_POST['name'] ?? '');
        $schoolYear = trim($_POST['school_year'] ?? '');
        $level      = trim($_POST['level'] ?? '');
        $description = trim($_POST['description'] ?? '');

        if ($name === '' || $schoolYear === '') {
            $_SESSION['flash_error'] = 'Le nom et l\'année scolaire sont obligatoires.';
            header('Location: /groups/create');
            exit;
        }

        $db  = $this->db();
        $id  = Database::cuid();
        $now = date('Y-m-d\TH:i:s\Z');

        $db->execute(
            'INSERT INTO groups (id, name, description, school_year, level, teacher_id, created_at, updated_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
            [$id, $name, $description ?: null, $schoolYear, $level ?: null, $teacherId, $now, $now]
        );

        $_SESSION['flash'] = ['type' => 'success', 'msg' => "Classe « $name » créée."];
        header('Location: /groups/' . $id);
        exit;
    }

    // -----------------------------------------------------------------------
    // Show (detail with students)
    // -----------------------------------------------------------------------

    public function show(array $params): void
    {
        Auth::requireTeacher();
        $teacherId = Auth::teacherId();
        $db        = $this->db();
        $groupId   = $params['id'];

        $group = $db->fetchOne(
            'SELECT * FROM groups WHERE id = ? AND teacher_id = ?',
            [$groupId, $teacherId]
        );
        if (!$group) { $this->notFound(); return; }

        $students = $db->fetchAll(
            'SELECT s.* FROM students s
             INNER JOIN group_members gm ON gm.student_id = s.id
             WHERE gm.group_id = ?
             ORDER BY s.display_name',
            [$groupId]
        );

        $assignments = $db->fetchAll(
            'SELECT a.*, COUNT(c.id) AS correction_count
             FROM assignments a
             LEFT JOIN corrections c ON c.assignment_id = a.id
             WHERE a.group_id = ? AND a.is_archived = 0
             GROUP BY a.id
             ORDER BY a.created_at DESC',
            [$groupId]
        );

        // Students NOT yet in this group (for the add form)
        $availableStudents = $db->fetchAll(
            'SELECT * FROM students
             WHERE teacher_id = ?
               AND id NOT IN (SELECT student_id FROM group_members WHERE group_id = ?)
             ORDER BY display_name',
            [$teacherId, $groupId]
        );

        $flash = $_SESSION['flash'] ?? null;
        unset($_SESSION['flash']);
        require __DIR__ . '/../views/groups/show.php';
    }

    // -----------------------------------------------------------------------
    // Add student to group
    // -----------------------------------------------------------------------

    public function addStudent(array $params): void
    {
        Auth::requireTeacher();
        Auth::verifyCsrf();

        $teacherId = Auth::teacherId();
        $groupId   = $params['id'];
        $db        = $this->db();

        // Verify group ownership
        $group = $db->fetchOne(
            'SELECT id FROM groups WHERE id = ? AND teacher_id = ?',
            [$groupId, $teacherId]
        );
        if (!$group) { $this->notFound(); return; }

        $mode = $_POST['mode'] ?? 'existing'; // 'existing' | 'new'

        if ($mode === 'new') {
            $name = trim($_POST['display_name'] ?? '');
            if ($name === '') {
                $_SESSION['flash'] = ['type' => 'error', 'msg' => 'Le nom de l\'élève est requis.'];
                header('Location: /groups/' . $groupId);
                exit;
            }
            $studentId = Database::cuid();
            $now       = date('Y-m-d\TH:i:s\Z');
            $db->execute(
                'INSERT INTO students (id, display_name, teacher_id, created_at, updated_at)
                 VALUES (?, ?, ?, ?, ?)',
                [$studentId, $name, $teacherId, $now, $now]
            );
        } else {
            $studentId = $_POST['student_id'] ?? '';
            // Verify student belongs to this teacher
            $student = $db->fetchOne(
                'SELECT id FROM students WHERE id = ? AND teacher_id = ?',
                [$studentId, $teacherId]
            );
            if (!$student) {
                $_SESSION['flash'] = ['type' => 'error', 'msg' => 'Élève introuvable.'];
                header('Location: /groups/' . $groupId);
                exit;
            }
        }

        $db->execute(
            'INSERT OR IGNORE INTO group_members (id, group_id, student_id)
             VALUES (?, ?, ?)',
            [Database::cuid(), $groupId, $studentId]
        );

        $_SESSION['flash'] = ['type' => 'success', 'msg' => 'Élève ajouté à la classe.'];
        header('Location: /groups/' . $groupId);
        exit;
    }

    // -----------------------------------------------------------------------
    // Add multiple students at once (one name per line)
    // -----------------------------------------------------------------------

    public function addStudentsBulk(array $params): void
    {
        Auth::requireTeacher();
        Auth::verifyCsrf();

        $teacherId = Auth::teacherId();
        $groupId   = $params['id'];
        $db        = $this->db();

        $group = $db->fetchOne(
            'SELECT id FROM groups WHERE id = ? AND teacher_id = ?',
            [$groupId, $teacherId]
        );
        if (!$group) { $this->notFound(); return; }

        $raw   = $_POST['names'] ?? '';
        $lines = preg_split('/\r\n|\r|\n/', $raw);
        $added = 0;
        $now   = date('Y-m-d\TH:i:s\Z');

        foreach ($lines as $line) {
            $name = trim($line);
            if ($name === '') continue;

            // Check if a student with this exact name already exists for this teacher
            $existing = $db->fetchOne(
                'SELECT id FROM students WHERE display_name = ? AND teacher_id = ?',
                [$name, $teacherId]
            );

            if ($existing) {
                $studentId = $existing['id'];
            } else {
                $studentId = Database::cuid();
                $db->execute(
                    'INSERT INTO students (id, display_name, teacher_id, created_at, updated_at)
                     VALUES (?, ?, ?, ?, ?)',
                    [$studentId, $name, $teacherId, $now, $now]
                );
            }

            $db->execute(
                'INSERT OR IGNORE INTO group_members (id, group_id, student_id)
                 VALUES (?, ?, ?)',
                [Database::cuid(), $groupId, $studentId]
            );
            $added++;
        }

        $_SESSION['flash'] = ['type' => 'success', 'msg' => "$added élève(s) ajouté(s) à la classe."];
        header('Location: /groups/' . $groupId);
        exit;
    }

    // -----------------------------------------------------------------------
    // Remove student from group
    // -----------------------------------------------------------------------

    public function removeStudent(array $params): void
    {
        Auth::requireTeacher();
        Auth::verifyCsrf();

        $teacherId = Auth::teacherId();
        $groupId   = $params['id'];
        $studentId = $params['student_id'];
        $db        = $this->db();

        // Verify group ownership
        $group = $db->fetchOne(
            'SELECT id FROM groups WHERE id = ? AND teacher_id = ?',
            [$groupId, $teacherId]
        );
        if (!$group) { $this->notFound(); return; }

        $db->execute(
            'DELETE FROM group_members WHERE group_id = ? AND student_id = ?',
            [$groupId, $studentId]
        );

        $_SESSION['flash'] = ['type' => 'success', 'msg' => 'Élève retiré de la classe.'];
        header('Location: /groups/' . $groupId);
        exit;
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
            'UPDATE groups SET is_archived = 1, updated_at = ? WHERE id = ? AND teacher_id = ?',
            [date('Y-m-d\TH:i:s\Z'), $params['id'], $teacherId]
        );

        $_SESSION['flash'] = ['type' => 'success', 'msg' => 'Classe archivée.'];
        header('Location: /groups');
        exit;
    }

    private function notFound(): void
    {
        http_response_code(404);
        echo '<h1>404 — Classe introuvable</h1>';
    }
}
