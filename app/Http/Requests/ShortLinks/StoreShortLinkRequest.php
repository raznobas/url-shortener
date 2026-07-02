<?php

declare(strict_types=1);

namespace App\Http\Requests\ShortLinks;

use App\Rules\ShortLinks\ValidOriginalUrl;
use Illuminate\Foundation\Http\FormRequest;

class StoreShortLinkRequest extends FormRequest
{
    /**
     * Normalize input before validation.
     */
    protected function prepareForValidation(): void
    {
        if ($this->has('original_url')) {
            $this->merge([
                'original_url' => trim((string) $this->input('original_url')),
            ]);
        }
    }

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
     * @return array<string, list<string|ValidOriginalUrl>>
     */
    public function rules(): array
    {
        return [
            'original_url' => [
                'required',
                'string',
                'max:2048',
                'url',
                'starts_with:http://,https://',
                new ValidOriginalUrl(config('app.url')),
            ],
        ];
    }

    /**
     * Get the normalized original URL.
     */
    public function originalUrl(): string
    {
        return trim((string) $this->validated('original_url'));
    }
}
