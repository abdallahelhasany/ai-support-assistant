<?php

namespace App\Http\Requests;

use App\Models\Article;
use Illuminate\Foundation\Http\FormRequest;

class ArticleRequest extends FormRequest
{
    public function authorize(): bool
    {
        $article = $this->route('article');

        return $article instanceof Article
            ? $this->user()->can('update', $article)
            : $this->user()->can('create', Article::class);
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:160'],
            'category' => ['required', 'string', 'max:60'],
            'body' => ['required', 'string', 'min:20', 'max:30000'],
            'is_published' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * @return array{title:string, category:string, body:string, is_published:bool}
     */
    public function articleData(): array
    {
        $data = $this->validated();
        $data['is_published'] = $this->boolean('is_published');

        return $data;
    }
}
