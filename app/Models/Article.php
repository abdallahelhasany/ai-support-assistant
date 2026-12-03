<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Article extends Model
{
    use HasFactory;

    protected $fillable = ['title', 'slug', 'category', 'body', 'is_published'];

    protected function casts(): array
    {
        return ['is_published' => 'boolean'];
    }

    public function chunks(): HasMany
    {
        return $this->hasMany(ArticleChunk::class)->orderBy('position');
    }

    public function citations(): HasMany
    {
        return $this->hasMany(AnswerCitation::class);
    }
}
