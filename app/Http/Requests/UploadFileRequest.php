<?php
// filepath: /Users/wiktorstefaniak/Desktop/Summly/app/Http/Requests/UploadFileRequest.php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UploadFileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'files' => [
                'required',
                'array',
                'min:1',
                'max:10',
            ],
            'files.*' => [
                'required',
                'file',
                'max:102400', // 100MB
                'mimes:pdf,jpg,jpeg,png,webp',
            ],

            // ✅ Opcje generowania - wszystkie opcjonalne, ale minimum jedna wymagana
            'generate_summary' => 'sometimes|boolean',
            'generate_flashcards' => 'sometimes|boolean',
            'generate_quiz' => 'sometimes|boolean',
            'generate_podcast' => 'sometimes|boolean',

            // ✅ Opcje dla streszczenia (tylko gdy generate_summary = true)
            'summary_type' => 'required_if:generate_summary,true|in:short,medium,detailed',

            // ✅ Liczba fiszek (tylko gdy generate_flashcards = true)
            'flashcard_count' => 'required_if:generate_flashcards,true|integer|min:5|max:50',

            // ✅ Liczba pytań quizu (tylko gdy generate_quiz = true)
            'quiz_question_count' => 'required_if:generate_quiz,true|integer|min:5|max:30',

            // ✅ Opcjonalne własne kategorie
            'custom_categories' => 'sometimes|array|max:5',
            'custom_categories.*' => 'string|max:50',
        ];
    }

    public function messages(): array
    {
        return [
            'files.required' => 'Musisz wybrać co najmniej jeden plik.',
            'files.*.max' => 'Plik nie może być większy niż 100MB.',
            'files.*.mimes' => 'Dozwolone formaty: PDF, JPG, PNG, WEBP.',

            'summary_type.required_if' => 'Wybierz długość streszczenia.',
            'flashcard_count.required_if' => 'Podaj liczbę fiszek do wygenerowania.',
            'quiz_question_count.required_if' => 'Podaj liczbę pytań quizu.',
        ];
    }

    /**
     * ✅ WALIDACJA: Czy wybrano COKOLWIEK do wygenerowania (w tym podcast)
     */
    public function withValidator($validator)
    {
        $validator->after(function ($validator) {
            $summary = $this->boolean('generate_summary');
            $flashcards = $this->boolean('generate_flashcards');
            $quiz = $this->boolean('generate_quiz');
            $podcast = $this->boolean('generate_podcast');

            if (!$summary && !$flashcards && !$quiz && !$podcast) {
                $validator->errors()->add(
                    'generation_options',
                    'Musisz wybrać co najmniej jedną opcję do wygenerowania (streszczenie, fiszki, quiz lub podcast).'
                );
            }
        });
    }

    public function attributes(): array
    {
        return [
            'files' => 'pliki',
            'summary_type' => 'typ streszczenia',
        ];
    }
}