<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SubmitReviewRequest extends FormRequest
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
            'rating' => ['required', 'integer', 'min:1', 'max:4'],
            'duration_ms' => ['required', 'integer', 'min:0', 'max:3600000'], // Max 1 hour
        ];
    }

    /**
     * Get custom error messages
     */
    public function messages(): array
    {
        return [
            'rating.required' => 'RATING_REQUIRED',
            'rating.integer' => 'INVALID_RATING',
            'rating.min' => 'INVALID_RATING',
            'rating.max' => 'INVALID_RATING',
            'duration_ms.required' => 'DURATION_REQUIRED',
            'duration_ms.integer' => 'INVALID_DURATION',
            'duration_ms.min' => 'INVALID_DURATION',
            'duration_ms.max' => 'DURATION_TOO_LONG',
        ];
    }
}
