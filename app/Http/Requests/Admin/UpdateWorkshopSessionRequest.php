<?php

namespace App\Http\Requests\Admin;

use App\Models\WorkshopGroup;
use App\Models\WorkshopSession;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class UpdateWorkshopSessionRequest extends FormRequest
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
            'session_number' => ['required', 'integer', 'min:0', 'max:100'],
            'title' => ['required', 'string', 'max:255'],
            'starts_at' => ['required', 'date'],
            'ends_at' => ['required', 'date', 'after:starts_at'],
            'join_opens_minutes_before' => ['required', 'integer', 'min:0', 'max:1440'],
            'meeting_url' => ['nullable', 'url', 'max:2048'],
            'recording_url' => ['nullable', 'url', 'max:2048'],
            'recording_available_at' => ['nullable', 'date'],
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

                $session = $this->route('session') ?? $this->route('workshopSession');

                if (! $session instanceof WorkshopSession) {
                    return;
                }

                $group = WorkshopGroup::query()->find($this->integer('workshop_group_id'));

                if ($group !== null && $group->workshop_id !== $session->workshop_id) {
                    $validator->errors()->add('workshop_group_id', 'The selected group does not belong to this workshop.');
                }
            },
        ];
    }
}
