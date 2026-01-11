<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateCardRequest extends FormRequest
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
            'front' => ['sometimes', 'required', 'string', 'max:10000'],
            'back' => ['sometimes', 'required', 'string', 'max:10000'],
            'hint' => ['nullable', 'string', 'max:1000'],
            'metadata' => ['nullable', 'array'],
            'external_id' => ['nullable', 'string', 'max:255'],
            'card_type' => ['nullable', 'string', 'max:50'],
            'is_suspended' => ['nullable', 'boolean'],

            // Card media
            'media' => ['nullable', 'array', 'max:10'],
            'media.*.media_type' => ['required', 'string', Rule::in(['image', 'audio', 'video'])],
            'media.*.file' => ['required_without:media.*.base64', 'file', 'max:10240'], // 10MB max
            'media.*.position' => ['nullable', 'integer', 'min:0'],

            // Alternative: base64 encoded media
            'media.*.base64' => ['required_without:media.*.file', 'string'],
            'media.*.file_name' => ['required_with:media.*.base64', 'string', 'max:255'],
            'media.*.mime_type' => ['required_with:media.*.base64', 'string', 'max:100'],

            // Tags
            'tag_ids' => ['nullable', 'array'],
            'tag_ids.*' => ['integer', 'exists:tags,id'],

            // Option to replace all media
            'replace_media' => ['nullable', 'boolean'],
        ];
    }

    /**
     * Get custom messages for validator errors.
     */
    public function messages(): array
    {
        return [
            'media.*.file.max' => 'Media file size must not exceed 10MB',
            'media.max' => 'You can upload a maximum of 10 media files per card',
        ];
    }
}
