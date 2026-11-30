<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use function is_array;

class ImageRequest extends FormRequest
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
            'prompt' => [
                'required',
                'string',
                'max:5000'
            ],
            'size' => [
                'required',
                'string',
                Rule::in(['1024x1024', '1536x1024', '1024x1536'])
            ],
            'quality' => [
                'required',
                'string',
                Rule::in(['low', 'medium', 'high'])
            ],
            'referenceImages' => [
                'nullable',
                'array',
                'max:14'
            ],
            'referenceImages.*' => [
                'required',
                'url',
                'max:2048'
            ],
        ];
    }

    /**
     * Get the validated data from the request with the authenticated user ID appended.
     *
     * @param  array<int, string>|string|null  $key
     * @param  mixed  $default
     * @return mixed
     */
    public function validated($key = null, $default = null): mixed
    {
        $validated = parent::validated($key, $default);

        if (is_array($validated) && $key === null) {
            return [
                ...$validated,
                'user_id' => $this->user()->id,
            ];
        }

        return $validated;
    }
}
