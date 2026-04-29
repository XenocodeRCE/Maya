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

        $segmentId = $db->insert('audio_segments', [
            'id'            => $db->cuid(),
            'correction_id' => $correctionId,
            'source_url'    => $relUrl,
            'mime_type'     => $mime,
            'duration_s'    => $duration,
            'label'         => $label,
        ]);

        // Insert timeline item
        $db->insert('audio_timeline_items', [
            'id'             => $db->cuid(),
            'correction_id'  => $correctionId,
            'segment_id'     => $segmentId,
            'source_url'     => $relUrl,
            'mime_type'      => $mime,
            'duration_s'     => $duration,
            'start_time_s'   => 0,
            'end_time_s'     => $duration,
            'timeline_order' => PHP_INT_MAX,  // will be reordered client-side
        ]);

        // Dispatch AI analysis task
        $db->insert('tasks', [
            'id'            => $db->cuid(),
            'type'          => 'ai_analysis',
            'correction_id' => $correctionId,
            'status'        => 'pending',
            'progress'      => 0,
        ]);

        echo json_encode([
            'ok'         => true,
            'segment_id' => $segmentId,
            'url'        => $relUrl,
            'mime'       => $mime,
            'duration'   => $duration,
        ]);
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
        $filePath = APP_ROOT . '/' . ltrim($segment['source_url'], '/');
        if (is_file($filePath)) {
            unlink($filePath);
        }

        $db->execute('DELETE FROM audio_timeline_items WHERE segment_id = ?', [$segment['id']]);
        $db->execute('DELETE FROM audio_segments WHERE id = ?', [$segment['id']]);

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
