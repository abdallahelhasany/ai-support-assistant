<?php

namespace App\Contracts;

use App\Services\Knowledge\PassageHit;

interface ChatDriver
{
    /**
     * Human readable label of what composes the answer. Shown to users so a
     * local deterministic driver is never mistaken for a language model.
     */
    public function label(): string;

    /**
     * Compose an answer to the question using only the supplied passages.
     *
     * @param  list<PassageHit>  $passages  best match first
     */
    public function answer(string $question, array $passages): string;
}
