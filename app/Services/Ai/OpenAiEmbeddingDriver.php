<?php

namespace App\Services\Ai;

use App\Contracts\EmbeddingDriver;
use App\Exceptions\DriverException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

/**
 * Real HTTP adapter for an OpenAI-compatible /embeddings endpoint. Configured
 * only through environment variables. The demo never calls it.
 */
class OpenAiEmbeddingDriver implements EmbeddingDriver
{
    public function __construct(
        private readonly string $baseUrl,
        private readonly ?string $apiKey,
        private readonly string $model,
        private readonly int $timeout = 30,
    ) {}

    public function identifier(): string
    {
        return 'openai:'.$this->model;
    }

    public function embed(array $texts): array
    {
        $texts = array_values($texts);
        if ($texts === []) {
            return [];
        }
        if (blank($this->apiKey)) {
            throw new DriverException('OPENAI_API_KEY is not set, the OpenAI embedding driver cannot be used.');
        }

        try {
            $response = Http::withToken($this->apiKey)
                ->acceptJson()
                ->timeout($this->timeout)
                ->post($this->baseUrl.'/embeddings', ['model' => $this->model, 'input' => $texts]);
        } catch (ConnectionException $e) {
            throw new DriverException('Embedding request failed: '.$e->getMessage(), 0, $e);
        }

        if ($response->failed()) {
            throw new DriverException('Embedding request returned HTTP '.$response->status().'.');
        }

        $data = $response->json('data');
        if (! is_array($data) || count($data) !== count($texts)) {
            throw new DriverException('Embedding response did not contain one vector per input.');
        }

        usort($data, fn (array $a, array $b) => ($a['index'] ?? 0) <=> ($b['index'] ?? 0));

        return array_map(fn (array $row) => array_map('floatval', $row['embedding']), $data);
    }
}
