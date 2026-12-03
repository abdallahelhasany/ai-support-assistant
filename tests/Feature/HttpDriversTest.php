<?php

namespace Tests\Feature;

use App\Actions\AnswerQuestion;
use App\Contracts\ChatDriver;
use App\Contracts\EmbeddingDriver;
use App\Exceptions\DriverException;
use App\Models\ChatMessage;
use App\Models\Ticket;
use App\Services\Ai\OpenAiChatDriver;
use App\Services\Ai\OpenAiEmbeddingDriver;
use App\Services\Knowledge\PassageHit;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\Concerns\MakesArticles;
use Tests\TestCase;

class HttpDriversTest extends TestCase
{
    use MakesArticles, RefreshDatabase;

    private function embeddingDriver(?string $key = 'sk-test'): OpenAiEmbeddingDriver
    {
        return new OpenAiEmbeddingDriver('https://llm.example.test/v1', $key, 'embed-small', 5);
    }

    private function chatDriver(?string $key = 'sk-test'): OpenAiChatDriver
    {
        return new OpenAiChatDriver('https://llm.example.test/v1', $key, 'chat-mini', 5);
    }

    private function passage(): PassageHit
    {
        return new PassageHit(7, 3, 'Refund policy', 'refund-policy', 'Refunds are available for 30 days.', 0.8);
    }

    public function test_embedding_request_shape_and_response_ordering(): void
    {
        Http::fake(['llm.example.test/*' => Http::response(['data' => [
            ['index' => 1, 'embedding' => [0.3, 0.4]],
            ['index' => 0, 'embedding' => [0.1, 0.2]],
        ]])]);

        $vectors = $this->embeddingDriver()->embed(['first text', 'second text']);

        $this->assertSame([[0.1, 0.2], [0.3, 0.4]], $vectors);
        Http::assertSent(function (Request $request) {
            return $request->url() === 'https://llm.example.test/v1/embeddings'
                && $request->method() === 'POST'
                && $request->hasHeader('Authorization', 'Bearer sk-test')
                && $request['model'] === 'embed-small'
                && $request['input'] === ['first text', 'second text'];
        });
    }

    public function test_embedding_driver_identifier_names_the_model(): void
    {
        $this->assertSame('openai:embed-small', $this->embeddingDriver()->identifier());
    }

    public function test_embedding_http_error_raises_a_driver_exception(): void
    {
        Http::fake(['*' => Http::response(['error' => 'rate limited'], 429)]);

        $this->expectException(DriverException::class);
        $this->expectExceptionMessage('HTTP 429');
        $this->embeddingDriver()->embed(['text']);
    }

    public function test_embedding_response_with_wrong_count_is_rejected(): void
    {
        Http::fake(['*' => Http::response(['data' => [['index' => 0, 'embedding' => [0.1]]]])]);

        $this->expectException(DriverException::class);
        $this->embeddingDriver()->embed(['one', 'two']);
    }

    public function test_embedding_without_an_api_key_never_calls_the_network(): void
    {
        Http::fake();

        try {
            $this->embeddingDriver(null)->embed(['text']);
            $this->fail('Expected a DriverException');
        } catch (DriverException $e) {
            $this->assertStringContainsString('OPENAI_API_KEY', $e->getMessage());
        }
        Http::assertNothingSent();
    }

    public function test_chat_request_shape_carries_the_passages_and_the_question(): void
    {
        Http::fake(['llm.example.test/*' => Http::response(['choices' => [['message' => ['content' => ' Refunds last 30 days. ']]]])]);

        $answer = $this->chatDriver()->answer('How long do refunds last?', [$this->passage()]);

        $this->assertSame('Refunds last 30 days.', $answer);
        Http::assertSent(function (Request $request) {
            $messages = $request['messages'];

            return $request->url() === 'https://llm.example.test/v1/chat/completions'
                && $request->hasHeader('Authorization', 'Bearer sk-test')
                && $request['model'] === 'chat-mini'
                && $request['temperature'] === 0
                && $messages[0]['role'] === 'system'
                && str_contains($messages[0]['content'], 'only the numbered passages')
                && $messages[1]['role'] === 'user'
                && str_contains($messages[1]['content'], '[1] Refund policy: Refunds are available for 30 days.')
                && str_contains($messages[1]['content'], 'Question: How long do refunds last?');
        });
    }

    public function test_chat_http_error_and_empty_answer_raise_driver_exceptions(): void
    {
        Http::fake(['*' => Http::sequence()
            ->push('boom', 500)
            ->push(['choices' => [['message' => ['content' => '  ']]]])]);

        foreach ([1, 2] as $_) {
            try {
                $this->chatDriver()->answer('q', [$this->passage()]);
                $this->fail('Expected a DriverException');
            } catch (DriverException $e) {
                $this->assertNotSame('', $e->getMessage());
            }
        }
    }

    public function test_chat_without_an_api_key_never_calls_the_network(): void
    {
        Http::fake();

        $this->expectException(DriverException::class);
        try {
            $this->chatDriver(null)->answer('q', [$this->passage()]);
        } finally {
            Http::assertNothingSent();
        }
    }

    public function test_the_container_resolves_the_driver_named_in_config(): void
    {
        $this->assertStringContainsString('no language model', app(ChatDriver::class)->label());
        $this->assertStringStartsWith('local-hash', app(EmbeddingDriver::class)->identifier());

        config([
            'assistant.chat_driver' => 'openai',
            'assistant.embedding_driver' => 'openai',
            'assistant.openai.embedding_model' => 'text-embedding-3-small',
        ]);

        $this->assertInstanceOf(OpenAiChatDriver::class, app(ChatDriver::class));
        $this->assertInstanceOf(OpenAiEmbeddingDriver::class, app(EmbeddingDriver::class));
        $this->assertSame('openai:text-embedding-3-small', app(EmbeddingDriver::class)->identifier());
    }

    public function test_an_unknown_driver_name_is_refused(): void
    {
        config(['assistant.chat_driver' => 'mystery']);

        $this->expectException(\InvalidArgumentException::class);
        app(ChatDriver::class);
    }

    public function test_full_flow_with_both_http_drivers_over_a_faked_client(): void
    {
        config([
            'assistant.chat_driver' => 'openai',
            'assistant.embedding_driver' => 'openai',
            'assistant.openai.api_key' => 'sk-test',
            'assistant.openai.base_url' => 'https://llm.example.test/v1',
            'assistant.confidence_threshold' => 0.5,
        ]);
        Http::fake(function (Request $request) {
            if (str_ends_with($request->url(), '/embeddings')) {
                $data = [];
                foreach ($request['input'] as $i => $text) {
                    $data[] = ['index' => $i, 'embedding' => str_contains($text, 'efund') ? [1.0, 0.0] : [0.0, 1.0]];
                }

                return Http::response(['data' => $data]);
            }

            return Http::response(['choices' => [['message' => ['content' => 'Refunds are available for 30 days. [1]']]]]);
        });

        $this->refundArticle();
        $answered = app(AnswerQuestion::class)->handle($this->chatSession(), 'Can I get a refund?');
        $escalated = app(AnswerQuestion::class)->handle($this->chatSession(), 'Where is your office?');

        $this->assertSame(ChatMessage::OUTCOME_ANSWERED, $answered->outcome);
        $this->assertSame('Refunds are available for 30 days. [1]', $answered->body);
        $this->assertSame(1.0, $answered->confidence);
        $this->assertSame('OpenAI-compatible model (gpt-4o-mini)', $answered->answered_with);
        $this->assertSame(ChatMessage::OUTCOME_ESCALATED, $escalated->outcome);
        $this->assertSame(1, Ticket::count());
        $chatCalls = Http::recorded(fn (Request $r) => str_ends_with($r->url(), '/chat/completions'));
        $this->assertCount(1, $chatCalls, 'the model is not called for a question below the threshold');
    }

    public function test_a_failing_model_call_stores_nothing_and_tells_the_visitor(): void
    {
        config([
            'assistant.chat_driver' => 'openai',
            'assistant.openai.api_key' => 'sk-test',
            'assistant.confidence_threshold' => 0.1,
        ]);
        $this->passwordArticle();
        Http::fake(['*' => Http::response('down', 503)]);

        $this->post('/ask', ['question' => 'How do I reset my password?'])
            ->assertSessionHasErrors('question');

        $this->assertSame(0, ChatMessage::count());
        $this->assertSame(0, Ticket::count());
    }
}
