<?php

namespace App\Http\Requests\Admin;

use App\Enums\LearningMaterialType;
use App\Models\LearningMaterial;
use App\Models\WorkshopGroup;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpdateLearningMaterialRequest extends FormRequest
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
        return [
            'workshop_group_id' => ['nullable', 'integer', 'exists:workshop_groups,id'],
            'type' => ['required', 'string', Rule::enum(LearningMaterialType::class)],
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:5000'],
            'file' => ['nullable', 'file', 'max:1572864'],
            'external_url' => ['nullable', 'url', 'max:2048'],
            'is_published' => ['boolean'],
            'has_pending_file' => ['nullable', 'boolean'],
        ];
    }

    /**
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->has('workshop_group_id') || ! $this->filled('workshop_group_id')) {
                    return;
                }

                $material = $this->route('material') ?? $this->route('learningMaterial');

                if (! $material instanceof LearningMaterial) {
                    return;
                }

                $group = WorkshopGroup::query()->find($this->integer('workshop_group_id'));

                if ($group !== null && $group->workshop_id !== $material->workshop_id) {
                    $validator->errors()->add('workshop_group_id', 'The selected group does not belong to this workshop.');
                }
            },
        ];
    }
}
