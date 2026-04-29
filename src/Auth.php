<?php

declare(strict_types=1);

namespace Maya;

/**
 * Session-based authentication and CSRF protection.
 *
 * All authenticated routes should call Auth::requireTeacher() at the top.
 */
class Auth
{
    // -----------------------------------------------------------------------
    // Session management
    // -----------------------------------------------------------------------

    public static function start(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            $lifetime = SESSION_LIFETIME_HOURS * 3600;

            session_set_cookie_params([
                'lifetime' => $lifetime,
                'path'     => '/',
                'secure'   => false,
                'httponly' => true,
                'samesite' => 'Lax',
            ]);

            session_start();

            // Regenerate session ID periodically to mitigate fixation
            if (!isset($_SESSION['_started'])) {
                session_regenerate_id(true);
                $_SESSION['_started'] = time();
            }
        }
    }

    // -----------------------------------------------------------------------
    // Login / logout
    // -----------------------------------------------------------------------

    /** Store teacher data in session after successful authentication. */
    public static function login(array $teacher): void
    {
        self::start();
        // Preserve CSRF token across session regeneration
        $csrf = $_SESSION['csrf_token'] ?? null;
        session_regenerate_id(true);
        if ($csrf !== null) {
            $_SESSION['csrf_token'] = $csrf;
        }
        $_SESSION['teacher'] = [
            'id'          => $teacher['id'],
            'email'       => $teacher['email'],
            'displayName' => $teacher['display_name'],
        ];
    }

    public static function logout(): void
    {
        self::start();
        $_SESSION = [];
        session_destroy();
    }

    // -----------------------------------------------------------------------
    // Checks
    // -----------------------------------------------------------------------

    public static function isLoggedIn(): bool
    {
        self::start();
        return isset($_SESSION['teacher']['id']);
    }

    /** Return the current teacher's session data or null. */
    public static function teacher(): ?array
    {
        self::start();
        return $_SESSION['teacher'] ?? null;
    }

    public static function teacherId(): ?string
    {
        return self::teacher()['id'] ?? null;
    }

    /**
     * Abort with a 302 redirect to /login if not authenticated.
     * Call at the top of any protected controller method.
     */
    public static function requireTeacher(): void
    {
        if (!self::isLoggedIn()) {
            header('Location: /login');
            exit;
        }
    }

    // -----------------------------------------------------------------------
    // CSRF
    // -----------------------------------------------------------------------

    /** Generate (or reuse) a CSRF token stored in the session. */
    public static function csrfToken(): string
    {
        self::start();
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }

    /**
     * Validate the CSRF token submitted in a POST form.
     * Aborts with HTTP 403 on failure.
     */
    public static function verifyCsrf(): void
    {
        $token = $_POST['_csrf'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
        if (!hash_equals(self::csrfToken(), $token)) {
            http_response_code(403);
            echo 'CSRF token invalide.';
            exit;
        }
    }

    // -----------------------------------------------------------------------
    // Password
    // -----------------------------------------------------------------------

    public static function hashPassword(string $password): string
    {
        return password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
    }

    public static function verifyPassword(string $password, string $hash): bool
    {
        return password_verify($password, $hash);
    }
}
