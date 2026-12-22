<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateNearbyPlaceRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $maxKb = config('image.upload_max_mb', 15) * 1024;
        $imageRules = $this->hasFile('image')
            ? ['nullable', 'file', 'image', 'mimes:jpeg,jpg,png,webp', 'max:' . $maxKb]
            : ['nullable', 'string', 'max:500'];

        return [
            'name' => ['required', 'string', 'max:255'],
            'category' => ['required', 'string', 'max:100'],
            'distance' => ['nullable', 'string', 'max:50'],
            'description' => ['nullable', 'string'],
            'image' => $imageRules,
            'map_link' => ['nullable', 'url', 'max:500'],
            'sort_order' => ['required', 'integer', 'min:0'],
            'is_active' => ['boolean'],
        ];
    }
    
    protected function prepareForValidation()
    {
        $this->merge([
            'is_active' => $this->has('is_active'),
        ]);
    }
}
