<?php

namespace App\Http\Requests\Worker;

use App\Enums\WorkerAvailabilityStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreWorkerProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasRole('worker') ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'display_name' => ['required', 'string', 'max:160'],
            'headline' => ['nullable', 'string', 'max:200'],
            'bio_en' => ['nullable', 'string', 'max:5000'],
            'bio_ur' => ['nullable', 'string', 'max:5000'],
            'bio_ps' => ['nullable', 'string', 'max:5000'],
            'experience_years' => ['nullable', 'integer', 'min:0', 'max:80'],
            'availability_status' => ['nullable', 'string', Rule::in(WorkerAvailabilityStatus::values())],
            'occupation_ids' => ['nullable', 'array', 'max:30'],
            'occupation_ids.*' => ['integer', Rule::exists('occupations', 'id')->whereNull('deleted_at')],
            'primary_occupation_id' => ['nullable', 'integer'],
            'occupation_years' => ['nullable', 'array'],
            'occupation_years.*' => ['nullable', 'integer', 'min:0', 'max:80'],
            'location_ids' => ['nullable', 'array', 'max:50'],
            'location_ids.*' => ['integer', Rule::exists('locations', 'id')->whereNull('deleted_at')],
            'primary_location_id' => ['nullable', 'integer'],
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator): void {
            $primaryOccupation = $this->input('primary_occupation_id');
            if ($primaryOccupation !== null && ! in_array((int) $primaryOccupation, array_map('intval', (array) $this->input('occupation_ids', [])), true)) {
                $validator->errors()->add('primary_occupation_id', __('The primary occupation must be one of the selected occupations.'));
            }

            $primaryLocation = $this->input('primary_location_id');
            if ($primaryLocation !== null && ! in_array((int) $primaryLocation, array_map('intval', (array) $this->input('location_ids', [])), true)) {
                $validator->errors()->add('primary_location_id', __('The primary location must be one of the selected locations.'));
            }
        });
    }
}
