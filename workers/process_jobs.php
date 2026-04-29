<?php

declare(strict_types=1);

/**
 * Maya — Background worker
 *
 * Polls the `tasks` table and processes pending AI jobs.
 * Run via cron (every minute) or kept alive by supervisord.
 *
 * Usage:  php workers/process_jobs.php
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../src/Database.php';
require_once __DIR__ . '/../src/services/AIService.php';

use Maya\Database;
use Maya\Services\AIService;

$db = Database::getInstance();

echo date('[Y-m-d H:i:s]') . " Worker started\n";

// Process up to 5 tasks per run to avoid timeout
$tasks = $db->fetchAll(
    'SELECT * FROM tasks WHERE status = "pending" ORDER BY created_at ASC LIMIT 5'
);

foreach ($tasks as $task) {
    echo date('[Y-m-d H:i:s]') . " Processing task {$task['id']} ({$task['type']})\n";

    $now = date('Y-m-d\TH:i:s\Z');
    $db->execute(
        'UPDATE tasks SET status = "running", started_at = ? WHERE id = ?',
        [$now, $task['id']]
    );

    try {
        match ($task['type']) {
            'ai_analysis'      => processAIAnalysis($db, $task),
            'audio_processing' => processAudio($db, $task),
            'batch_action'     => processBatch($db, $task),
            default            => throw new \RuntimeException("Unknown task type: {$task['type']}")
        };

        $db->execute(
            'UPDATE tasks SET status = "completed", completed_at = ?, progress = 100 WHERE id = ?',
            [date('Y-m-d\TH:i:s\Z'), $task['id']]
        );
        echo date('[Y-m-d H:i:s]') . " Task {$task['id']} completed\n";

    } catch (\Throwable $e) {
        $db->execute(
            'UPDATE tasks SET status = "failed", error = ?, completed_at = ? WHERE id = ?',
            [substr($e->getMessage(), 0, 500), date('Y-m-d\TH:i:s\Z'), $task['id']]
        );
        echo date('[Y-m-d H:i:s]') . " Task {$task['id']} FAILED: {$e->getMessage()}\n";
    }
}

echo date('[Y-m-d H:i:s]') . " Worker done (" . count($tasks) . " tasks)\n";

// ---------------------------------------------------------------------------
// Task handlers
// ---------------------------------------------------------------------------

function processAIAnalysis(Database $db, array $task): void
{
    $correctionId = $task['correction_id']
        ?? throw new \RuntimeException('No correction_id for ai_analysis task');

    $correction = $db->fetchOne(
        'SELECT c.*, a.criteria_evaluation_mode, a.global_evaluation_mode, a.global_max_points
         FROM corrections c
         INNER JOIN assignments a ON a.id = c.assignment_id
         WHERE c.id = ?',
        [$correctionId]
    );
    if (!$correction) throw new \RuntimeException("Correction $correctionId not found");

    $criteria = $db->fetchAll(
        'SELECT * FROM criteria WHERE assignment_id = ? ORDER BY sort_order',
        [$correction['assignment_id']]
    );

    $ai = new AIService();

    // Step 1 — Transcription (if audio exists and not yet transcribed)
    if ($correction['transcription_status'] !== 'completed') {
        $segment = $db->fetchOne(
            'SELECT source_url FROM audio_segments WHERE correction_id = ? ORDER BY created_at DESC LIMIT 1',
            [$correctionId]
        );

        if ($segment) {
            $audioPath = APP_ROOT . '/' . ltrim($segment['source_url'], '/');
            if (is_file($audioPath)) {
                $db->execute(
                    'UPDATE corrections SET transcription_status = "processing", updated_at = ? WHERE id = ?',
                    [date('Y-m-d\TH:i:s\Z'), $correctionId]
                );
                $transcription = $ai->transcribe($audioPath);
                $db->execute(
                    'UPDATE corrections SET transcription = ?, transcription_status = "completed", updated_at = ? WHERE id = ?',
                    [$transcription, date('Y-m-d\TH:i:s\Z'), $correctionId]
                );
                $correction['transcription'] = $transcription;
            }
        }
    }

    // Step 2 — LLM analysis (requires transcription)
    if ($correction['transcription'] && $correction['analysis_status'] !== 'completed') {
        $db->execute(
            'UPDATE corrections SET analysis_status = "processing", updated_at = ? WHERE id = ?',
            [date('Y-m-d\TH:i:s\Z'), $correctionId]
        );

        $result = $ai->analyze(
            transcription: $correction['transcription'],
            criteria:      $criteria,
            evalMode:      $correction['global_evaluation_mode'],
            maxPoints:     (int) $correction['global_max_points']
        );

        $now = date('Y-m-d\TH:i:s\Z');
        $db->execute(
            'UPDATE corrections
             SET ai_suggested_grade = ?, ai_suggested_comment = ?,
                 analysis_status = "completed", updated_at = ?
             WHERE id = ?',
            [$result['global_grade'] ?? null, $result['synthesis'] ?? null, $now, $correctionId]
        );

        // Update per-criterion AI suggestions
        foreach (($result['criteria'] ?? []) as $criterionName => $cResult) {
            // Match by name (case-insensitive)
            $criterion = array_filter($criteria, fn($c) => strcasecmp($c['name'], $criterionName) === 0);
            $criterion = reset($criterion);
            if (!$criterion) continue;
            $db->execute(
                'UPDATE criterion_grades
                 SET ai_suggested_grade = ?, ai_suggested_comment = ?
                 WHERE correction_id = ? AND criterion_id = ?',
                [$cResult['grade'] ?? null, $cResult['comment'] ?? null,
                 $correctionId, $criterion['id']]
            );
        }
    }
}

function processAudio(Database $db, array $task): void
{
    // Audio optimization via FFmpeg — called after chunk assembly
    $correctionId = $task['correction_id']
        ?? throw new \RuntimeException('No correction_id for audio_processing task');

    $segment = $db->fetchOne(
        'SELECT * FROM audio_segments WHERE correction_id = ? ORDER BY created_at DESC LIMIT 1',
        [$correctionId]
    );
    if (!$segment) return;

    $sourcePath = APP_ROOT . '/' . ltrim($segment['source_url'], '/');
    if (!is_file($sourcePath)) return;

    // Generate peaks JSON via FFmpeg
    $peaksPath = preg_replace('/\.[^.]+$/', '.peaks.json', $sourcePath);
    $cmd = sprintf(
        '%s -i %s -f s16le -ac 1 -ar 22050 pipe:1 2>/dev/null | php %s/workers/generate_peaks.php > %s',
        escapeshellcmd(FFMPEG_CMD),
        escapeshellarg($sourcePath),
        APP_ROOT,
        escapeshellarg($peaksPath)
    );
    shell_exec($cmd);

    if (is_file($peaksPath)) {
        $peaksUrl = '/' . ltrim(str_replace(APP_ROOT, '', $peaksPath), '/');
        $db->execute(
            'UPDATE audio_segments SET peaks_url = ? WHERE id = ?',
            [$peaksUrl, $segment['id']]
        );
    }

    $db->execute(
        'UPDATE corrections SET processing_status = "completed", updated_at = ? WHERE id = ?',
        [date('Y-m-d\TH:i:s\Z'), $correctionId]
    );
}

function processBatch(Database $db, array $task): void
{
    $items = $db->fetchAll(
        'SELECT * FROM batch_task_items WHERE task_id = ? AND status = "pending" ORDER BY item_index',
        [$task['id']]
    );

    foreach ($items as $item) {
        $now = date('Y-m-d\TH:i:s\Z');
        $db->execute(
            'UPDATE batch_task_items SET status = "running", started_at = ? WHERE id = ?',
            [$now, $item['id']]
        );
        try {
            if ($item['do_transcribe'] || $item['do_evaluate']) {
                processAIAnalysis($db, [
                    'correction_id' => $item['correction_id'],
                    'type'          => 'ai_analysis',
                ]);
            }
            if ($item['do_publish']) {
                $db->execute(
                    'UPDATE corrections SET status = "published", published_at = ?, updated_at = ? WHERE id = ?',
                    [$now, $now, $item['correction_id']]
                );
            }
            $db->execute(
                'UPDATE batch_task_items SET status = "completed", completed_at = ? WHERE id = ?',
                [$now, $item['id']]
            );
        } catch (\Throwable $e) {
            $db->execute(
                'UPDATE batch_task_items SET status = "failed", error = ?, completed_at = ? WHERE id = ?',
                [substr($e->getMessage(), 0, 300), date('Y-m-d\TH:i:s\Z'), $item['id']]
            );
        }
    }
}
