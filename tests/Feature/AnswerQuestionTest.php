<?php

namespace Tests\Feature;

use App\Actions\AnswerQuestion;
use App\Models\AnswerCitation;
use App\Models\ChatMessage;
use App\Models\Ticket;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\Concerns\MakesArticles;
use Tests\TestCase;

class AnswerQuestionTest extends TestCase
{
    use MakesArticles, RefreshDatabase;

    public function test_answerable_question_returns_the_article_as_its_citation(): void
    {
        Http::fake();
        $password = $this->passwordArticle();
        $this->refundArticle();

        $reply = app(AnswerQuestion::class)->handle($this->chatSession(), 'How do I reset my password?');

        $this->assertSame(ChatMessage::OUTCOME_ANSWERED, $reply->outcome);
        $this->assertStringContainsString('reset link', $reply->body);
        $this->assertGreaterThanOrEqual(0.30, $reply->confidence);
        $this->assertSame([$password->id], $reply->citations->pluck('article_id')->all());
        $this->assertNull($reply->ticket_id);
        $this->assertSame(0, Ticket::count());
        Http::assertNothingSent();
    }

    public function test_the_page_shows_the_answer_with_a_link_to_the_source_article(): void
    {
        $password = $this->passwordArticle();

        $this->post('/ask', ['question' => 'How do I reset my password?'])->assertRedirect('/');
        $page = $this->get('/');

        $page->assertOk()
            ->assertSee('How do I reset my password?')
            ->assertSee('% confidence')
            ->assertSee(route('kb.show', $password->slug), false)
            ->assertSee('Local extractive composer (no language model)');
        $this->get(route('kb.show', $password->slug))->assertOk()->assertSee('Forgot password');
    }

    public function test_off_topic_question_escalates_and_creates_exactly_one_ticket_with_the_confidence(): void
    {
        $this->passwordArticle();

        $reply = app(AnswerQuestion::class)->handle($this->chatSession(), 'What is the weather in Paris tomorrow?');

        $this->assertSame(ChatMessage::OUTCOME_ESCALATED, $reply->outcome);
        $this->assertCount(0, $reply->citations);
        $this->assertSame(1, Ticket::count());

        $ticket = Ticket::first();
        $this->assertSame($ticket->id, $reply->ticket_id);
        $this->assertTrue($ticket->escalated_from_assistant);
        $this->assertSame('What is the weather in Paris tomorrow?', $ticket->question);
        $this->assertLessThan(0.30, $ticket->confidence);
        $this->assertSame($ticket->confidence, $reply->confidence);
        $this->assertIsArray($ticket->retrieval);
        $this->assertStringContainsString("ticket #{$ticket->id}", $reply->body);
        $this->assertStringContainsString('have not guessed', $reply->body);
    }

    public function test_low_confidence_match_records_the_attempted_retrieval_on_the_ticket(): void
    {
        $article = $this->passwordArticle();

        app(AnswerQuestion::class)->handle($this->chatSession(), 'Can I change the colour theme of my account?');

        $ticket = Ticket::firstOrFail();
        $this->assertGreaterThan(0, $ticket->confidence);
        $this->assertLessThan(0.30, $ticket->confidence);
        $this->assertSame($article->id, $ticket->retrieval[0]['article_id']);
        $this->assertSame($ticket->confidence, $ticket->retrieval[0]['score']);
    }

    public function test_the_same_question_twice_does_not_create_two_tickets(): void
    {
        $this->passwordArticle();
        $session = $this->chatSession();
        $action = app(AnswerQuestion::class);

        $first = $action->handle($session, 'Do you offer phone support on Sundays?');
        $second = $action->handle($this->chatSession(), '  do you offer PHONE support on sundays ');

        $this->assertSame(1, Ticket::count());
        $this->assertSame($first->ticket_id, $second->ticket_id);
        $this->assertSame(2, Ticket::first()->asked_count);
        $this->assertStringContainsString('already open as support ticket', $second->body);
    }

    public function test_a_resolved_ticket_does_not_swallow_a_later_repeat_of_the_question(): void
    {
        $session = $this->chatSession();
        $action = app(AnswerQuestion::class);

        $first = $action->handle($session, 'Do you sell hardware?');
        Ticket::find($first->ticket_id)->update(['status' => Ticket::RESOLVED]);
        $second = $action->handle($session, 'Do you sell hardware?');

        $this->assertSame(2, Ticket::count());
        $this->assertNotSame($first->ticket_id, $second->ticket_id);
    }

    public function test_different_unanswerable_questions_get_their_own_tickets(): void
    {
        $session = $this->chatSession();
        $action = app(AnswerQuestion::class);

        $action->handle($session, 'Do you sell hardware?');
        $action->handle($session, 'Where is your office located?');

        $this->assertSame(2, Ticket::count());
    }

    public function test_empty_knowledge_base_escalates_with_zero_confidence(): void
    {
        $reply = app(AnswerQuestion::class)->handle($this->chatSession(), 'How do I reset my password?');

        $this->assertSame(ChatMessage::OUTCOME_ESCALATED, $reply->outcome);
        $this->assertSame(0.0, $reply->confidence);
        $this->assertSame([], Ticket::first()->retrieval);
    }

    public function test_confidence_ordering_picks_the_better_article_of_two(): void
    {
        $shipping = $this->article('Shipping times', 'Standard delivery takes five business days. Express delivery takes two business days within the country.');
        $returns = $this->article('Returns', 'To return an item pack it in the original box and print the return label from your order page.');

        $reply = app(AnswerQuestion::class)->handle($this->chatSession(), 'how many days does express delivery take');

        $this->assertSame($shipping->id, $reply->citations->first()->article_id);
        $this->assertNotContains($returns->id, $reply->citations->pluck('article_id')->all());
        $hits = collect($reply->retrieval);
        $this->assertSame($shipping->id, $hits->first()['article_id']);
        $this->assertSame($hits->pluck('score')->sort()->reverse()->values()->all(), $hits->pluck('score')->all());
    }

    public function test_chunking_splits_long_articles_and_retrieval_finds_a_passage_from_the_middle(): void
    {
        $topics = ['ocean tides', 'alpine glaciers', 'coffee roasting', 'bicycle gears', 'volcano craters', 'tea ceremonies',
            'harbor lighthouses', 'desert caravans', 'violin strings', 'bread baking', 'meteor showers', 'canal locks'];
        $paragraphs = array_map(fn ($t) => "This section describes {$t} and the people who study {$t} every season, including how researchers record what they observe about {$t} over many years.", $topics);
        $paragraphs[6] = 'The invoice export writes semicolon separated columns so the accountant can open it directly.';
        $article = $this->article('Long handbook', implode("\n\n", $paragraphs));

        $this->assertGreaterThan(3, $article->chunks()->count());

        $reply = app(AnswerQuestion::class)->handle($this->chatSession(), 'which columns does the invoice export use for the accountant');

        $this->assertSame(ChatMessage::OUTCOME_ANSWERED, $reply->outcome);
        $this->assertStringContainsString('semicolon separated columns', $reply->citations->first()->excerpt);
        $this->assertStringContainsString('semicolon separated columns', $reply->body);
    }

    public function test_unpublished_articles_are_never_used_for_answers(): void
    {
        $this->article('Internal pricing notes', 'Our secret wholesale discount is forty percent for partners.', published: false);

        $reply = app(AnswerQuestion::class)->handle($this->chatSession(), 'what is the wholesale discount for partners');

        $this->assertSame(ChatMessage::OUTCOME_ESCALATED, $reply->outcome);
        $this->assertSame(0, AnswerCitation::count());
    }

    public function test_the_answer_only_contains_text_from_the_cited_passages(): void
    {
        $this->passwordArticle();

        $reply = app(AnswerQuestion::class)->handle($this->chatSession(), 'how long is the reset link valid');

        $this->assertStringContainsString('valid for 60 minutes', $reply->body);
        $source = $reply->citations->first()->excerpt;
        foreach (preg_split('/(?<=\.)\s+/', $reply->body) as $sentence) {
            $this->assertStringContainsString($sentence, $source);
        }
    }

    public function test_every_message_of_a_conversation_is_logged_in_order(): void
    {
        $this->passwordArticle();
        $session = $this->chatSession();
        $action = app(AnswerQuestion::class);

        $action->handle($session, 'How do I reset my password?');
        $action->handle($session, 'Do you sell hardware?');

        $roles = $session->messages()->pluck('role')->all();
        $this->assertSame(['user', 'assistant', 'user', 'assistant'], $roles);
        $this->assertSame(
            [ChatMessage::OUTCOME_ANSWERED, ChatMessage::OUTCOME_ESCALATED],
            $session->messages()->where('role', 'assistant')->pluck('outcome')->all()
        );
    }

    public function test_question_is_validated(): void
    {
        $this->post('/ask', ['question' => ''])->assertSessionHasErrors('question');
        $this->post('/ask', ['question' => 'hi'])->assertSessionHasErrors('question');
        $this->post('/ask', ['question' => str_repeat('a', 501)])->assertSessionHasErrors('question');
        $this->assertSame(0, ChatMessage::count());
    }

    public function test_conversation_continues_in_one_session_until_reset(): void
    {
        $this->passwordArticle();

        $this->post('/ask', ['question' => 'How do I reset my password?']);
        $this->post('/ask', ['question' => 'Do you sell hardware?']);
        $this->assertSame(1, \App\Models\ChatSession::count());
        $this->assertSame(4, ChatMessage::count());

        $this->post('/conversation/reset')->assertRedirect('/');
        $this->get('/')->assertDontSee('Do you sell hardware?');
        $this->post('/ask', ['question' => 'Where is your office located?']);
        $this->assertSame(2, \App\Models\ChatSession::count());
    }
}
