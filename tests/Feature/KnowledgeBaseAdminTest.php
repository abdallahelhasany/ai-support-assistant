<?php

namespace Tests\Feature;

use App\Actions\AnswerQuestion;
use App\Models\Article;
use App\Models\ArticleChunk;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\MakesArticles;
use Tests\TestCase;

class KnowledgeBaseAdminTest extends TestCase
{
    use MakesArticles, RefreshDatabase;

    public function test_guests_are_sent_to_the_login_page(): void
    {
        foreach (['/admin', '/admin/articles', '/admin/tickets', '/admin/unanswered', '/admin/conversations'] as $url) {
            $this->get($url)->assertRedirect('/login');
        }
    }

    public function test_staff_can_sign_in_and_out(): void
    {
        $user = User::factory()->create(['password' => 'secret-pass-123']);

        $this->post('/login', ['email' => $user->email, 'password' => 'wrong'])->assertSessionHasErrors('email');
        $this->post('/login', ['email' => $user->email, 'password' => 'secret-pass-123'])->assertRedirect('/admin');
        $this->assertAuthenticatedAs($user);
        $this->post('/logout')->assertRedirect('/');
        $this->assertGuest();
    }

    public function test_admin_creates_an_article_and_it_is_chunked_and_indexed(): void
    {
        $body = collect(range(1, 8))->map(fn ($i) => "Paragraph {$i} covers webhook retries and delivery logs in detail so that the article needs several passages.")->implode("\n\n");

        $response = $this->actingAs(User::factory()->admin()->create())->post('/admin/articles', [
            'title' => 'Webhook delivery',
            'category' => 'Platform',
            'body' => $body,
            'is_published' => '1',
        ]);

        $article = Article::firstOrFail();
        $response->assertRedirect(route('admin.articles.show', $article));
        $this->assertSame('webhook-delivery', $article->slug);
        $this->assertGreaterThan(2, $article->chunks()->count());
        $this->assertSame(['local-hash-v1-1024'], $article->chunks()->pluck('embedding_model')->unique()->all());
    }

    public function test_editing_an_article_replaces_its_chunks_and_keeps_the_slug(): void
    {
        $admin = User::factory()->admin()->create();
        $article = $this->article('Old title', 'The first version talks about invoices and tax numbers on the billing page.');
        $oldChunkIds = $article->chunks()->pluck('id')->all();

        $this->actingAs($admin)->put("/admin/articles/{$article->id}", [
            'title' => 'New title',
            'category' => 'Billing',
            'body' => 'The second version talks about refunds and cards on the billing page instead.',
            'is_published' => '1',
        ])->assertRedirect();

        $article->refresh();
        $this->assertSame('old-title', $article->slug);
        $this->assertSame('New title', $article->title);
        $this->assertNotEmpty($article->chunks);
        $this->assertEmpty(array_intersect($oldChunkIds, $article->chunks()->pluck('id')->all()));
        $this->assertStringContainsString('refunds', $article->chunks->first()->content);
    }

    public function test_duplicate_titles_get_unique_slugs(): void
    {
        $a = $this->article('Same title', 'Some body text that is long enough to be valid.');
        $b = $this->article('Same title', 'Another body text that is long enough to be valid.');

        $this->assertSame('same-title', $a->slug);
        $this->assertSame('same-title-2', $b->slug);
    }

    public function test_agents_cannot_create_edit_or_delete_articles(): void
    {
        $agent = User::factory()->create();
        $article = $this->passwordArticle();
        $payload = ['title' => 'X article', 'category' => 'C', 'body' => str_repeat('text ', 10)];

        $this->actingAs($agent)->get('/admin/articles/create')->assertForbidden();
        $this->post('/admin/articles', $payload)->assertForbidden();
        $this->put("/admin/articles/{$article->id}", $payload)->assertForbidden();
        $this->delete("/admin/articles/{$article->id}")->assertForbidden();
        $this->get('/admin/articles')->assertOk();
        $this->assertSame(1, Article::count());
    }

    public function test_article_form_is_validated(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->post('/admin/articles', ['title' => '', 'category' => '', 'body' => 'short'])
            ->assertSessionHasErrors(['title', 'category', 'body']);
        $this->assertSame(0, Article::count());
    }

    public function test_deleting_an_article_removes_its_chunks(): void
    {
        $article = $this->passwordArticle();

        $this->actingAs(User::factory()->admin()->create())->delete("/admin/articles/{$article->id}")->assertRedirect('/admin/articles');

        $this->assertSame(0, Article::count());
        $this->assertSame(0, ArticleChunk::count());
    }

    public function test_unpublished_articles_return_404_publicly_and_published_ones_render(): void
    {
        $draft = $this->article('Draft article', 'Not ready for customers yet, still being written by the team.', published: false);
        $live = $this->passwordArticle();

        $this->get(route('kb.show', $draft->slug))->assertNotFound();
        $this->get(route('kb.show', $live->slug))->assertOk();
        $this->get('/kb')->assertSee($live->title)->assertDontSee('Draft article');
    }

    public function test_article_page_lists_the_questions_it_actually_answered(): void
    {
        $article = $this->passwordArticle();
        $this->refundArticle();
        $session = $this->chatSession();
        app(AnswerQuestion::class)->handle($session, 'How do I reset my password?');
        app(AnswerQuestion::class)->handle($session, 'what is your refund policy');

        $this->actingAs(User::factory()->create())->get("/admin/articles/{$article->id}")
            ->assertOk()
            ->assertSee('How do I reset my password?')
            ->assertDontSee('what is your refund policy');
        $this->get('/admin/articles')->assertSee('Refund policy');
    }

    public function test_an_agent_resolves_and_reopens_a_ticket(): void
    {
        $agent = User::factory()->create(['name' => 'Karim Agent']);
        app(AnswerQuestion::class)->handle($this->chatSession(), 'Do you sell hardware?');
        $ticket = Ticket::firstOrFail();

        $this->actingAs($agent)->get("/admin/tickets/{$ticket->id}")->assertOk()->assertSee('Escalated from assistant')->assertSee('Do you sell hardware?');
        $this->post("/admin/tickets/{$ticket->id}/resolve", ['resolution_note' => 'Replied by email.'])->assertRedirect();

        $ticket->refresh();
        $this->assertSame(Ticket::RESOLVED, $ticket->status);
        $this->assertSame($agent->id, $ticket->resolved_by);
        $this->assertNotNull($ticket->resolved_at);
        $this->assertSame('Replied by email.', $ticket->resolution_note);

        $this->post("/admin/tickets/{$ticket->id}/reopen")->assertRedirect();
        $this->assertTrue($ticket->refresh()->isOpen());
        $this->assertNull($ticket->resolved_by);
    }

    public function test_ticket_list_filters_by_status(): void
    {
        $session = $this->chatSession();
        app(AnswerQuestion::class)->handle($session, 'Do you sell hardware?');
        app(AnswerQuestion::class)->handle($session, 'Where is your office located?');
        Ticket::where('question', 'Do you sell hardware?')->update(['status' => Ticket::RESOLVED]);

        $this->actingAs(User::factory()->create());
        $this->get('/admin/tickets')->assertSee('Where is your office located?')->assertDontSee('Do you sell hardware?');
        $this->get('/admin/tickets?status=resolved')->assertSee('Do you sell hardware?')->assertDontSee('Where is your office located?');
        $this->get('/admin/tickets?status=all')->assertSee('Do you sell hardware?')->assertSee('Where is your office located?');
    }

    public function test_error_pages_use_the_house_theme(): void
    {
        $this->get('/no-such-page')->assertNotFound()->assertSee('Abdallah Elhasany')->assertSee('Page not found');
    }
}
