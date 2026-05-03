<?php

declare(strict_types=1);

namespace Maya\Controllers;

use Maya\Auth;
use Maya\Database;
use Maya\Services\FolioService;

/**
 * FolioApiController — JSON API for correction-folio operations.
 *
 * Routes:
 *   POST /api/corrections/:id/folios/suggest  → suggest folios from transcription
 *   POST /api/corrections/:id/folios/attach   → attach a folio
 *   POST /api/corrections/:id/folios/detach   → detach a folio
 *   GET  /api/corrections/:id/folios          → list attached folios
 */
class FolioApiController
{
    private FolioService $service;

    public function __construct()
    {
        $this->service = new FolioService();
    }

    private function json(mixed $data, int $status = 200): void
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        exit;
    }

    private function correction(string $correctionId): array
    {
        $db = Database::getInstance();
        $c  = $db->fetchOne(
            'SELECT c.id, c.transcription, c.teacher_id
             FROM corrections c
             WHERE c.id = ?',
            [$correctionId]
        );
        if (!$c) {
            $this->json(['error' => 'Correction introuvable'], 404);
        }
        return $c;
    }

    // ------------------------------------------------------------------

    /**
     * GET /api/corrections/:id/folios
     * Returns folios already attached to the correction.
     */
    public function list(array $params): void
    {
        Auth::requireTeacher();
        $correction = $this->correction($params['id']);
        $folios     = $this->service->attachedTo($correction['id']);
        $this->json(['folios' => $folios]);
    }

    /**
     * GET /api/corrections/:id/folios/all
     * Returns ALL folios available to the teacher (global + personal), with is_attached flag.
     */
    public function allFolios(array $params): void
    {
        Auth::requireTeacher();
        $teacherId  = Auth::teacherId();
        $correction = $this->correction($params['id']);

        $attached    = $this->service->attachedTo($correction['id']);
        $attachedIds = array_fill_keys(array_column($attached, 'id'), true);

        $folios = $this->service->allForTeacher($teacherId);
        foreach ($folios as &$f) {
            $f['is_attached'] = isset($attachedIds[$f['id']]);
        }
        unset($f);

        $this->json(['folios' => $folios]);
    }

    /**
     * POST /api/corrections/:id/folios/suggest
     * Suggests folios based on the correction's transcription.
     */
    public function suggest(array $params): void
    {
        Auth::requireTeacher();
        Auth::verifyCsrf();

        $correction = $this->correction($params['id']);
        $teacherId  = Auth::teacherId();
        $text       = $correction['transcription'] ?? '';

        if (trim($text) === '') {
            $this->json(['suggestions' => [], 'message' => 'Aucune transcription disponible.']);
        }

        // Get already-attached folio IDs to mark them
        $attached    = $this->service->attachedTo($correction['id']);
        $attachedIds = array_column($attached, 'id');

        $suggestions = $this->service->suggestFromText($text, $teacherId);

        // Add `is_attached` flag
        foreach ($suggestions as &$s) {
            $s['is_attached'] = in_array($s['id'], $attachedIds, true);
        }
        unset($s);

        $this->json(['suggestions' => $suggestions]);
    }

    /**
     * POST /api/corrections/:id/folios/attach
     * Body: folio_id=xxx
     */
    public function attach(array $params): void
    {
        Auth::requireTeacher();
        Auth::verifyCsrf();

        $correction = $this->correction($params['id']);
        $folioId    = trim($_POST['folio_id'] ?? '');

        if ($folioId === '') {
            $this->json(['error' => 'folio_id manquant'], 422);
        }

        $this->service->attach($correction['id'], $folioId);

        $folios = $this->service->attachedTo($correction['id']);
        $this->json(['ok' => true, 'folios' => $folios]);
    }

    /**
     * POST /api/corrections/:id/folios/detach
     * Body: folio_id=xxx
     */
    public function detach(array $params): void
    {
        Auth::requireTeacher();
        Auth::verifyCsrf();

        $correction = $this->correction($params['id']);
        $folioId    = trim($_POST['folio_id'] ?? '');

        if ($folioId === '') {
            $this->json(['error' => 'folio_id manquant'], 422);
        }

        $this->service->detach($correction['id'], $folioId);

        $folios = $this->service->attachedTo($correction['id']);
        $this->json(['ok' => true, 'folios' => $folios]);
    }
}
