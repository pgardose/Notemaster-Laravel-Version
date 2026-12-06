<?php

namespace App\Services;

use App\Exceptions\AiServiceException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;

/**
 * The only place in the app that talks to the Gemini API.
 */
class AiService
{
    private const BASE_URL = 'https://generativelanguage.googleapis.com/v1beta/models';

    private const TIMEOUT_SECONDS = 60;
    private const CONNECT_TIMEOUT_SECONDS = 10;
    private const RETRIES = 2;             // extra attempts on 429/5xx only
    private const RETRY_DELAY_MS = 500;    // multiplied by the attempt number
    private const DEADLINE_SECONDS = 70;   // overall budget for one call, retries included
    private const TIME_LIMIT_HEADROOM_SECONDS = 20; // for work after the call (DB saves, response)

    protected $apiKey;
    protected $model;

    public function __construct()
    {
        $this->apiKey = config('notemaster.gemini.api_key');
        $this->model  = config('notemaster.gemini.model');
    }

    /**
     * Generate summary from text
     */
    public function generateSummary(string $text): string
    {
        $prompt = $this->buildSummaryPrompt($text);
        return $this->cleanText($this->callGemini($prompt, $this->textGenerationConfig()));
    }

    /**
     * Generate chat response
     */
    public function generateChatResponse($noteContent, $summary, $chatHistory, $userQuestion): string
    {
        $prompt = $this->buildChatPrompt($noteContent, $summary, $chatHistory, $userQuestion);
        return $this->cleanText($this->callGemini($prompt, $this->textGenerationConfig()));
    }

    /**
     * Generate a 5-question quiz. Returns Gemini's raw text (expected to be a
     * JSON array); parsing and validation stay in QuizController.
     */
    public function generateQuiz(string $content): string
    {
        return $this->callGemini($this->buildQuizPrompt($content), [
            'temperature'     => 0.3,
            'maxOutputTokens' => 2048,
        ]);
    }

    /**
     * Build summary prompt
     */
    private function buildSummaryPrompt(string $text): string
    {
        return <<<PROMPT
You are an expert study assistant. Analyze the following study notes and create a comprehensive, well-organized summary.

FORMATTING RULES (VERY IMPORTANT):
- Use bullet points with the • symbol (NOT asterisks *)
- Do NOT use markdown formatting
- No ** for bold, no * for bullets, no __ for italics
- Use plain text with • for bullet points
- Be clear and concise

STUDY NOTES:
{$text}

SUMMARY:
PROMPT;
    }

    /**
     * Build chat prompt
     */
    private function buildChatPrompt($noteContent, $summary, $chatHistory, $userQuestion): string
    {
        $prompt = <<<PROMPT
You are a helpful AI study assistant. A student has taken notes and you've summarized them. Now they have a question about their notes.

FORMATTING RULES:
- Do NOT use asterisks (*) for formatting
- No markdown syntax
- Use proper punctuation
- Be conversational

ORIGINAL NOTES:
{$noteContent}

SUMMARY:
{$summary}

CHAT HISTORY:

PROMPT;

        foreach ($chatHistory as $msg) {
            $role    = $msg['role'] === 'user' ? 'Student' : 'Assistant';
            $prompt .= "{$role}: {$msg['content']}\n";
        }

        $prompt .= "\nStudent: {$userQuestion}\n\nAssistant:";

        return $prompt;
    }

    /**
     * Build quiz prompt
     */
    private function buildQuizPrompt(string $content): string
    {
        return <<<PROMPT
You are a quiz generator. Read the study notes below and create exactly 5 multiple-choice questions.

STRICT OUTPUT RULES — follow every rule or the output is invalid:
1. Return ONLY a raw JSON array. No markdown, no code fences, no backticks, no explanation.
2. The array must contain exactly 5 objects.
3. Each object must have exactly these keys:
   - "question": a clear question string
   - "options": an array of exactly 4 strings, each starting with "A) ", "B) ", "C) ", or "D) "
   - "answer": the FULL string of the correct option (must exactly match one of the 4 options)
4. Example of ONE valid object:
{"question":"What is photosynthesis?","options":["A) Cellular respiration","B) Converting light to energy","C) Protein synthesis","D) DNA replication"],"answer":"B) Converting light to energy"}

STUDY NOTES:
{$content}

Return the JSON array now. Nothing else.
PROMPT;
    }

    private function textGenerationConfig(): array
    {
        return [
            'temperature'     => 0.7,
            'maxOutputTokens' => 8192,
            'topP'            => 0.95,
        ];
    }

    /**
     * Strip leftover markdown from summary/chat text (not used for quiz JSON).
     */
    private function cleanText(string $text): string
    {
        $text = str_replace(['**', '__', '_'], '', $text);
        $text = str_replace('*', '•', $text);

        return trim($text);
    }

    /**
     * Call Gemini and return the raw text of the first candidate.
     *
     * The API key is sent in the x-goog-api-key header, never in the URL, so it
     * cannot end up in exception messages or logs.
     */
    private function callGemini(string $prompt, array $generationConfig): string
    {
        if (!$this->apiKey) {
            throw AiServiceException::notConfigured();
        }

        $url = self::BASE_URL . "/{$this->model}:generateContent";

        $this->extendExecutionTimeLimit();

        $deadlineMs = now()->getTimestampMs() + self::DEADLINE_SECONDS * 1000;
        $failedAttempts = 0;

        try {
            $response = Http::withHeaders(['x-goog-api-key' => $this->apiKey])
                ->acceptJson()
                ->timeout(self::TIMEOUT_SECONDS)
                ->connectTimeout(self::CONNECT_TIMEOUT_SECONDS)
                ->retry(
                    self::RETRIES + 1,
                    fn (int $attempt) => $attempt * self::RETRY_DELAY_MS,
                    function (\Throwable $e) use (&$failedAttempts, $deadlineMs) {
                        $failedAttempts++;

                        return $this->isTransient($e)
                            && $this->retryFitsBeforeDeadline($failedAttempts, $deadlineMs);
                    },
                    throw: false,
                )
                ->post($url, [
                    'contents' => [
                        ['parts' => [['text' => $prompt]]],
                    ],
                    'generationConfig' => $generationConfig,
                ]);
        } catch (ConnectionException $e) {
            throw AiServiceException::requestFailed('Gemini connection error: ' . $e->getMessage(), $e);
        }

        if (!$response->successful()) {
            throw AiServiceException::requestFailed(
                'Gemini API error: ' . $response->status() . ' ' . $response->body()
            );
        }

        return $response->json('candidates.0.content.parts.0.text') ?? '';
    }

    /**
     * A retry starts after the backoff and may take the full per-attempt
     * timeout, so only start it if both still fit before the deadline. This
     * caps one call at DEADLINE_SECONDS even when every attempt is a slow 5xx.
     */
    private function retryFitsBeforeDeadline(int $failedAttempts, int $deadlineMs): bool
    {
        $backoffMs = $failedAttempts * self::RETRY_DELAY_MS;
        $latestEndMs = now()->getTimestampMs() + $backoffMs + self::TIMEOUT_SECONDS * 1000;

        return $latestEndMs <= $deadlineMs;
    }

    /**
     * PHP's max_execution_time counts wall-clock time on Windows, so a slow
     * Gemini call could be killed mid-request. Restart the limit with room for
     * the whole deadline. A limit of 0 (unlimited, e.g. the CLI) is left alone.
     */
    private function extendExecutionTimeLimit(): void
    {
        $current = (int) ini_get('max_execution_time');
        $needed  = self::DEADLINE_SECONDS + self::TIME_LIMIT_HEADROOM_SECONDS;

        if ($current !== 0 && function_exists('set_time_limit')) {
            set_time_limit($needed);
        }
    }

    /**
     * Only retry when Gemini answered with 429 or 5xx. Connection errors and
     * timeouts (Laravel's ConnectionException) are not retried: a request that
     * already waited the full timeout should fail fast, not wait three times.
     */
    private function isTransient(\Throwable $e): bool
    {
        return $e instanceof RequestException
            && ($e->response->status() === 429 || $e->response->serverError());
    }
}