<?php

namespace App\Http\Requests;

use App\Services\TempUploadService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreDeckRequest extends FormRequest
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
            'description' => ['nullable', 'string', 'max:1000'],
            'parent_id' => [
                'nullable',
                'integer',
                Rule::exists('decks', 'id')->where('user_id', $this->user()->id),
            ],

            // Cover image (temp filename from /upload/temp endpoint)
            'cover' => ['nullable', 'string', 'max:255'],

            // Tags
            'tag_ids' => ['nullable', 'array'],
            'tag_ids.*' => [
                'integer',
                Rule::exists('tags', 'id')->where('user_id', $this->user()->id),
            ],

            // Cards array
            'cards' => ['nullable', 'array', 'max:1000'],
            'cards.*.front' => ['required', 'string'],
            'cards.*.back' => ['required', 'string'],
            'cards.*.hint' => ['nullable', 'string', 'max:1000'],
            'cards.*.metadata' => ['nullable', 'array'],
            'cards.*.external_id' => ['nullable', 'string', 'max:255'],
            'cards.*.card_type' => ['nullable', 'string', 'max:50'],

            // Card media (temp filenames from /upload/temp endpoint)
            'cards.*.media' => ['nullable', 'array', 'max:10'],
            'cards.*.media.*.media_type' => ['required', 'string', Rule::in(['image', 'audio', 'video'])],
            'cards.*.media.*.filename' => ['required', 'string', 'max:255'],
            'cards.*.media.*.position' => ['nullable', 'integer', 'min:0'],
        ];
    }

    /**
     * Configure the validator instance to check temp files exist.
     */
    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            $tempUploadService = app(TempUploadService::class);

            // Check cover temp file exists
            if ($this->filled('cover') && !$tempUploadService->tempFileExists($this->input('cover'))) {
                $validator->errors()->add('cover', 'The cover file does not exist in temporary storage. Please upload it again.');
            }

            // Check card media temp files exist
            $cards = $this->input('cards', []);
            foreach ($cards as $cardIndex => $card) {
                if (!empty($card['media'])) {
                    foreach ($card['media'] as $mediaIndex => $media) {
                        if (!empty($media['filename']) && !$tempUploadService->tempFileExists($media['filename'])) {
                            $validator->errors()->add(
                                "cards.{$cardIndex}.media.{$mediaIndex}.filename",
                                'The media file does not exist in temporary storage. Please upload it again.'
                            );
                        }
                    }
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
            'name.required' => 'The deck name is required',
            'name.max' => 'The deck name cannot exceed 255 characters',
            'parent_id.exists' => 'The selected parent deck does not exist or does not belong to you',
            'cover.string' => 'Cover must be a valid temp filename',
            'tag_ids.array' => 'Tags must be provided as an array',
            'tag_ids.*.exists' => 'One or more selected tags do not exist or do not belong to you',
            'cards.max' => 'You cannot add more than 1000 cards at once',
            'cards.*.front.required' => 'Each card must have a front side',
            'cards.*.back.required' => 'Each card must have a back side',
            'cards.*.media.max' => 'Each card cannot have more than 10 media files',
            'cards.*.media.*.media_type.in' => 'Media type must be image, audio, or video',
            'cards.*.media.*.filename.required' => 'Media filename is required',
        ];
    }

    /**
     * Get custom attributes for validator errors.
     */
    public function attributes(): array
    {
        return [
            'name' => 'deck name',
            'description' => 'deck description',
            'parent_id' => 'parent deck',
            'cover' => 'cover image',
            'tag_ids' => 'tags',
            'tag_ids.*' => 'tag',
            'cards.*.front' => 'card front',
            'cards.*.back' => 'card back',
            'cards.*.media.*.media_type' => 'media type',
            'cards.*.media.*.filename' => 'media filename',
        ];
    }
}
