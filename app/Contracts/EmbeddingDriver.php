<?php

namespace App\Contracts;

interface EmbeddingDriver
{
    /**
     * Stable identifier of the embedding space. Stored with every indexed chunk
     * so vectors from different drivers or models are never compared.
     */
    public function identifier(): string;

    /**
     * Turn each text into a vector. The result keeps the order of the input.
     *
     * @param  list<string>  $texts
     * @return list<list<float>>
     */
    public function embed(array $texts): array;
}
