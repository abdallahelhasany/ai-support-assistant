<?php

namespace Tests\Unit;

use App\Support\Tokenizer;
use PHPUnit\Framework\TestCase;

class TokenizerTest extends TestCase
{
    public function test_terms_drop_stop_words_and_stem_plurals(): void
    {
        $terms = (new Tokenizer)->terms('How do I reset my passwords?');

        $this->assertSame(['reset', 'password'], $terms);
    }

    public function test_terms_keep_repeats_and_non_latin_words(): void
    {
        $terms = (new Tokenizer)->terms('refund refund كلمة');

        $this->assertSame(['refund', 'refund', 'كلمة'], $terms);
    }

    public function test_sentences_split_on_punctuation_and_line_breaks(): void
    {
        $sentences = (new Tokenizer)->sentences("One thing. Another thing!\nThird line");

        $this->assertSame(['One thing.', 'Another thing!', 'Third line'], $sentences);
    }

    public function test_question_normalisation_ignores_case_spacing_and_punctuation(): void
    {
        $t = new Tokenizer;

        $this->assertSame(
            $t->normalizeQuestion('Do you ship to Mars?'),
            $t->normalizeQuestion("  do YOU ship   to mars ?!  "),
        );
    }
}
