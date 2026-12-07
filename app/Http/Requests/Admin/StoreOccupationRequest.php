<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class StoreOccupationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('occupations.manage') ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'category_id' => ['required', 'integer', 'exists:occupation_categories,id'],
            'slug' => ['nullable', 'string', 'max:160'],
            'name_en' => ['required', 'string', 'max:160'],
            'name_ur' => ['nullable', 'string', 'max:160'],
            'name_ps' => ['nullable', 'string', 'max:160'],
            'description_en' => ['nullable', 'string', 'max:2000'],
            'description_ur' => ['nullable', 'string', 'max:2000'],
            'description_ps' => ['nullable', 'string', 'max:2000'],
            'is_featured' => ['boolean'],
            'is_active' => ['boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:100000'],
            'aliases' => ['nullable', 'array', 'max:50'],
            'aliases.*' => ['required', 'string', 'max:160'],
        ];
    }
}
