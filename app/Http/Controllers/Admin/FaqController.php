<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Faq;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class FaqController extends Controller
{
    /**
     * @return list<string>
     */
    private static function categories(): array
    {
        return [
            'About Our Learning Corner',
            'Seminars, Workshops & Learning Materials',
            'Registration & Payment',
            'Accessing Your Learning Materials',
            'Live Online Workshop Information',
            'Technical Support',
        ];
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'question' => ['required', 'string', 'max:255'],
            'answer' => ['required', 'string', 'max:5000'],
            'category' => ['required', 'string', 'max:100', Rule::in(self::categories())],
            'is_published' => ['boolean'],
            'sort_order' => ['integer', 'min:0', 'max:1000'],
        ]);

        $faq = Faq::query()->create([
            'question' => $validated['question'],
            'answer' => $validated['answer'],
            'category' => $validated['category'],
            'is_published' => (bool) ($validated['is_published'] ?? true),
            'sort_order' => (int) ($validated['sort_order'] ?? 0),
        ]);

        ActivityLogger::log('faqs', 'created', "Added FAQ: {$faq->question}", $faq);

        return back()->with('status', 'FAQ added.');
    }

    public function update(Request $request, Faq $faq): RedirectResponse
    {
        $validated = $request->validate([
            'question' => ['required', 'string', 'max:255'],
            'answer' => ['required', 'string', 'max:5000'],
            'category' => ['required', 'string', 'max:100', Rule::in(self::categories())],
            'is_published' => ['boolean'],
            'sort_order' => ['integer', 'min:0', 'max:1000'],
        ]);

        $faq->update([
            'question' => $validated['question'],
            'answer' => $validated['answer'],
            'category' => $validated['category'],
            'is_published' => (bool) ($validated['is_published'] ?? $faq->is_published),
            'sort_order' => (int) ($validated['sort_order'] ?? $faq->sort_order),
        ]);

        ActivityLogger::log('faqs', 'updated', "Updated FAQ: {$faq->question}", $faq);

        return back()->with('status', 'FAQ updated.');
    }

    public function destroy(Faq $faq): RedirectResponse
    {
        ActivityLogger::log('faqs', 'deleted', "Deleted FAQ: {$faq->question}", $faq);

        $faq->delete();

        return back()->with('status', 'FAQ removed.');
    }
}
