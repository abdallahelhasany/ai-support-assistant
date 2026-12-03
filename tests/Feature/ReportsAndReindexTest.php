<?php

namespace Tests\Feature;

use App\Actions\AnswerQuestion;
use App\Models\ArticleChunk;
use App\Models\User;
use App\Services\Knowledge\Retriever;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\Concerns\MakesArticles;
use Tests\TestCase;

class ReportsAndReindexTest extends TestCase
{
    use MakesArticles, RefreshDatabase;

    public function test_unanswered_report_lists_escalated_questions_most_asked_first(): void
    {
        $this->passwordArticle();
        $action = app(AnswerQuestion::class);
        $action->handle($this->chatSession(), 'Where is your office located?');
        foreach (range(1, 3) as $_) {
            $action->handle($this->chatSession(), 'Do you sell hardware?');
        }
        $action->handle($this->chatSession(), 'How do I reset my password?');

        $page = $this->actingAs(User::factory()->create())->get('/admin/unanswered');

        $page->assertOk()->assertSeeInOrder(['Do you sell hardware?', 'Where is your office located?'])
            ->assertDontSee('How do I reset my password?');
    }

    public function test_dashboard_summary_counts_answers_escalations_and_rate(): void
    {
        $this->passwordArticle();
        $session = $this->chatSession();
        $action = app(AnswerQuestion::class);
        $action->handle($session, 'How do I reset my password?');
        $action->handle($session, 'how long is the reset link valid');
        $action->handle($session, 'How do I reset my password?');
        $action->handle($session, 'Do you sell hardware?');

        $summary = app(\App\Services\Reports\KnowledgeReport::class)->summary();

        $this->assertSame(['answered' => 3, 'escalated' => 1, 'rate' => 75.0, 'open_tickets' => 1], $summary);
        $this->actingAs(User::factory()->create())->get('/admin')->assertOk()->assertSee('75%')->assertSee('Do you sell hardware?');
    }

    public function test_conversation_log_shows_questions_answers_and_the_ticket_link(): void
    {
        $this->passwordArticle();
        $session = $this->chatSession();
        app(AnswerQuestion::class)->handle($session, 'How do I reset my password?');
        app(AnswerQuestion::class)->handle($session, 'Do you sell hardware?');

        $this->actingAs(User::factory()->create());
        $this->get('/admin/conversations')->assertOk()->assertSee(substr($session->uuid, 0, 8));
        $this->get("/admin/conversations/{$session->id}")->assertOk()
            ->assertSee('How do I reset my password?')
            ->assertSee('Do you sell hardware?')
            ->assertSee('Ticket #1')
            ->assertSee('Escalated from assistant');
    }

    public function test_chunks_from_another_embedding_model_are_ignored_until_reindexed(): void
    {
        $this->passwordArticle();
        ArticleChunk::query()->update(['embedding_model' => 'openai:some-other-model']);

        $this->assertSame([], app(Retriever::class)->search('How do I reset my password?', 5));

        $this->artisan('kb:reindex')->assertSuccessful();

        $this->assertNotEmpty(app(Retriever::class)->search('How do I reset my password?', 5));
        $this->assertSame(['local-hash-v1-1024'], ArticleChunk::pluck('embedding_model')->unique()->all());
    }

    public function test_reindex_command_fails_cleanly_when_the_real_driver_has_no_key(): void
    {
        $this->passwordArticle();
        config(['assistant.embedding_driver' => 'openai', 'assistant.openai.api_key' => null]);
        Http::fake();

        $this->artisan('kb:reindex')->assertFailed();

        Http::assertNothingSent();
        $this->assertSame(['local-hash-v1-1024'], ArticleChunk::pluck('embedding_model')->unique()->all());
    }
}
