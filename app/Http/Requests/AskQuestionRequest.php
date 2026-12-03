<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class AskQuestionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return ['question' => ['required', 'string', 'min:3', 'max:500']];
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->question)) {
            $this->merge(['question' => trim($this->question)]);
        }
    }
}
