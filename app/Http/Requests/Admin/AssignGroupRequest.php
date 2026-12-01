<?php

namespace App\Http\Requests\Admin;

use App\Models\Enrollment;
use App\Models\WorkshopGroup;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class AssignGroupRequest extends FormRequest
{
    public function authorize(): bool
    {
        $enrollment = $this->route('enrollment');

        if ($enrollment instanceof Enrollment) {
            return $this->user()?->can('assignGroup', $enrollment) ?? false;
        }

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
            'workshop_group_id' => ['required', 'integer', 'exists:workshop_groups,id'],
            'admin_notes' => ['nullable', 'string', 'max:5000'],
            'recording_access_days' => ['nullable', 'integer', 'min:1', 'max:3650'],
        ];
    }

    /**
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->has('workshop_group_id')) {
                    return;
                }

                $enrollment = $this->route('enrollment');

                if (! $enrollment instanceof Enrollment) {
                    return;
                }

                if ($enrollment->isRegisteredPendingForm()) {
                    $validator->errors()->add('workshop_group_id', 'Cannot assign a group before the screening form is submitted.');

                    return;
                }

                $group = WorkshopGroup::query()->find($this->integer('workshop_group_id'));

                if ($group !== null && $group->workshop_id !== $enrollment->workshop_id) {
                    $validator->errors()->add('workshop_group_id', 'The selected group does not belong to this workshop.');

                    return;
                }

                if ($group !== null && $enrollment->workshop_group_id !== $group->id && $group->remainingSlots() <= 0) {
                    $validator->errors()->add('workshop_group_id', 'Selected group has reached its maximum capacity.');
                }
            },
        ];
    }
}
