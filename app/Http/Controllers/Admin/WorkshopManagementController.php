<?php

namespace App\Http\Controllers\Admin;

use App\Enums\OnboardingStage;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreWorkshopGroupRequest;
use App\Http\Requests\Admin\StoreWorkshopRequest;
use App\Http\Requests\Admin\StoreWorkshopSessionRequest;
use App\Http\Requests\Admin\StoreWorkshopVariantRequest;
use App\Http\Requests\Admin\UpdateWorkshopGroupRequest;
use App\Http\Requests\Admin\UpdateWorkshopRequest;
use App\Http\Requests\Admin\UpdateWorkshopSessionRequest;
use App\Http\Requests\Admin\UpdateWorkshopVariantRequest;
use App\Models\Enrollment;
use App\Models\Workshop;
use App\Models\WorkshopGroup;
use App\Models\WorkshopSession;
use App\Models\WorkshopVariant;
use App\Notifications\RecordingPublishedNotification;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class WorkshopManagementController extends Controller
{
    public function storeWorkshop(StoreWorkshopRequest $request): RedirectResponse
    {
        $workshop = Workshop::query()->create($request->validated());

        ActivityLogger::log('workshops', 'created', "Created workshop {$workshop->title}", $workshop);

        return back()->with('status', 'Workshop created.');
    }

    public function updateWorkshop(UpdateWorkshopRequest $request, Workshop $workshop): RedirectResponse
    {
        $workshop->update($request->validated());

        ActivityLogger::log('workshops', 'updated', "Updated workshop {$workshop->title}", $workshop);

        return back()->with('status', 'Workshop updated.');
    }

    public function storeGroup(StoreWorkshopGroupRequest $request): RedirectResponse
    {
        $group = WorkshopGroup::query()->create($request->validated());

        ActivityLogger::log('workshops', 'created', "Created cohort group {$group->name}", $group);

        return back()->with('status', 'Cohort group created.');
    }

    public function updateGroup(UpdateWorkshopGroupRequest $request, WorkshopGroup $group): RedirectResponse
    {
        $group->update($request->validated());

        ActivityLogger::log('workshops', 'updated', "Updated cohort group {$group->name}", $group);

        return back()->with('status', 'Cohort group updated.');
    }

    public function storeSession(StoreWorkshopSessionRequest $request): RedirectResponse
    {
        $session = WorkshopSession::query()->create($request->validated());

        if ($session->recordingIsPublished()) {
            $this->notifyRecordingPublished($session);
        }

        ActivityLogger::log('workshops', 'created', "Scheduled session {$session->title}", $session);

        return back()->with('status', 'Session scheduled.');
    }

    public function updateSession(UpdateWorkshopSessionRequest $request, WorkshopSession $session): RedirectResponse
    {
        $wasPublished = $session->recordingIsPublished();
        $session->update($request->validated());

        if (! $wasPublished && $session->fresh()?->recordingIsPublished()) {
            $this->notifyRecordingPublished($session);
        }

        ActivityLogger::log('workshops', 'updated', "Updated session {$session->title}", $session);

        return back()->with('status', 'Session updated.');
    }

    public function destroySession(WorkshopSession $session): RedirectResponse
    {
        $title = $session->title;
        ActivityLogger::log('workshops', 'deleted', "Removed session {$title}", $session);
        $session->delete();

        return back()->with('status', 'Session removed.');
    }

    public function storeVariant(StoreWorkshopVariantRequest $request): RedirectResponse
    {
        $variant = WorkshopVariant::query()->create($request->validated());
        $this->syncWorkshopBasePrice($variant->workshop);

        ActivityLogger::log('workshops', 'created', "Added pricing variant {$variant->name}", $variant);

        return back()->with('status', 'Pricing variant added.');
    }

    public function updateVariant(UpdateWorkshopVariantRequest $request, WorkshopVariant $variant): RedirectResponse
    {
        $variant->update($request->validated());
        $this->syncWorkshopBasePrice($variant->workshop);

        ActivityLogger::log('workshops', 'updated', "Updated pricing variant {$variant->name}", $variant);

        return back()->with('status', 'Pricing variant updated.');
    }

    public function destroyVariant(WorkshopVariant $variant): RedirectResponse
    {
        $name = $variant->name;
        $workshop = $variant->workshop;
        ActivityLogger::log('workshops', 'deleted', "Removed pricing variant {$name}", $variant);
        $variant->delete();

        if ($workshop !== null) {
            $this->syncWorkshopBasePrice($workshop);
        }

        return back()->with('status', 'Pricing variant removed.');
    }

    public function copyVariants(Request $request, Workshop $workshop): RedirectResponse
    {
        $validated = $request->validate([
            'source_workshop_id' => [
                'required',
                'integer',
                Rule::exists('workshops', 'id'),
                Rule::notIn([$workshop->id]),
            ],
            'replace_existing' => ['boolean'],
        ]);

        /** @var Workshop $sourceWorkshop */
        $sourceWorkshop = Workshop::query()
            ->with(['variants' => fn ($query) => $query->orderBy('sort_order')->orderBy('id')])
            ->findOrFail($validated['source_workshop_id']);

        if ($sourceWorkshop->variants->isEmpty()) {
            return back()->withErrors([
                'source_workshop_id' => 'The selected workshop has no pricing variants to copy.',
            ]);
        }

        $replaceExisting = (bool) ($validated['replace_existing'] ?? false);

        DB::transaction(function () use ($workshop, $sourceWorkshop, $replaceExisting): void {
            if ($replaceExisting) {
                $workshop->variants()->delete();
                $sortOrder = 1;
            } else {
                $sortOrder = ((int) ($workshop->variants()->max('sort_order') ?? 0)) + 1;
            }

            foreach ($sourceWorkshop->variants as $variant) {
                $workshop->variants()->create([
                    'name' => $variant->name,
                    'description' => $variant->description,
                    'price' => $variant->price,
                    'discounted_price' => $variant->discounted_price,
                    'access_days' => $variant->access_days,
                    'is_active' => $variant->is_active,
                    'sort_order' => $sortOrder++,
                ]);
            }

            $this->syncWorkshopBasePrice($workshop);
        });

        $count = $sourceWorkshop->variants->count();
        ActivityLogger::log(
            'workshops',
            'created',
            "Copied {$count} pricing variant(s) from {$sourceWorkshop->title} to {$workshop->title}",
            $workshop,
        );

        return back()->with('status', "Copied {$count} pricing variant(s) from {$sourceWorkshop->title}.");
    }

    private function syncWorkshopBasePrice(Workshop $workshop): void
    {
        $lowestPrice = $workshop->variants()
            ->active()
            ->get()
            ->map(fn (WorkshopVariant $variant): float => $variant->effectivePrice())
            ->min();

        if ($lowestPrice !== null) {
            $workshop->update(['price' => $lowestPrice]);
        }
    }

    private function notifyRecordingPublished(WorkshopSession $session): void
    {
        $session->load('workshop');

        $enrollments = Enrollment::query()
            ->with('user')
            ->where('workshop_id', $session->workshop_id)
            ->where('onboarding_stage', OnboardingStage::GroupAssigned)
            ->when(
                $session->workshop_group_id !== null,
                fn ($query) => $query->where('workshop_group_id', $session->workshop_group_id),
            )
            ->get();

        foreach ($enrollments as $enrollment) {
            $enrollment->user->notify(new RecordingPublishedNotification(
                workshopTitle: $session->workshop->title,
                recordingTitle: $session->title,
            ));
        }
    }
}
