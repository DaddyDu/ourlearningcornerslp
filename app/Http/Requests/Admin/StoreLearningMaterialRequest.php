<?php

namespace App\Http\Requests\Admin;

use App\Enums\LearningMaterialType;
use App\Models\WorkshopGroup;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreLearningMaterialRequest extends FormRequest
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
            'workshop_id' => ['required', 'integer', 'exists:workshops,id'],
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
                if ($validator->errors()->hasAny(['workshop_id', 'workshop_group_id'])) {
                    return;
                }

                if ($this->filled('workshop_group_id')) {
                    $group = WorkshopGroup::query()->find($this->integer('workshop_group_id'));

                    if ($group !== null && $group->workshop_id !== $this->integer('workshop_id')) {
                        $validator->errors()->add('workshop_group_id', 'The selected group does not belong to this workshop.');
                    }
                }

                if (
                    $this->input('type') === LearningMaterialType::Handout->value
                    && ! $this->hasFile('file')
                    && ! $this->filled('external_url')
                    && ! $this->boolean('has_pending_file')
                ) {
                    $validator->errors()->add('file', 'A handout requires an uploaded file or external URL.');
                }

                if (in_array($this->input('type'), [LearningMaterialType::ResourceLink->value, LearningMaterialType::Recording->value], true)
                    && ! $this->filled('external_url')
                    && ! $this->hasFile('file')
                    && ! $this->boolean('has_pending_file')
                ) {
                    $validator->errors()->add('external_url', 'An external URL or file is required for this material type.');
                }
            },
        ];
    }
}
