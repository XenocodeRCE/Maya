<?php

declare(strict_types=1);

namespace Maya\Controllers;

use Maya\Auth;
use Maya\Database;

/**
 * Audio upload and segment management API.
 * All endpoints return JSON.
 */
class AudioApiController
{
    // POST /api/corrections/:id/upload
    // Receives: multipart audio blob field "audio" + optional "segment_label"
    public function upload(array $params): void
    {
        header('Content-Type: application/json');
        Auth::requireTeacher();

        $correctionId = $params['id'];
        $db           = Database::getInstance();
        $teacherId    = Auth::teacherId();

        $correction = $db->fetchOne(
            'SELECT id FROM corrections WHERE id = ? AND teacher_id = ?',
            [$correctionId, $teacherId]
        );
        if (!$correction) {
            http_response_code(403);
            echo json_encode(['error' => 'Not found']);
            return;
        }

        if (empty($_FILES['audio']) || $_FILES['audio']['error'] !== UPLOAD_ERR_OK) {
            http_response_code(400);
            echo json_encode(['error' => 'No valid audio file uploaded']);
            return;
        }

        $tmp    = $_FILES['audio']['tmp_name'];
        $mime   = mime_content_type($tmp);
        $allowed = ['audio/webm', 'audio/ogg', 'audio/wav', 'audio/mpeg', 'audio/mp4', 'audio/x-m4a', 'video/webm'];
        if (!in_array($mime, $allowed, true)) {
            http_response_code(415);
            echo json_encode(['error' => "Unsupported audio type: $mime"]);
            return;
        }

        // Max upload size check
        $maxBytes = MAX_UPLOAD_SIZE_MB * 1024 * 1024;
        if ($_FILES['audio']['size'] > $maxBytes) {
            http_response_code(413);
            echo json_encode(['error' => 'File too large']);
            return;
        }

        // Build storage path
        $ext     = $this->mimeToExt($mime);
        $dir     = UPLOAD_PATH . '/audio/' . $correctionId . '/';
        if (!is_dir($dir) && !mkdir($dir, 0755, true)) {
            http_response_code(500);
            echo json_encode(['error' => 'Storage directory unavailable']);
            return;
        }

        $filename  = 'seg_' . bin2hex(random_bytes(8)) . '.' . $ext;
        $destPath  = $dir . $filename;

        if (!move_uploaded_file($tmp, $destPath)) {
            http_response_code(500);
            echo json_encode(['error' => 'Could not save file']);
            return;
        }

        $relUrl    = '/uploads/audio/' . $correctionId . '/' . $filename;
        $label     = $_POST['segment_label'] ?? null;
        $duration  = is_numeric($_POST['duration'] ?? '') ? (float)$_POST['duration'] : null;

        $segmentId = $db->cuid();
        $db->insert('audio_segments', [
            'id'            => $segmentId,
            'correction_id' => $correctionId,
            'source_url'    => $relUrl,
            'mime_type'     => $mime,
            'duration'      => $duration ?? 0,
            'name'          => $label,
        ]);

        // Insert timeline item — sort_order after existing items
        $maxOrder = $db->fetchOne(
            'SELECT COALESCE(MAX(sort_order), 0) AS m FROM audio_timeline_items WHERE correction_id = ?',
            [$correctionId]
        )['m'] ?? 0;

        $db->insert('audio_timeline_items', [
            'id'            => $db->cuid(),
            'correction_id' => $correctionId,
            'segment_id'    => $segmentId,
            'sort_order'    => (int)$maxOrder + 1,
            'trim_start'    => 0,
            'trim_end'      => $duration,
        ]);

        echo json_encode([
            'ok'         => true,
            'segment_id' => $segmentId,
            'url'        => $relUrl,
            'mime'       => $mime,
            'duration'   => $duration,
        ]);
    }

    // POST /api/corrections/:id/transcription  — save edited transcription and/or synthesis
    public function saveTranscription(array $params): void
    {
        header('Content-Type: application/json');
        Auth::requireTeacher();
        Auth::verifyCsrf();

        $correctionId = $params['id'];
        $db           = Database::getInstance();
        $teacherId    = Auth::teacherId();

        $correction = $db->fetchOne(
            'SELECT id FROM corrections WHERE id = ? AND teacher_id = ?',
            [$correctionId, $teacherId]
        );
        if (!$correction) {
            http_response_code(403);
            echo json_encode(['error' => 'Not found']);
            return;
        }

        $fields = [];
        $values = [];

        if (isset($_POST['transcription'])) {
            $fields[] = 'transcription = ?';
            $values[] = $_POST['transcription'];
        }
        if (isset($_POST['synthesis'])) {
            $fields[] = 'ai_suggested_comment = ?';
            $values[] = $_POST['synthesis'];
        }

        if (empty($fields)) {
            echo json_encode(['ok' => true]);
            return;
        }

        $fields[] = 'updated_at = ?';
        $values[] = date('Y-m-d\TH:i:s\Z');
        $values[] = $correctionId;

        $db->execute(
            'UPDATE corrections SET ' . implode(', ', $fields) . ' WHERE id = ?',
            $values
        );

        echo json_encode(['ok' => true]);
    }

    // POST /api/corrections/:id/analyze  — trigger AI analysis on demand
    public function analyze(array $params): void
    {
        header('Content-Type: application/json');
        Auth::requireTeacher();

        $correctionId = $params['id'];
        $db           = Database::getInstance();
        $teacherId    = Auth::teacherId();

        $correction = $db->fetchOne(
            'SELECT id FROM corrections WHERE id = ? AND teacher_id = ?',
            [$correctionId, $teacherId]
        );
        if (!$correction) {
            http_response_code(403);
            echo json_encode(['error' => 'Not found']);
            return;
        }

        // Check at least one segment exists
        $segment = $db->fetchOne(
            'SELECT id FROM audio_segments WHERE correction_id = ? LIMIT 1',
            [$correctionId]
        );
        if (!$segment) {
            http_response_code(400);
            echo json_encode(['error' => 'Aucun enregistrement audio à analyser.']);
            return;
        }

        // Cancel any existing pending/failed task first
        $db->execute(
            'DELETE FROM tasks WHERE correction_id = ? AND status IN ("pending","failed")',
            [$correctionId]
        );

        $db->insert('tasks', [
            'id'            => $db->cuid(),
            'type'          => 'ai_analysis',
            'correction_id' => $correctionId,
            'teacher_id'    => $teacherId,
            'status'        => 'pending',
            'progress'      => 0,
        ]);

        $this->spawnWorker();

        echo json_encode(['ok' => true]);
    }

    private function spawnWorker(): void
    {
        $php    = PHP_BINARY;
        $script = APP_ROOT . '/workers/process_jobs.php';

        if (PHP_OS_FAMILY === 'Windows') {
            $cmd = 'start /B "" "' . $php . '" "' . $script . '" > nul 2>&1';
            pclose(popen($cmd, 'r'));
        } else {
            exec('"' . $php . '" "' . $script . '" > /dev/null 2>&1 &');
        }
    }

    // GET /api/corrections/:id/progress  — SSE stream for task status
    public function progress(array $params): void
    {
        Auth::requireTeacher();
        $correctionId = $params['id'];
        $db           = Database::getInstance();
        $teacherId    = Auth::teacherId();

        $correction = $db->fetchOne(
            'SELECT id FROM corrections WHERE id = ? AND teacher_id = ?',
            [$correctionId, $teacherId]
        );
        if (!$correction) { http_response_code(403); return; }

        header('Content-Type: text/event-stream');
        header('Cache-Control: no-cache');
        header('X-Accel-Buffering: no');

        $sent = false;
        $limit = 60; // max 60 seconds polling
        $start = time();

        while ((time() - $start) < $limit) {
            $task = $db->fetchOne(
                'SELECT status, progress, error FROM tasks
                 WHERE correction_id = ? ORDER BY created_at DESC LIMIT 1',
                [$correctionId]
            );

            if ($task) {
                $payload = json_encode($task);
                echo "data: $payload\n\n";
                flush();
                $sent = true;

                if (in_array($task['status'], ['completed', 'failed'], true)) {
                    break;
                }
            }
            sleep(2);
        }

        if (!$sent) {
            echo "data: {\"status\":\"no_task\"}\n\n";
        }
    }

    // DELETE /api/corrections/:id/segments/:segmentId
    public function deleteSegment(array $params): void
    {
        header('Content-Type: application/json');
        Auth::requireTeacher();
        $db        = Database::getInstance();
        $teacherId = Auth::teacherId();

        $correction = $db->fetchOne(
            'SELECT id FROM corrections WHERE id = ? AND teacher_id = ?',
            [$params['id'], $teacherId]
        );
        if (!$correction) { http_response_code(403); echo json_encode(['error' => 'Forbidden']); return; }

        $segment = $db->fetchOne(
            'SELECT * FROM audio_segments WHERE id = ? AND correction_id = ?',
            [$params['segmentId'], $params['id']]
        );
        if (!$segment) { http_response_code(404); echo json_encode(['error' => 'Not found']); return; }

        // Delete file
        $filePath = APP_ROOT . '/public' . $segment['source_url'];
        if (is_file($filePath)) {
            unlink($filePath);
        }

        $db->execute('DELETE FROM audio_timeline_items WHERE segment_id = ?', [$segment['id']]);
        $db->execute('DELETE FROM audio_segments WHERE id = ?', [$segment['id']]);

        // If no segments remain, clear transcription and analysis from the correction
        $remaining = $db->fetchOne(
            'SELECT COUNT(*) AS cnt FROM audio_segments WHERE correction_id = ?',
            [$params['id']]
        );
        if (($remaining['cnt'] ?? 0) === 0) {
            $db->execute(
                'UPDATE corrections
                 SET transcription = NULL, transcription_status = "pending",
                     ai_suggested_grade = NULL, ai_suggested_comment = NULL,
                     analysis_status = "pending", updated_at = ?
                 WHERE id = ?',
                [date('Y-m-d\TH:i:s\Z'), $params['id']]
            );
        }

        echo json_encode(['ok' => true]);
    }

    private function mimeToExt(string $mime): string
    {
        return match ($mime) {
            'audio/webm', 'video/webm' => 'webm',
            'audio/ogg'                => 'ogg',
            'audio/wav'                => 'wav',
            'audio/mpeg'               => 'mp3',
            'audio/mp4', 'audio/x-m4a' => 'm4a',
            default                    => 'bin',
        };
    }
}
