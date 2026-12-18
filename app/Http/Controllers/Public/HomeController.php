<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Http\Requests\Public\ContactRequest;
use App\Models\Faq;
use App\Models\PaymentSetting;
use App\Models\SocialLink;
use App\Models\Testimonial;
use App\Models\Workshop;
use App\Models\WorkshopGroup;
use App\Models\WorkshopSession;
use App\Models\WorkshopVariant;
use App\Notifications\ContactInquiryNotification;
use App\Services\PaymentGatewayService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Notification;
use Inertia\Inertia;
use Inertia\Response;

class HomeController extends Controller
{
    public function index(PaymentGatewayService $paymentGateway): Response
    {
        $workshops = Workshop::query()
            ->active()
            ->with([
                'variants' => fn ($query) => $query->active()->orderBy('sort_order')->orderBy('id'),
                'groups' => fn ($query) => $query->withCount('enrollments'),
                'sessions' => fn ($query) => $query->where('starts_at', '>=', now())->orderBy('session_number')->orderBy('starts_at'),
            ])
            ->orderByDesc('is_featured')
            ->orderBy('id')
            ->get()
            ->map(function (Workshop $workshop): array {
                $hasGroups = $workshop->groups->isNotEmpty();
                $remainingSlots = $hasGroups
                    ? $workshop->groups->sum(fn (WorkshopGroup $group): int => $group->remainingSlots())
                    : null;

                /** @var WorkshopSession|null $nextSession */
                $nextSession = $workshop->sessions->first();

                $variants = $workshop->variants->map(fn (WorkshopVariant $variant): array => [
                    'id' => $variant->id,
                    'name' => $variant->name,
                    'description' => $variant->description,
                    'price' => (float) $variant->price,
                    'discounted_price' => $variant->discounted_price !== null ? (float) $variant->discounted_price : null,
                    'access_days' => $variant->access_days,
                ])->values()->all();

                $minVariantPrice = $workshop->variants->isNotEmpty()
                    ? (float) $workshop->variants->map(fn (WorkshopVariant $variant): float => $variant->effectivePrice())->min()
                    : (float) $workshop->price;

                $sessionLines = $workshop->sessions
                    ->take(3)
                    ->map(function (WorkshopSession $session): string {
                        $start = $session->starts_at->timezone('Asia/Manila');

                        return "Session {$session->session_number}: {$start->format('F j, Y (D)')}";
                    })
                    ->values()
                    ->all();

                $sessionTimeLabel = $nextSession !== null
                    ? $nextSession->starts_at->timezone('Asia/Manila')->format('g:i A')
                        .' – '
                        .$nextSession->ends_at->timezone('Asia/Manila')->format('g:i A')
                        .' (PHT) | Live via Zoom'
                    : null;

                return [
                    'id' => $workshop->id,
                    'title' => $workshop->title,
                    'slug' => $workshop->slug,
                    'subtitle' => $workshop->subtitle,
                    'category' => $workshop->category,
                    'description' => $workshop->description,
                    'price' => $minVariantPrice,
                    'currency' => $workshop->currency,
                    'recording_access_days' => $workshop->recording_access_days,
                    'is_featured' => $workshop->is_featured,
                    'remaining_slots' => $remainingSlots,
                    'next_session_label' => $workshop->isRecordedSeminar()
                        ? 'Self-Paced Learning · Choose Your Video Access Period'
                        : 'Live Zoom Sessions · Access to Session Recordings',
                    'session_lines' => $sessionLines,
                    'session_time_label' => $sessionTimeLabel,
                    'variants' => $variants,
                    'groups' => $workshop->groups->map(fn (WorkshopGroup $group): array => [
                        'id' => $group->id,
                        'name' => $group->name,
                        'remaining_slots' => $group->remainingSlots(),
                    ])->values()->all(),
                ];
            })
            ->values();

        $faqs = Faq::query()
            ->published()
            ->get(['id', 'question', 'answer', 'category']);

        $testimonials = Testimonial::query()
            ->published()
            ->get(['id', 'author_name', 'relationship', 'quote']);

        $socialLinks = SocialLink::query()
            ->active()
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get(['id', 'platform', 'label', 'url']);

        return Inertia::render('Welcome', [
            'workshops' => $workshops,
            'faqs' => $faqs,
            'testimonials' => $testimonials,
            'socialLinks' => $socialLinks,
            'paymentMethods' => $paymentGateway->paymentMethodOptions(),
            'paymongoEnabled' => $paymentGateway->shouldUseGateway(),
            'paymentMode' => PaymentSetting::current()->mode,
        ]);
    }

    public function contact(ContactRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        Notification::route('mail', 'teacherjacq@ourlearningcornerslp.com')
            ->notify(new ContactInquiryNotification(
                senderName: $validated['name'],
                senderEmail: $validated['email'],
                subjectLine: $validated['subject'],
                messageBody: $validated['message'],
            ));

        return back()->with('status', 'Thank you for reaching out! Teacher Jacq will reply to your email soon.');
    }
}
