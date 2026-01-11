<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateFsrsSettingsRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return auth()->check();
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'fsrs_parameters' => ['nullable', 'array', 'size:22'],
            'fsrs_parameters.*' => ['numeric', 'min:0', 'max:100'],
            'request_retention' => ['nullable', 'numeric', 'min:0.7', 'max:0.99'],
            'maximum_interval' => ['nullable', 'integer', 'min:1', 'max:36500'],
            'easy_bonus' => ['nullable', 'numeric', 'min:1.0', 'max:2.0'],
            'hard_factor' => ['nullable', 'numeric', 'min:1.0', 'max:2.0'],
            'new_cards_per_day' => ['nullable', 'integer', 'min:0', 'max:9999'],
            'reviews_per_day' => ['nullable', 'integer', 'min:0', 'max:9999'],
            'learning_steps' => ['nullable', 'array'],
            'learning_steps.*' => ['integer', 'min:1'],
            'graduating_interval' => ['nullable', 'integer', 'min:1'],
            'easy_interval' => ['nullable', 'integer', 'min:1'],
        ];
    }

    /**
     * Get custom error messages
     */
    public function messages(): array
    {
        return [
            'fsrs_parameters.size' => 'FSRS parameters must contain exactly 22 weights',
            'request_retention.min' => 'Request retention must be at least 0.7',
            'request_retention.max' => 'Request retention must not exceed 0.99',
        ];
    }
}
