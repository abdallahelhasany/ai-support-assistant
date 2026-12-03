<?php

namespace App\Services\Ai;

use App\Contracts\ChatDriver;
use App\Exceptions\DriverException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

/**
 * Real HTTP adapter for an OpenAI-compatible /chat/completions endpoint.
 * Configured only through environment variables. The demo never calls it.
 */
class OpenAiChatDriver implements ChatDriver
{
    private const SYSTEM_PROMPT = 'You are a customer support assistant. Answer the question using only the numbered passages from the company knowledge base. If the passages do not contain the answer, reply exactly: I do not know. Do not use outside knowledge. Keep the answer short and refer to passages by their number.';

    public function __construct(
        private readonly string $baseUrl,
        private readonly ?string $apiKey,
        private readonly string $model,
        private readonly int $timeout = 30,
    ) {}

    public function label(): string
    {
        return 'OpenAI-compatible model ('.$this->model.')';
    }

    public function answer(string $question, array $passages): string
    {
        if (blank($this->apiKey)) {
            throw new DriverException('OPENAI_API_KEY is not set, the OpenAI chat driver cannot be used.');
        }

        $context = collect($passages)
            ->map(fn ($passage, int $i) => '['.($i + 1).'] '.$passage->articleTitle.': '.$passage->content)
            ->implode("\n\n");

        try {
            $response = Http::withToken($this->apiKey)
                ->acceptJson()
                ->timeout($this->timeout)
                ->post($this->baseUrl.'/chat/completions', [
                    'model' => $this->model,
                    'temperature' => 0,
                    'messages' => [
                        ['role' => 'system', 'content' => self::SYSTEM_PROMPT],
                        ['role' => 'user', 'content' => "Passages:\n\n".$context."\n\nQuestion: ".$question],
                    ],
                ]);
        } catch (ConnectionException $e) {
            throw new DriverException('Chat request failed: '.$e->getMessage(), 0, $e);
        }

        if ($response->failed()) {
            throw new DriverException('Chat request returned HTTP '.$response->status().'.');
        }

        $content = $response->json('choices.0.message.content');
        if (! is_string($content) || trim($content) === '') {
            throw new DriverException('Chat response did not contain an answer.');
        }

        return trim($content);
    }
}
