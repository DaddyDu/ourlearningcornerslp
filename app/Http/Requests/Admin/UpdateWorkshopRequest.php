<?php

namespace App\Http\Requests\Admin;

use App\Models\Workshop;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateWorkshopRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $workshop = $this->route('workshop');
        $workshopId = $workshop instanceof Workshop ? $workshop->id : $workshop;

        return [
            'title' => ['required', 'string', 'max:255'],
            'slug' => ['required', 'string', 'max:255', 'alpha_dash', Rule::unique('workshops', 'slug')->ignore($workshopId)],
            'subtitle' => ['required', 'string', 'max:255'],
            'category' => ['required', 'string', 'max:100'],
            'description' => ['required', 'string', 'max:10000'],
            'price' => ['required', 'numeric', 'min:0', 'max:999999.99'],
            'currency' => ['required', 'string', 'size:3'],
            'recording_access_days' => ['required', 'integer', 'min:1', 'max:3650'],
            'is_featured' => ['boolean'],
            'is_active' => ['boolean'],
        ];
    }
}
