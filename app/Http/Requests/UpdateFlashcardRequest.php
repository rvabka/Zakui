<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateFlashcardRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'question' => 'sometimes|required|string|min:3|max:500',
            'answer' => 'sometimes|required|string|min:3|max:1000',
            'category' => 'nullable|string|max:100',
            'difficulty' => 'nullable|in:easy,medium,hard',
            'order' => 'nullable|integer|min:0',
        ];
    }
}