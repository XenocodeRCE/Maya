<?php

declare(strict_types=1);

namespace Maya\Controllers;

use Maya\Auth;
use Maya\Database;

class AuthController
{
    // -----------------------------------------------------------------------
    // Register
    // -----------------------------------------------------------------------

    public function showRegister(array $params): void
    {
        if (Auth::isLoggedIn()) {
            header('Location: /dashboard');
            exit;
        }
        $error = $_SESSION['flash_error'] ?? null;
        unset($_SESSION['flash_error']);
        require __DIR__ . '/../views/auth/register.php';
    }

    public function register(array $params): void
    {
        Auth::verifyCsrf();

        $email       = trim(strtolower($_POST['email'] ?? ''));
        $password    = $_POST['password'] ?? '';
        $displayName = trim($_POST['display_name'] ?? '');
        $subject     = trim($_POST['subject'] ?? '');

        // Validation
        $errors = [];
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Adresse e-mail invalide.';
        }
        if (strlen($password) < 8) {
            $errors[] = 'Le mot de passe doit contenir au moins 8 caractères.';
        }
        if (strlen($displayName) < 2) {
            $errors[] = 'Le nom doit contenir au moins 2 caractères.';
        }

        if ($errors) {
            $_SESSION['flash_error'] = implode(' ', $errors);
            header('Location: /register');
            exit;
        }

        $db = Database::getInstance();

        if ($db->fetchOne('SELECT id FROM teachers WHERE email = ?', [$email])) {
            $_SESSION['flash_error'] = 'Cette adresse e-mail est déjà utilisée.';
            header('Location: /register');
            exit;
        }

        $id   = Database::cuid();
        $hash = Auth::hashPassword($password);
        $now  = date('Y-m-d\TH:i:s\Z');

        $db->execute(
            'INSERT INTO teachers
                (id, email, password_hash, display_name, subject, is_verified, created_at, updated_at)
             VALUES (?, ?, ?, ?, ?, 1, ?, ?)',
            [$id, $email, $hash, $displayName, $subject ?: null, $now, $now]
        );

        Auth::login([
            'id'          => $id,
            'email'       => $email,
            'display_name' => $displayName,
        ]);

        header('Location: /dashboard');
        exit;
    }

    // -----------------------------------------------------------------------
    // Login
    // -----------------------------------------------------------------------

    public function showLogin(array $params): void
    {
        if (Auth::isLoggedIn()) {
            header('Location: /dashboard');
            exit;
        }
        $error = $_SESSION['flash_error'] ?? null;
        unset($_SESSION['flash_error']);
        require __DIR__ . '/../views/auth/login.php';
    }

    public function login(array $params): void
    {
        Auth::verifyCsrf();

        $email    = trim(strtolower($_POST['email'] ?? ''));
        $password = $_POST['password'] ?? '';

        $db      = Database::getInstance();
        $teacher = $db->fetchOne('SELECT * FROM teachers WHERE email = ?', [$email]);

        if (!$teacher || !Auth::verifyPassword($password, $teacher['password_hash'])) {
            $_SESSION['flash_error'] = 'E-mail ou mot de passe incorrect.';
            header('Location: /login');
            exit;
        }

        Auth::login($teacher);
        header('Location: /dashboard');
        exit;
    }

    // -----------------------------------------------------------------------
    // Logout
    // -----------------------------------------------------------------------

    public function logout(array $params): void
    {
        Auth::verifyCsrf();
        Auth::logout();
        header('Location: /login');
        exit;
    }
}
