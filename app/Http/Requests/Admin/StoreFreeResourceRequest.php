<?php

namespace App\Http\Requests\Admin;

use App\Models\FreeResource;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreFreeResourceRequest extends FormRequest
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
        $type = $this->input('type');

        return [
            'type' => ['required', 'string', Rule::in([
                FreeResource::TYPE_SEMINAR,
                FreeResource::TYPE_PRINTABLE,
                FreeResource::TYPE_PROFESSIONAL,
            ])],
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
            'file' => [
                Rule::requiredIf(
                    in_array($type, [FreeResource::TYPE_SEMINAR, FreeResource::TYPE_PRINTABLE], true)
                    && ! $this->boolean('has_pending_file')
                ),
                'nullable',
                'file',
                'max:1572864',
            ],
            'external_url' => [
                Rule::requiredIf($type === FreeResource::TYPE_PROFESSIONAL),
                'nullable',
                'url',
                'max:2048',
            ],
            'button_label' => ['nullable', 'string', 'max:100'],
            'is_published' => ['boolean'],
            'sort_order' => ['integer', 'min:0', 'max:1000'],
            'has_pending_file' => ['nullable', 'boolean'],
        ];
    }
}
