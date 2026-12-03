<?php

namespace Tests\Unit;

use App\Services\Knowledge\Chunker;
use App\Support\Tokenizer;
use PHPUnit\Framework\TestCase;

class ChunkerTest extends TestCase
{
    private function chunker(): Chunker
    {
        return new Chunker(new Tokenizer);
    }

    public function test_short_article_stays_in_one_chunk(): void
    {
        $chunks = $this->chunker()->split("First paragraph.\n\nSecond paragraph.", 300);

        $this->assertSame(['First paragraph. Second paragraph.'], $chunks);
    }

    public function test_long_article_is_split_and_no_chunk_exceeds_the_limit(): void
    {
        $paragraphs = [];
        for ($i = 1; $i <= 12; $i++) {
            $paragraphs[] = "Paragraph number {$i} explains topic {$i} in a couple of sentences. It adds a second sentence about detail {$i}.";
        }
        $chunks = $this->chunker()->split(implode("\n\n", $paragraphs), 200);

        $this->assertGreaterThan(5, count($chunks));
        foreach ($chunks as $chunk) {
            $this->assertLessThanOrEqual(200, mb_strlen($chunk));
        }
        $this->assertStringContainsString('Paragraph number 12', end($chunks));
    }

    public function test_a_single_oversized_paragraph_is_split_on_sentences(): void
    {
        $text = implode(' ', array_map(fn ($i) => "Sentence {$i} says something specific.", range(1, 20)));
        $chunks = $this->chunker()->split($text, 120);

        $this->assertGreaterThan(3, count($chunks));
        $this->assertSame(preg_replace('/\s+/', ' ', $text), implode(' ', $chunks));
    }

    public function test_a_sentence_longer_than_the_limit_is_wrapped(): void
    {
        $chunks = $this->chunker()->split(str_repeat('word ', 100), 100);

        foreach ($chunks as $chunk) {
            $this->assertLessThanOrEqual(100, mb_strlen($chunk));
        }
        $this->assertGreaterThan(1, count($chunks));
    }

    public function test_empty_body_gives_no_chunks(): void
    {
        $this->assertSame([], $this->chunker()->split("  \n\n ", 300));
    }
}
