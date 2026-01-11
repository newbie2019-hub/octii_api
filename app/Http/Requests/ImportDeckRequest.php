<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ImportDeckRequest extends FormRequest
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
            'file' => [
                'required',
                'file',
                'max:204800', // 200MB in kilobytes
                function ($attribute, $value, $fail) {
                    $extension = strtolower($value->getClientOriginalExtension());

                    // Accept both .apkg and .zip extensions
                    if ($extension !== 'apkg' && $extension !== 'zip') {
                        $fail('The file must be an .apkg file.');
                    }

                    // Verify it's actually a ZIP file by checking magic bytes
                    $handle = fopen($value->getRealPath(), 'rb');
                    if ($handle) {
                        $bytes = fread($handle, 4);
                        fclose($handle);

                        // ZIP files start with 'PK' (0x50 0x4B)
                        $magicBytes = bin2hex(substr($bytes, 0, 2));
                        if ($magicBytes !== '504b') {
                            $fail('The file must be a valid ZIP archive (.apkg file).');
                        }
                    }
                },
            ],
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
            'file.required' => 'Please upload a file.',
            'file.max' => 'The file size must not exceed 200MB.',
        ];
    }
}
