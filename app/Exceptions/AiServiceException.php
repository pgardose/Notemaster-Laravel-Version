<?php

namespace App\Exceptions;

use Illuminate\Http\JsonResponse;
use RuntimeException;
use Throwable;

/**
 * Thrown by AiService for any Gemini failure.
 *
 * The exception message holds the technical detail and is only logged
 * (Laravel's handler reports it). Users get a friendly JSON message from
 * render(), so API error bodies never reach the browser.
 */
class AiServiceException extends RuntimeException
{
    private bool $notConfigured = false;

    public static function notConfigured(): self
    {
        $e = new self('GEMINI_API_KEY is not configured.');
        $e->notConfigured = true;

        return $e;
    }

    public static function requestFailed(string $detail, ?Throwable $previous = null): self
    {
        return new self($detail, 0, $previous);
    }

    public function isNotConfigured(): bool
    {
        return $this->notConfigured;
    }

    public function render(): JsonResponse
    {
        if ($this->notConfigured) {
            return response()->json([
                'error' => 'AI features are unavailable because the AI service is not configured. Please contact the site administrator.',
            ], 503);
        }

        return response()->json([
            'error' => 'The AI service is having trouble right now. Please try again in a moment.',
        ], 502);
    }
}
