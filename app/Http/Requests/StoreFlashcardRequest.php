<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreFlashcardRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; 
    }

    public function rules(): array
    {
        return [
            'upload_id' => 'required|exists:uploads,id',
            'question' => 'required|string|min:3|max:500',
            'answer' => 'required|string|min:3|max:1000',
            'category' => 'nullable|string|max:100',
            'difficulty' => 'nullable|in:easy,medium,hard',
            'order' => 'nullable|integer|min:0',
        ];
    }

    public function messages(): array
    {
        return [
            'question.required' => 'Pytanie jest wymagane.',
            'question.min' => 'Pytanie musi mieć min. 3 znaki.',
            'answer.required' => 'Odpowiedź jest wymagana.',
            'upload_id.exists' => 'Wybrany plik nie istnieje.',
        ];
    }
}