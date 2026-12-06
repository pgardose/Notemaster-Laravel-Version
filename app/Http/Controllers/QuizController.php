<?php

namespace App\Http\Controllers;

use App\Exceptions\AiServiceException;
use App\Models\Note;
use App\Services\AiService;
use Illuminate\Support\Facades\Auth;

class QuizController extends Controller
{
    public function __construct(private AiService $aiService)
    {
    }

    public function generate(Note $note)
    {
        // Ownership check
        if ($note->user_id !== Auth::id()) {
            return response()->json(['error' => 'Forbidden'], 403);
        }

        $content = trim($note->original_content ?? $note->summary ?? '');

        if (empty($content)) {
            return response()->json(['error' => 'Note has no content to generate a quiz from.'], 422);
        }

        // Truncate to avoid token overrun (Gemini 2.5 Flash is fine but be safe)
        if (strlen($content) > 12000) {
            $content = substr($content, 0, 12000);
        }

        try {
            $raw = $this->aiService->generateQuiz($content);
            $questions = $this->extractAndValidate($raw);

            if ($questions === null) {
                // Log the raw response so you can debug in storage/logs/laravel.log
                \Log::warning('Quiz JSON parse failed. Raw Gemini output: ' . $raw);
                return response()->json(['error' => 'AI returned invalid quiz data. Please try again.'], 422);
            }

            // Return the array directly — JS does Array.isArray(data)
            return response()->json($questions);

        } catch (\Exception $e) {
            if ($e instanceof AiServiceException && $e->isNotConfigured()) {
                throw $e; // rendered as a clear "not configured" JSON error
            }

            \Log::error('QuizController error: ' . $e->getMessage());
            return response()->json(['error' => 'Quiz generation failed. Please try again.'], 500);
        }
    }

    // ── Extract + validate JSON ───────────────────────────────────

    private function extractAndValidate(string $raw): ?array
    {
        if (empty(trim($raw))) return null;

        // Step 1: Strip ALL possible markdown fence variants
        // Handles ```json, ```JSON, ```\n, ~~~json, etc.
        $cleaned = preg_replace('/^```[a-zA-Z]*\s*/m', '', $raw);
        $cleaned = preg_replace('/^~~~[a-zA-Z]*\s*/m', '', $cleaned);
        $cleaned = preg_replace('/```\s*$/m', '', $cleaned);
        $cleaned = preg_replace('/~~~\s*$/m', '', $cleaned);
        $cleaned = trim($cleaned);

        // Step 2: Extract substring between first [ and last ]
        $start = strpos($cleaned, '[');
        $end   = strrpos($cleaned, ']');

        if ($start === false || $end === false || $end <= $start) {
            return null;
        }

        $jsonString = substr($cleaned, $start, $end - $start + 1);

        // Step 3: Decode
        $decoded = json_decode($jsonString, true);

        if (!is_array($decoded) || count($decoded) === 0) {
            return null;
        }

        // Step 4: Validate and normalise each question
        $validated = [];
        foreach ($decoded as $item) {
            if (!isset($item['question'], $item['options'], $item['answer'])) continue;
            if (!is_array($item['options']) || count($item['options']) < 2) continue;
            if (!is_string($item['question']) || !is_string($item['answer'])) continue;

            // Normalise: if answer is just a letter like "B", find the matching option
            $answer = $item['answer'];
            if (preg_match('/^[A-D]$/', trim($answer))) {
                $letter = strtoupper(trim($answer));
                foreach ($item['options'] as $opt) {
                    if (str_starts_with($opt, $letter . ')') || str_starts_with($opt, $letter . '.')) {
                        $answer = $opt;
                        break;
                    }
                }
            }

            // Verify answer matches one of the options (after normalisation)
            $matchFound = in_array($answer, $item['options']);

            // If still no match, just use the first option as fallback
            // (better than failing entirely)
            if (!$matchFound) {
                $answer = $item['options'][0];
            }

            $validated[] = [
                'question' => strip_tags(trim($item['question'])),
                'options'  => array_values(array_map(fn($o) => strip_tags(trim($o)), $item['options'])),
                'answer'   => strip_tags(trim($answer)),
            ];
        }

        return count($validated) >= 3 ? $validated : null;
    }
}