<?php

declare(strict_types=1);

namespace Maya\Services;

/**
 * AIService — Factory for Whisper transcription and LLM analysis.
 *
 * The provider is selected via config constants:
 *   WHISPER_PROVIDER : 'whisper_api' | 'whisper_local'
 *   LLM_PROVIDER     : 'mistral_api' | 'openai_api' | 'ollama'
 */
class AIService
{
    // -----------------------------------------------------------------------
    // Transcription
    // -----------------------------------------------------------------------

    public function transcribe(string $audioFilePath): string
    {
        return match (WHISPER_PROVIDER) {
            'whisper_local' => $this->transcribeLocal($audioFilePath),
            default         => $this->transcribeApi($audioFilePath),
        };
    }

    private function transcribeApi(string $audioFilePath): string
    {
        $apiKey = WHISPER_API_KEY;
        if (!$apiKey) throw new \RuntimeException('WHISPER_API_KEY not configured');

        $ch = curl_init(WHISPER_API_URL);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST           => true,
            CURLOPT_HTTPHEADER     => ['Authorization: Bearer ' . $apiKey],
            CURLOPT_POSTFIELDS     => [
                'file'     => new \CURLFile($audioFilePath),
                'model'    => WHISPER_MODEL,
                'language' => 'fr',
            ],
            CURLOPT_TIMEOUT        => 120,
        ]);

        $response = curl_exec($ch);
        $code     = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($code !== 200 || !$response) {
            throw new \RuntimeException("Whisper API error (HTTP $code): $response");
        }

        $data = json_decode($response, true);
        return $data['text'] ?? throw new \RuntimeException('Unexpected Whisper API response');
    }

    private function transcribeLocal(string $audioFilePath): string
    {
        $cmd = sprintf(
            '%s %s --model %s --language %s --output_format txt %s 2>&1',
            escapeshellcmd(WHISPER_LOCAL_CMD),
            escapeshellarg($audioFilePath),
            escapeshellarg(WHISPER_LOCAL_MODEL),
            escapeshellarg(WHISPER_LOCAL_LANG),
            escapeshellarg(sys_get_temp_dir())
        );

        $output   = [];
        $exitCode = 0;
        exec($cmd, $output, $exitCode);

        if ($exitCode !== 0) {
            throw new \RuntimeException('faster-whisper failed: ' . implode("\n", $output));
        }

        $txtFile = sys_get_temp_dir() . '/' . pathinfo($audioFilePath, PATHINFO_FILENAME) . '.txt';
        if (!is_file($txtFile)) {
            throw new \RuntimeException('faster-whisper output file not found');
        }
        $text = trim(file_get_contents($txtFile));
        unlink($txtFile);
        return $text;
    }

    // -----------------------------------------------------------------------
    // LLM Analysis
    // -----------------------------------------------------------------------

    /**
     * Analyze a transcription and return a synthesis + per-criterion suggestions.
     *
     * @param  array  $criteria  Rows from the criteria table
     * @return array{synthesis: string, global_grade: float|null, criteria: array}
     */
    public function analyze(
        string $transcription,
        array  $criteria,
        string $evalMode  = 'numerical',
        int    $maxPoints = 20
    ): array {
        $prompt = $this->buildAnalysisPrompt($transcription, $criteria, $evalMode, $maxPoints);
        $raw    = $this->llmComplete($prompt);

        return $this->parseAnalysisResponse($raw, $criteria, $evalMode, $maxPoints);
    }

    /**
     * Generate a report card appreciation from multiple correction syntheses.
     *
     * @param  string[]     $syntheses    Array of AI synthesis texts for one student
     * @param  string       $studentName
     * @param  string       $period       'Trimestre 1' | 'Semestre 2' etc.
     * @param  string|null  $customPrompt Optional teacher-defined prompt template.
     *                                    May contain {student}, {period}, {syntheses} placeholders.
     */
    public const DEFAULT_BULLETIN_PROMPT =
        "Tu es un enseignant qui rédige une appréciation de bulletin scolaire.\n" .
        "Voici les synthèses d'évaluation de l'élève {student} sur la période {period} :\n\n" .
        "{syntheses}\n\n" .
        "Rédige une appréciation concise (3-5 phrases) pour le bulletin scolaire de cet élève.\n" .
        "L'appréciation doit être bienveillante, précise, et mentionner les points forts et les axes de progrès.\n" .
        "Ne commence pas par le nom de l'élève. Réponds directement avec l'appréciation, sans introduction ni explication.";

    public function generateReportCard(array $syntheses, string $studentName, string $period, ?string $customPrompt = null): string
    {
        $synthesesText = implode("\n\n---\n\n", $syntheses);

        if ($customPrompt !== null && $customPrompt !== '') {
            $prompt = str_replace(
                ['{student}', '{period}', '{syntheses}'],
                [$studentName, $period, $synthesesText],
                $customPrompt
            );
        } else {
            $prompt = str_replace(
                ['{student}', '{period}', '{syntheses}'],
                [$studentName, $period, $synthesesText],
                self::DEFAULT_BULLETIN_PROMPT
            );
        }

        return trim($this->llmComplete($prompt));
    }

    // -----------------------------------------------------------------------
    // LLM backend dispatch
    // -----------------------------------------------------------------------

    private function llmComplete(string $prompt): string
    {
        return match (LLM_PROVIDER) {
            'openai_api' => $this->openaiComplete($prompt),
            'ollama'     => $this->ollamaComplete($prompt),
            default      => $this->mistralComplete($prompt),
        };
    }

    private function mistralComplete(string $prompt): string
    {
        $apiKey = MISTRAL_API_KEY;
        if (!$apiKey) throw new \RuntimeException('MISTRAL_API_KEY not configured');

        return $this->chatComplete(MISTRAL_API_URL, MISTRAL_MODEL, $prompt, [
            'Authorization: Bearer ' . $apiKey,
            'Content-Type: application/json',
        ]);
    }

    private function openaiComplete(string $prompt): string
    {
        $apiKey = OPENAI_API_KEY;
        if (!$apiKey) throw new \RuntimeException('OPENAI_API_KEY not configured');

        return $this->chatComplete(OPENAI_API_URL, OPENAI_MODEL, $prompt, [
            'Authorization: Bearer ' . $apiKey,
            'Content-Type: application/json',
        ]);
    }

    private function ollamaComplete(string $prompt): string
    {
        return $this->chatComplete(OLLAMA_URL, OLLAMA_MODEL, $prompt, [
            'Content-Type: application/json',
        ], 'ollama');
    }

    private function chatComplete(
        string $url,
        string $model,
        string $prompt,
        array  $headers,
        string $format = 'openai'
    ): string {
        $body = $format === 'ollama'
            ? json_encode(['model' => $model, 'messages' => [['role' => 'user', 'content' => $prompt]], 'stream' => false])
            : json_encode(['model' => $model, 'messages' => [['role' => 'user', 'content' => $prompt]], 'temperature' => 0.3]);

        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST           => true,
            CURLOPT_HTTPHEADER     => $headers,
            CURLOPT_POSTFIELDS     => $body,
            CURLOPT_TIMEOUT        => 120,
        ]);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($httpCode !== 200 || !$response) {
            throw new \RuntimeException("LLM API error (HTTP $httpCode): $response");
        }

        $data = json_decode($response, true);

        if ($format === 'ollama') {
            return $data['message']['content']
                ?? throw new \RuntimeException('Unexpected Ollama response');
        }
        return $data['choices'][0]['message']['content']
            ?? throw new \RuntimeException('Unexpected LLM API response');
    }

    // -----------------------------------------------------------------------
    // Prompt builder
    // -----------------------------------------------------------------------

    private function buildAnalysisPrompt(
        string $transcription,
        array  $criteria,
        string $evalMode,
        int    $maxPoints
    ): string {
        $criteriaList = '';
        foreach ($criteria as $c) {
            $criteriaList .= "- {$c['name']} (barème : {$c['max_points']})\n";
        }
        if (!$criteriaList) $criteriaList = "- Évaluation globale\n";

        $gradeInstr = $evalMode === 'competency'
            ? 'Utilise les niveaux : non_acquis | en_cours | acquis | dépasse.'
            : "Propose une note numérique sur $maxPoints.";

        return <<<PROMPT
Tu es un assistant pédagogique. Analyse la transcription suivante d'une correction orale d'enseignant.

TRANSCRIPTION :
{$transcription}

CRITÈRES D'ÉVALUATION :
{$criteriaList}

{$gradeInstr}

Réponds UNIQUEMENT en JSON valide avec ce format :
{
  "synthesis": "Synthèse pédagogique de 3-5 phrases...",
  "global_grade": <note numérique ou null>,
  "criteria": {
    "<nom du critère>": {
      "grade": <note ou null>,
      "comment": "commentaire court"
    }
  }
}
PROMPT;
    }

    // -----------------------------------------------------------------------
    // Response parser
    // -----------------------------------------------------------------------

    private function parseAnalysisResponse(
        string $raw,
        array  $criteria,
        string $evalMode,
        int    $maxPoints
    ): array {
        // Extract JSON block
        if (preg_match('/\{.*\}/s', $raw, $m)) {
            $data = json_decode($m[0], true);
        } else {
            $data = null;
        }

        if (!is_array($data)) {
            // Fallback: return raw as synthesis
            return ['synthesis' => trim($raw), 'global_grade' => null, 'criteria' => []];
        }

        return [
            'synthesis'    => $data['synthesis'] ?? '',
            'global_grade' => isset($data['global_grade']) ? (float)$data['global_grade'] : null,
            'criteria'     => $data['criteria'] ?? [],
        ];
    }
}
