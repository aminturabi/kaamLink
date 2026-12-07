<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class StoreOccupationCategoryRequest extends FormRequest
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
            'slug' => ['nullable', 'string', 'max:160'],
            'name_en' => ['required', 'string', 'max:160'],
            'name_ur' => ['nullable', 'string', 'max:160'],
            'name_ps' => ['nullable', 'string', 'max:160'],
            'description_en' => ['nullable', 'string', 'max:2000'],
            'description_ur' => ['nullable', 'string', 'max:2000'],
            'description_ps' => ['nullable', 'string', 'max:2000'],
            'icon' => ['nullable', 'string', 'max:64'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:100000'],
            'is_active' => ['boolean'],
        ];
    }
}
