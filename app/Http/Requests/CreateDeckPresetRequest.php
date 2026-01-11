<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CreateDeckPresetRequest extends FormRequest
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
            'name' => ['required', 'string', 'max:255'],
            'fsrs_parameters' => ['nullable', 'array', 'size:22'],
            'fsrs_parameters.*' => ['numeric', 'min:0', 'max:100'],
            'request_retention' => ['nullable', 'numeric', 'min:0.7', 'max:0.99'],
            'learning_steps' => ['nullable', 'array'],
            'learning_steps.*' => ['integer', 'min:1'],
            'graduating_interval' => ['nullable', 'integer', 'min:1'],
            'easy_interval' => ['nullable', 'integer', 'min:1'],
            'new_cards_per_day' => ['nullable', 'integer', 'min:0', 'max:9999'],
            'reviews_per_day' => ['nullable', 'integer', 'min:0', 'max:9999'],
        ];
    }

    /**
     * Get custom error messages
     */
    public function messages(): array
    {
        return [
            'name.required' => 'Preset name is required',
            'fsrs_parameters.size' => 'FSRS parameters must contain exactly 22 weights',
        ];
    }
}
