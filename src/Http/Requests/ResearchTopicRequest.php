<?php

namespace PolzaAi\SerpResearch\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class ResearchTopicRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'prompt' => ['required', 'string', 'max:2000'],
            'keywords' => ['nullable', 'string', 'max:2000'],
            'offer' => ['nullable', 'string', 'max:2000'],
            'engine' => ['nullable', 'string', 'in:yandex,google'],
            'sub_queries_count' => ['nullable', 'integer', 'min:1', 'max:10'],
            'results_per_sub_query' => ['nullable', 'integer', 'min:1', 'max:10'],
        ];
    }

    /**
     * Get custom messages for validator errors.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'prompt.required' => 'Тема (промпт) обязательна для заполнения.',
            'prompt.max' => 'Тема не должна превышать 2000 символов.',
            'offer.max' => 'Предложение не должно превышать 2000 символов.',
            'engine.in' => 'Поисковая система должна быть yandex или google.',
        ];
    }
}
