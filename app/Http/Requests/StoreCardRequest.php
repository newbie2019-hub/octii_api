<?php

namespace App\Http\Requests;

use App\Services\TempUploadService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreCardRequest extends FormRequest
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
            'front' => ['required', 'string', 'max:10000'],
            'back' => ['required', 'string', 'max:10000'],
            'hint' => ['nullable', 'string', 'max:1000'],
            'metadata' => ['nullable', 'array'],
            'external_id' => ['nullable', 'string', 'max:255'],
            'card_type' => ['nullable', 'string', 'max:50'],

            // Card media (temp filenames from /upload/temp endpoint)
            'media' => ['nullable', 'array', 'max:10'],
            'media.*.media_type' => ['required', 'string', Rule::in(['image', 'audio', 'video'])],
            'media.*.filename' => ['required', 'string', 'max:255'],
            'media.*.position' => ['nullable', 'integer', 'min:0'],

            // Tags
            'tag_ids' => ['nullable', 'array'],
            'tag_ids.*' => ['integer', 'exists:tags,id'],
        ];
    }

    /**
     * Configure the validator instance to check temp files exist.
     */
    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            $tempUploadService = app(TempUploadService::class);

            // Check media temp files exist
            $media = $this->input('media', []);
            foreach ($media as $index => $item) {
                if (!empty($item['filename']) && !$tempUploadService->tempFileExists($item['filename'])) {
                    $validator->errors()->add(
                        "media.{$index}.filename",
                        'The media file does not exist in temporary storage. Please upload it again.'
                    );
                }
            }
        });
    }

    /**
     * Get custom messages for validator errors.
     */
    public function messages(): array
    {
        return [
            'front.required' => 'The card front content is required',
            'back.required' => 'The card back content is required',
            'media.max' => 'You can upload a maximum of 10 media files per card',
            'media.*.media_type.in' => 'Media type must be image, audio, or video',
            'media.*.filename.required' => 'Media filename is required',
        ];
    }
}
