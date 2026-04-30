<?php

declare(strict_types=1);

namespace Maya\Controllers;

use Maya\Auth;
use Maya\Database;

/**
 * Generates and serves a QR code for a correction's student access URL.
 * Uses a pure PHP QR code generator (no external library required).
 */
class QRController
{
    public function show(array $params): void
    {
        Auth::requireTeacher();
        $teacherId    = Auth::teacherId();
        $db           = Database::getInstance();
        $correctionId = $params['id'];

        $correction = $db->fetchOne(
            'SELECT c.id, c.access_code, c.status,
                    s.display_name AS student_name,
                    a.title        AS assignment_title
             FROM corrections c
             INNER JOIN students    s ON s.id = c.student_id
             INNER JOIN assignments a ON a.id = c.assignment_id
             WHERE c.id = ? AND c.teacher_id = ?',
            [$correctionId, $teacherId]
        );

        if (!$correction) {
            http_response_code(404);
            echo 'Correction introuvable.';
            return;
        }

        $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
        $host   = $_SERVER['HTTP_HOST'] ?? parse_url(APP_URL, PHP_URL_HOST);
        $url    = $scheme . '://' . $host . '/s/' . rawurlencode($correction['access_code']);

        $pageTitle = 'QR Code — ' . htmlspecialchars($correction['student_name']);
        $bodyClass = 'app-page';
        require __DIR__ . '/../views/corrections/qr.php';
    }
}
