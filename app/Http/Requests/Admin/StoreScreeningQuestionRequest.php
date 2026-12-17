<?php

namespace App\Http\Requests\Admin;

use App\Enums\ScreeningFieldType;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreScreeningQuestionRequest extends FormRequest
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
        $requiresOptions = in_array(
            $this->input('field_type'),
            [ScreeningFieldType::Select->value, ScreeningFieldType::Radio->value, ScreeningFieldType::Checkbox->value],
            true,
        );

        return [
            'workshop_id' => ['required', 'integer', 'exists:workshops,id'],
            'question_text' => ['required', 'string', 'max:1000'],
            'field_type' => ['required', 'string', Rule::enum(ScreeningFieldType::class)],
            'options' => [Rule::requiredIf($requiresOptions), 'nullable', 'array', Rule::when($requiresOptions, ['min:2'])],
            'options.*' => ['required', 'string', 'max:255'],
            'is_required' => ['boolean'],
            'sort_order' => ['required', 'integer', 'min:0', 'max:1000'],
        ];
    }
}
