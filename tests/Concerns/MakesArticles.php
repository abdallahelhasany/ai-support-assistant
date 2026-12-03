<?php

namespace Tests\Concerns;

use App\Actions\IngestArticle;
use App\Models\Article;
use App\Models\ChatSession;
use Illuminate\Support\Str;

trait MakesArticles
{
    protected function article(string $title, string $body, bool $published = true, string $category = 'General'): Article
    {
        return app(IngestArticle::class)->handle([
            'title' => $title,
            'category' => $category,
            'body' => $body,
            'is_published' => $published,
        ]);
    }

    protected function passwordArticle(): Article
    {
        return $this->article(
            'How to reset your password',
            "To reset a forgotten password open the sign in page and choose Forgot password. Enter your account email and we send a reset link.\n\nThe reset link is valid for 60 minutes and works once."
        );
    }

    protected function refundArticle(): Article
    {
        return $this->article(
            'Refund policy',
            "You can ask for a full refund within 30 days of your first payment. Refunds return to the original card within ten business days."
        );
    }

    protected function chatSession(): ChatSession
    {
        return ChatSession::create(['uuid' => (string) Str::uuid()]);
    }
}
