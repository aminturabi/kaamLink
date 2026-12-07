<?php

namespace App\Http\Requests\Admin;

use App\Enums\LocationType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreLocationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('locations.manage') ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'parent_id' => ['nullable', 'integer', 'exists:locations,id'],
            'type' => ['required', 'string', Rule::in(LocationType::values())],
            'slug' => ['nullable', 'string', 'max:160'],
            'name_en' => ['required', 'string', 'max:160'],
            'name_ur' => ['nullable', 'string', 'max:160'],
            'name_ps' => ['nullable', 'string', 'max:160'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:100000'],
            'is_active' => ['boolean'],
        ];
    }
}
