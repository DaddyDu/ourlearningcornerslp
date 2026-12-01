<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreScreeningQuestionRequest;
use App\Http\Requests\Admin\UpdateScreeningQuestionRequest;
use App\Models\ScreeningQuestion;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;

class ScreeningQuestionController extends Controller
{
    public function store(StoreScreeningQuestionRequest $request): RedirectResponse
    {
        $question = ScreeningQuestion::query()->create($request->validated());

        ActivityLogger::log('forms', 'created', "Added screening question: {$question->question_text}", $question);

        return back()->with('status', 'Screening question added.');
    }

    public function update(UpdateScreeningQuestionRequest $request, ScreeningQuestion $question): RedirectResponse
    {
        $question->update($request->validated());

        ActivityLogger::log('forms', 'updated', "Updated screening question: {$question->question_text}", $question);

        return back()->with('status', 'Screening question updated.');
    }

    public function destroy(ScreeningQuestion $question): RedirectResponse
    {
        $text = $question->question_text;
        ActivityLogger::log('forms', 'deleted', "Deleted screening question: {$text}", $question);
        $question->delete();

        return back()->with('status', 'Screening question deleted.');
    }
}
