<?php

declare(strict_types=1);

namespace Maya\Services;

use Maya\Database;

/**
 * FolioService — Remediation sheet logic.
 *
 * Handles keyword-based suggestion, attach/detach, and retrieval.
 */
class FolioService
{
    private Database $db;

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    // -----------------------------------------------------------------------
    // Retrieval
    // -----------------------------------------------------------------------

    /**
     * All folios visible to a teacher (global + their own personal ones).
     */
    public function allForTeacher(string $teacherId): array
    {
        return $this->db->fetchAll(
            'SELECT * FROM folios
             WHERE teacher_id IS NULL OR teacher_id = ?
             ORDER BY sort_order ASC, code ASC, created_at ASC',
            [$teacherId]
        );
    }

    /**
     * Global folios only (no teacher_id).
     */
    public function globalFolios(): array
    {
        return $this->db->fetchAll(
            'SELECT * FROM folios WHERE teacher_id IS NULL ORDER BY sort_order ASC'
        );
    }

    /**
     * Single folio — accessible if global OR owned by teacherId.
     */
    public function find(string $folioId, ?string $teacherId = null): ?array
    {
        if ($teacherId) {
            return $this->db->fetchOne(
                'SELECT * FROM folios WHERE id = ? AND (teacher_id IS NULL OR teacher_id = ?)',
                [$folioId, $teacherId]
            );
        }
        return $this->db->fetchOne('SELECT * FROM folios WHERE id = ?', [$folioId]);
    }

    /**
     * Folios attached to a correction.
     */
    public function attachedTo(string $correctionId): array
    {
        return $this->db->fetchAll(
            'SELECT f.*, cf.added_at
             FROM folios f
             INNER JOIN correction_folios cf ON cf.folio_id = f.id
             WHERE cf.correction_id = ?
             ORDER BY f.sort_order ASC, f.code ASC',
            [$correctionId]
        );
    }

    // -----------------------------------------------------------------------
    // Keyword-based suggestion
    // -----------------------------------------------------------------------

    /**
     * Suggest folios whose keywords appear in $text.
     * Returns folios sorted by number of keyword hits (desc).
     *
     * @param  string   $text      Transcription or any free text
     * @param  string   $teacherId To include teacher's personal folios
     * @return array    Each row: folio + 'hits' count
     */
    public function suggestFromText(string $text, string $teacherId): array
    {
        $normalised = mb_strtolower($text);
        $folios     = $this->allForTeacher($teacherId);
        $scored     = [];

        foreach ($folios as $folio) {
            $keywords = json_decode($folio['keywords'] ?? '[]', true) ?: [];
            $hits     = 0;
            foreach ($keywords as $kw) {
                if (str_contains($normalised, mb_strtolower($kw))) {
                    $hits++;
                }
            }
            if ($hits > 0) {
                $scored[] = array_merge($folio, ['hits' => $hits]);
            }
        }

        usort($scored, fn($a, $b) => $b['hits'] <=> $a['hits']);
        return $scored;
    }

    // -----------------------------------------------------------------------
    // Attach / detach
    // -----------------------------------------------------------------------

    /**
     * Attach a folio to a correction (idempotent).
     */
    public function attach(string $correctionId, string $folioId): void
    {
        $exists = $this->db->fetchOne(
            'SELECT id FROM correction_folios WHERE correction_id = ? AND folio_id = ?',
            [$correctionId, $folioId]
        );
        if ($exists) return;

        $this->db->execute(
            'INSERT INTO correction_folios (id, correction_id, folio_id, added_at) VALUES (?, ?, ?, ?)',
            [Database::cuid(), $correctionId, $folioId, date('Y-m-d\TH:i:s\Z')]
        );
    }

    /**
     * Detach a folio from a correction.
     */
    public function detach(string $correctionId, string $folioId): void
    {
        $this->db->execute(
            'DELETE FROM correction_folios WHERE correction_id = ? AND folio_id = ?',
            [$correctionId, $folioId]
        );
    }

    // -----------------------------------------------------------------------
    // CRUD (personal folios)
    // -----------------------------------------------------------------------

    public function create(string $teacherId, string $title, string $content, array $keywords, ?string $code = null): string
    {
        $id  = Database::cuid();
        $now = date('Y-m-d\TH:i:s\Z');
        $this->db->execute(
            'INSERT INTO folios (id, teacher_id, code, title, content, keywords, sort_order, created_at, updated_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)',
            [$id, $teacherId, $code, $title, $content, json_encode($keywords, JSON_UNESCAPED_UNICODE), 999, $now, $now]
        );
        return $id;
    }

    public function update(string $folioId, string $teacherId, string $title, string $content, array $keywords): bool
    {
        $folio = $this->db->fetchOne(
            'SELECT id FROM folios WHERE id = ? AND teacher_id = ?',
            [$folioId, $teacherId]
        );
        if (!$folio) return false;

        $this->db->execute(
            'UPDATE folios SET title = ?, content = ?, keywords = ?, updated_at = ? WHERE id = ?',
            [$title, $content, json_encode($keywords, JSON_UNESCAPED_UNICODE), date('Y-m-d\TH:i:s\Z'), $folioId]
        );
        return true;
    }

    public function delete(string $folioId, string $teacherId): bool
    {
        $folio = $this->db->fetchOne(
            'SELECT id FROM folios WHERE id = ? AND teacher_id = ?',
            [$folioId, $teacherId]
        );
        if (!$folio) return false;

        $this->db->execute('DELETE FROM folios WHERE id = ?', [$folioId]);
        return true;
    }
}
