<?php

namespace App\Providers;

use App\Contracts\ChatDriver;
use App\Contracts\EmbeddingDriver;
use App\Services\Ai\ExtractiveChatDriver;
use App\Services\Ai\HashedEmbeddingDriver;
use App\Services\Ai\OpenAiChatDriver;
use App\Services\Ai\OpenAiEmbeddingDriver;
use App\Support\Tokenizer;
use InvalidArgumentException;
use Illuminate\Support\ServiceProvider;

class AssistantServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(Tokenizer::class);

        $this->app->bind(EmbeddingDriver::class, function ($app) {
            return match (config('assistant.embedding_driver')) {
                'local' => new HashedEmbeddingDriver(
                    $app->make(Tokenizer::class),
                    (int) config('assistant.local.embedding_dimensions'),
                ),
                'openai' => new OpenAiEmbeddingDriver(
                    config('assistant.openai.base_url'),
                    config('assistant.openai.api_key'),
                    config('assistant.openai.embedding_model'),
                    config('assistant.openai.timeout'),
                ),
                default => throw new InvalidArgumentException('Unknown embedding driver: '.config('assistant.embedding_driver')),
            };
        });

        $this->app->bind(ChatDriver::class, function ($app) {
            return match (config('assistant.chat_driver')) {
                'local' => new ExtractiveChatDriver($app->make(Tokenizer::class)),
                'openai' => new OpenAiChatDriver(
                    config('assistant.openai.base_url'),
                    config('assistant.openai.api_key'),
                    config('assistant.openai.chat_model'),
                    config('assistant.openai.timeout'),
                ),
                default => throw new InvalidArgumentException('Unknown chat driver: '.config('assistant.chat_driver')),
            };
        });
    }
}
