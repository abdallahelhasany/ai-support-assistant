<?php

namespace Tests\Unit;

use App\Services\Ai\ExtractiveChatDriver;
use App\Services\Ai\HashedEmbeddingDriver;
use App\Services\Knowledge\PassageHit;
use App\Services\Knowledge\Retriever;
use App\Support\Tokenizer;
use PHPUnit\Framework\TestCase;

class LocalDriversTest extends TestCase
{
    public function test_hashed_embeddings_are_deterministic_and_unit_length(): void
    {
        $driver = new HashedEmbeddingDriver(new Tokenizer, 256);

        [$a, $b] = $driver->embed(['reset password email', 'reset password email']);

        $this->assertSame($a, $b);
        $this->assertCount(256, $a);
        $this->assertEqualsWithDelta(1.0, sqrt(array_sum(array_map(fn ($v) => $v * $v, $a))), 0.001);
        $this->assertSame('local-hash-v1-256', $driver->identifier());
    }

    public function test_text_without_terms_embeds_to_the_zero_vector_and_scores_zero(): void
    {
        $driver = new HashedEmbeddingDriver(new Tokenizer, 64);
        [$empty, $other] = $driver->embed(['the and of', 'refund policy']);

        $this->assertSame(0.0, Retriever::cosine($empty, $other));
    }

    public function test_cosine_of_related_texts_beats_unrelated_texts(): void
    {
        $driver = new HashedEmbeddingDriver(new Tokenizer, 1024);
        [$q, $near, $far] = $driver->embed(['refund money back', 'refund money returns to card', 'custom domain dns record']);

        $this->assertGreaterThan(Retriever::cosine($q, $far), Retriever::cosine($q, $near));
        $this->assertEqualsWithDelta(1.0, Retriever::cosine($q, $q), 0.001);
    }

    public function test_extractive_answer_uses_only_sentences_from_the_passages(): void
    {
        $passage = new PassageHit(1, 1, 'Refund policy', 'refund-policy',
            'Refunds are available for 30 days. Shipping takes five days. Refunds go to the original card.', 0.6);

        $answer = (new ExtractiveChatDriver(new Tokenizer))->answer('how do refunds work', [$passage]);

        $this->assertSame('Refunds are available for 30 days. Refunds go to the original card.', $answer);
    }

    public function test_extractive_answer_falls_back_to_first_sentence_without_overlap(): void
    {
        $passage = new PassageHit(1, 1, 'T', 't', 'Opening sentence here. Another one.', 0.5);

        $this->assertSame('Opening sentence here.', (new ExtractiveChatDriver(new Tokenizer))->answer('zzz qqq', [$passage]));
    }

    public function test_extractive_driver_says_what_it_is(): void
    {
        $this->assertStringContainsString('no language model', (new ExtractiveChatDriver(new Tokenizer))->label());
    }
}
