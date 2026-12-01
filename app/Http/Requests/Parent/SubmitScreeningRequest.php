<?php

namespace App\Http\Requests\Parent;

use App\Enums\ScreeningFieldType;
use App\Models\Enrollment;
use App\Models\ScreeningQuestion;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class SubmitScreeningRequest extends FormRequest
{
    public function authorize(): bool
    {
        $enrollment = $this->route('enrollment');

        if (! $enrollment instanceof Enrollment) {
            return false;
        }

        return $this->user()?->can('submitScreening', $enrollment) ?? false;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'answers' => ['required', 'array', 'min:1'],
            'answers.*.question_id' => ['required', 'integer', 'distinct'],
            'answers.*.value' => ['nullable', 'string', 'max:5000'],
        ];
    }

    /**
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $enrollment = $this->route('enrollment');

                if (! $enrollment instanceof Enrollment) {
                    return;
                }

                $questions = $enrollment->workshop
                    ->screeningQuestions()
                    ->ordered()
                    ->get()
                    ->keyBy('id');

                /** @var array<int, array{question_id: int|string, value: string|null}> $submitted */
                $submitted = $this->input('answers', []);
                $answersByQuestionId = collect($submitted)->keyBy(fn (array $item): int => (int) $item['question_id']);

                foreach ($answersByQuestionId as $questionId => $answer) {
                    if (! $questions->has($questionId)) {
                        $validator->errors()->add('answers', "Question #{$questionId} does not belong to this workshop.");
                    }
                }

                /** @var ScreeningQuestion $question */
                foreach ($questions as $question) {
                    $answer = $answersByQuestionId->get($question->id);
                    $value = is_array($answer) ? trim((string) ($answer['value'] ?? '')) : '';

                    if ($question->is_required && $value === '') {
                        $validator->errors()->add(
                            "answers.{$question->id}",
                            "The question \"{$question->question_text}\" is required."
                        );

                        continue;
                    }

                    if ($value !== '' && in_array($question->field_type, [ScreeningFieldType::Select, ScreeningFieldType::Radio], true)) {
                        $options = $question->options ?? [];

                        if (! in_array($value, $options, true)) {
                            $validator->errors()->add(
                                "answers.{$question->id}",
                                "The selected option for \"{$question->question_text}\" is invalid."
                            );
                        }
                    }
                }
            },
        ];
    }
}
