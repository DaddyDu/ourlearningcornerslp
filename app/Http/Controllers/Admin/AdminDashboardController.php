<?php

namespace App\Http\Controllers\Admin;

use App\Enums\OnboardingStage;
use App\Enums\ScreeningFieldType;
use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Enrollment;
use App\Models\Faq;
use App\Models\FreeResource;
use App\Models\LearningMaterial;
use App\Models\Order;
use App\Models\PaymentSetting;
use App\Models\ScreeningQuestion;
use App\Models\SocialLink;
use App\Models\User;
use App\Models\Workshop;
use App\Models\WorkshopGroup;
use App\Models\WorkshopSession;
use App\Models\WorkshopVariant;
use App\Services\PaymentGatewayService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AdminDashboardController extends Controller
{
    public function index(Request $request, PaymentGatewayService $paymentGateway): Response
    {
        $totalRevenue = (float) Order::query()->paid()->sum('amount');
        $activeEnrollments = Enrollment::query()->count();
        $stage1Count = Enrollment::query()->atStage(OnboardingStage::RegisteredPendingForm)->count();
        $stage2Count = Enrollment::query()->atStage(OnboardingStage::UnderReview)->count();
        $stage3Count = Enrollment::query()->atStage(OnboardingStage::GroupAssigned)->count();
        $activeCohortsCount = WorkshopGroup::query()->count();

        $workshops = Workshop::query()
            ->with([
                'variants' => fn ($query) => $query->orderBy('sort_order')->orderBy('id'),
                'groups' => fn ($query) => $query->withCount('enrollments')->orderBy('id'),
                'sessions' => fn ($query) => $query->with('group')->orderBy('session_number')->orderBy('starts_at'),
                'screeningQuestions' => fn ($query) => $query->ordered(),
            ])
            ->orderByDesc('is_featured')
            ->orderBy('id')
            ->get();

        $questionsById = $workshops
            ->flatMap(fn (Workshop $workshop) => $workshop->screeningQuestions)
            ->keyBy('id');

        $formatEnrollment = function (Enrollment $enrollment) use ($questionsById): array {
            $answers = collect($enrollment->screeningResponse->answers ?? [])
                ->map(function (array $answer) use ($enrollment, $questionsById): array {
                    $questionId = (int) $answer['question_id'];
                    $question = $questionsById->get($questionId);
                    $value = (string) $answer['value'];
                    $isFile = $question?->field_type === ScreeningFieldType::File && $value !== '';
                    $extension = $isFile ? strtolower(pathinfo($value, PATHINFO_EXTENSION)) : '';

                    return [
                        'question_id' => $questionId,
                        'question_text' => $question !== null ? $question->question_text : "Question #{$questionId}",
                        'field_type' => $question?->field_type->value ?? 'text',
                        'value' => $value,
                        'file_url' => $isFile
                            ? route('admin.enrollments.screening-file', ['enrollment' => $enrollment->id, 'questionId' => $questionId])
                            : null,
                        'is_video' => $isFile && in_array($extension, ['mp4', 'webm', 'mov', 'm4v', 'ogg', 'ogv'], true),
                        'is_image' => $isFile && in_array($extension, ['jpg', 'jpeg', 'png', 'gif', 'webp'], true),
                    ];
                })
                ->values()
                ->all();

            return [
                'id' => $enrollment->id,
                'onboarding_stage' => $enrollment->onboarding_stage->value,
                'is_recorded_seminar' => $enrollment->workshop->isRecordedSeminar(),
                'user_name' => $enrollment->user?->name ?? 'Deleted or unavailable user',
                'user_email' => $enrollment->user?->email ?? 'Unavailable',
                'user_phone' => $enrollment->user?->phone,
                'workshop_id' => $enrollment->workshop_id,
                'workshop_title' => $enrollment->workshop->title,
                'recording_access_days' => $enrollment->workshop->recording_access_days,
                'workshop_group_id' => $enrollment->workshop_group_id,
                'group_name' => $enrollment->group?->name,
                'screening_submitted_at' => $enrollment->screening_submitted_at?->timezone('Asia/Manila')->format('M j, Y · g:i A'),
                'group_assigned_at' => $enrollment->group_assigned_at?->timezone('Asia/Manila')->format('M j, Y'),
                'recording_expires_at' => $enrollment->recording_expires_at?->timezone('Asia/Manila')->format('M j, Y'),
                'admin_notes' => $enrollment->screeningResponse?->admin_notes,
                'answers' => $answers,
            ];
        };

        $formatMaterial = fn (LearningMaterial $material): array => [
            'id' => $material->id,
            'workshop_id' => $material->workshop_id,
            'workshop_title' => $material->workshop->title,
            'workshop_group_id' => $material->workshop_group_id,
            'group_name' => $material->group->name ?? 'All Groups',
            'type' => $material->type->value,
            'title' => $material->title,
            'description' => $material->description,
            'file_path' => $material->file_path,
            'external_url' => $material->external_url,
            'is_published' => $material->is_published,
            'saved_count' => $material->saved_resources_count,
        ];

        $search = $request->string('search')->trim()->toString();
        $stageFilter = $request->string('stage', 'all')->toString();
        $groupFilter = $request->string('group', 'all')->toString();

        $enrollments = Enrollment::query()
            ->with(['user', 'workshop', 'group', 'screeningResponse'])
            ->has('user')
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($sub) use ($search): void {
                    $sub->whereHas('user', function ($userQuery) use ($search): void {
                        $userQuery->where('name', 'like', "%{$search}%")
                            ->orWhere('email', 'like', "%{$search}%");
                    })->orWhereHas('workshop', function ($workshopQuery) use ($search): void {
                        $workshopQuery->where('title', 'like', "%{$search}%");
                    });
                });
            })
            ->when(in_array($stageFilter, ['1', '2', '3'], true), fn ($query) => $query->where('onboarding_stage', (int) $stageFilter))
            ->when($groupFilter !== 'all' && is_numeric($groupFilter), fn ($query) => $query->where('workshop_group_id', (int) $groupFilter))
            ->latest()
            ->paginate(15, ['*'], 'enrollments_page')
            ->withQueryString()
            ->through($formatEnrollment);

        $pendingReviewsPreview = Enrollment::query()
            ->with(['user', 'workshop', 'group', 'screeningResponse'])
            ->has('user')
            ->atStage(OnboardingStage::UnderReview)
            ->latest()
            ->limit(10)
            ->get()
            ->map($formatEnrollment)
            ->values()
            ->all();

        $materialWorkshopFilter = $request->string('material_workshop', 'all')->toString();
        $materialSearch = $request->string('material_search')->trim()->toString();

        $materials = LearningMaterial::query()
            ->with(['workshop', 'group'])
            ->withCount('savedResources')
            ->when($materialWorkshopFilter !== 'all' && is_numeric($materialWorkshopFilter), fn ($query) => $query->where('workshop_id', (int) $materialWorkshopFilter))
            ->when($materialSearch !== '', function ($query) use ($materialSearch): void {
                $query->where(function ($sub) use ($materialSearch): void {
                    $sub->where('title', 'like', "%{$materialSearch}%")
                        ->orWhere('description', 'like', "%{$materialSearch}%")
                        ->orWhereHas('workshop', fn ($wq) => $wq->where('title', 'like', "%{$materialSearch}%"));
                });
            })
            ->latest()
            ->paginate(15, ['*'], 'materials_page')
            ->withQueryString()
            ->through($formatMaterial);

        $orderSearch = $request->string('order_search')->trim()->toString();
        $orderStatusFilter = $request->string('order_status', 'all')->toString();

        $orders = Order::query()
            ->with(['user', 'workshop', 'enrollment'])
            ->has('user')
            ->when($orderSearch !== '', function ($query) use ($orderSearch): void {
                $query->where(function ($sub) use ($orderSearch): void {
                    $sub->where('reference_number', 'like', "%{$orderSearch}%")
                        ->orWhereHas('user', function ($userQuery) use ($orderSearch): void {
                            $userQuery->where('name', 'like', "%{$orderSearch}%")
                                ->orWhere('email', 'like', "%{$orderSearch}%");
                        })
                        ->orWhereHas('workshop', function ($workshopQuery) use ($orderSearch): void {
                            $workshopQuery->where('title', 'like', "%{$orderSearch}%");
                        });
                });
            })
            ->when($orderStatusFilter !== 'all', fn ($query) => $query->where('status', $orderStatusFilter))
            ->latest()
            ->paginate(15, ['*'], 'orders_page')
            ->withQueryString()
            ->through(fn (Order $order): array => [
                'id' => $order->id,
                'reference_number' => $order->reference_number,
                'user_name' => $order->user?->name ?? 'Deleted or unavailable user',
                'user_email' => $order->user?->email ?? 'Unavailable',
                'workshop_title' => $order->workshop?->title ?? 'Deleted or unavailable workshop',
                'amount' => (float) $order->amount,
                'currency' => $order->currency,
                'payment_method' => $order->payment_method->value,
                'status' => $order->status->value,
                'paid_at' => $order->paid_at?->timezone('Asia/Manila')->format('M j, Y · g:i A'),
                'created_at' => $order->created_at?->timezone('Asia/Manila')->format('M j, Y · g:i A'),
                'has_enrollment' => $order->enrollment !== null,
            ]);

        $requestedWorkshopId = $request->integer('workshop_id');
        $requestedSessionId = $request->integer('session_id');

        /** @var WorkshopSession|null $selectedSession */
        $selectedSession = $requestedSessionId > 0
            ? WorkshopSession::query()->find($requestedSessionId)
            : null;

        /** @var Workshop|null $selectedWorkshop */
        $selectedWorkshop = $requestedWorkshopId > 0
            ? $workshops->firstWhere('id', $requestedWorkshopId)
            : ($selectedSession !== null
                ? $workshops->firstWhere('id', $selectedSession->workshop_id)
                : $workshops->first());

        if ($selectedSession === null && $selectedWorkshop !== null && ! $selectedWorkshop->isRecordedSeminar()) {
            $selectedSession = $selectedWorkshop->sessions->first();
        }

        $isRecordedOverview = $selectedWorkshop !== null && $selectedWorkshop->isRecordedSeminar();

        if ($isRecordedOverview) {
            $sessionParticipants = Enrollment::query()
                ->with(['user', 'workshop', 'group', 'screeningResponse'])
                ->where('workshop_id', $selectedWorkshop->id)
                ->latest()
                ->paginate(10, ['*'], 'session_participants_page')
                ->withQueryString()
                ->through($formatEnrollment);

            $sessionMaterials = LearningMaterial::query()
                ->with(['workshop', 'group'])
                ->withCount('savedResources')
                ->where('workshop_id', $selectedWorkshop->id)
                ->latest()
                ->paginate(10, ['*'], 'session_materials_page')
                ->withQueryString()
                ->through($formatMaterial);
        } else {
            if ($selectedSession === null) {
                $selectedSession = $selectedWorkshop?->sessions->first();
            }

            $sessionParticipants = $selectedSession !== null
                ? Enrollment::query()
                    ->with(['user', 'workshop', 'group', 'screeningResponse'])
                    ->where('workshop_id', $selectedSession->workshop_id)
                    ->when(
                        $selectedSession->workshop_group_id !== null,
                        fn ($query) => $query->where('workshop_group_id', $selectedSession->workshop_group_id),
                        fn ($query) => $query->where('onboarding_stage', OnboardingStage::GroupAssigned),
                    )
                    ->latest()
                    ->paginate(10, ['*'], 'session_participants_page')
                    ->withQueryString()
                    ->through($formatEnrollment)
                : Enrollment::query()->whereRaw('1 = 0')->paginate(10, ['*'], 'session_participants_page');

            $sessionMaterials = $selectedSession !== null
                ? LearningMaterial::query()
                    ->with(['workshop', 'group'])
                    ->withCount('savedResources')
                    ->where('workshop_id', $selectedSession->workshop_id)
                    ->when(
                        $selectedSession->workshop_group_id !== null,
                        fn ($query) => $query->where(function ($sub) use ($selectedSession): void {
                            $sub->whereNull('workshop_group_id')
                                ->orWhere('workshop_group_id', $selectedSession->workshop_group_id);
                        }),
                    )
                    ->latest()
                    ->paginate(10, ['*'], 'session_materials_page')
                    ->withQueryString()
                    ->through($formatMaterial)
                : LearningMaterial::query()->whereRaw('1 = 0')->paginate(10, ['*'], 'session_materials_page');
        }

        /** @var User $currentUser */
        $currentUser = $request->user();
        $permissions = $currentUser->resolvedAdminPermissions();

        $userSearch = $request->string('user_search')->trim()->toString();
        $userRoleFilter = $request->string('user_role', 'all')->toString();

        $users = $currentUser->hasAdminPermission('users', 'read')
            ? User::query()
                ->when($userSearch !== '', function ($query) use ($userSearch): void {
                    $query->where(function ($sub) use ($userSearch): void {
                        $sub->where('name', 'like', "%{$userSearch}%")
                            ->orWhere('email', 'like', "%{$userSearch}%");
                    });
                })
                ->when($userRoleFilter !== 'all', fn ($query) => $query->where('role', $userRoleFilter))
                ->orderByRaw("CASE WHEN role = 'admin' THEN 0 ELSE 1 END")
                ->latest('id')
                ->paginate(15, ['*'], 'users_page')
                ->withQueryString()
                ->through(fn (User $user): array => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'phone' => $user->phone,
                    'role' => $user->role->value,
                    'is_super_admin' => $user->isSuperAdmin(),
                    'email_verified' => $user->hasVerifiedEmail(),
                    'email_verified_at' => $user->email_verified_at?->timezone('Asia/Manila')->format('M j, Y · g:i A'),
                    'admin_permissions' => $user->isAdmin() ? $user->resolvedAdminPermissions() : null,
                    'created_at' => $user->created_at?->timezone('Asia/Manila')->format('M j, Y · g:i A'),
                ])
            : User::query()->whereRaw('1 = 0')->paginate(15, ['*'], 'users_page');

        $parentSearch = $request->string('parent_search')->trim()->toString();

        $parentAccounts = $currentUser->hasAdminPermission('parent_access', 'read')
            ? User::query()
                ->parents()
                ->withCount('enrollments')
                ->when($parentSearch !== '', function ($query) use ($parentSearch): void {
                    $query->where(function ($sub) use ($parentSearch): void {
                        $sub->where('name', 'like', "%{$parentSearch}%")
                            ->orWhere('email', 'like', "%{$parentSearch}%")
                            ->orWhere('phone', 'like', "%{$parentSearch}%");
                    });
                })
                ->latest('id')
                ->paginate(15, ['*'], 'parents_page')
                ->withQueryString()
                ->through(fn (User $user): array => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'phone' => $user->phone,
                    'email_verified_at' => $user->email_verified_at?->timezone('Asia/Manila')->format('M j, Y · g:i A'),
                    'is_locked' => $user->is_locked,
                    'enrollments_count' => $user->enrollments_count,
                    'created_at' => $user->created_at?->timezone('Asia/Manila')->format('M j, Y · g:i A'),
                ])
            : User::query()->whereRaw('1 = 0')->paginate(15, ['*'], 'parents_page');

        $freeResources = $currentUser->hasAdminPermission('materials', 'read')
            ? FreeResource::query()
                ->orderBy('sort_order')
                ->orderBy('id')
                ->get()
                ->map(fn (FreeResource $resource): array => [
                    'id' => $resource->id,
                    'type' => $resource->type,
                    'title' => $resource->title,
                    'description' => $resource->description,
                    'file_path' => $resource->file_path,
                    'external_url' => $resource->external_url,
                    'button_label' => $resource->button_label,
                    'is_published' => $resource->is_published,
                    'sort_order' => $resource->sort_order,
                    'stream_url' => $resource->file_path !== null
                        ? route('free-resources.file', ['freeResource' => $resource, 'inline' => 1])
                        : null,
                    'download_url' => $resource->file_path !== null
                        ? route('free-resources.file', $resource)
                        : null,

                ])
                ->values()
                ->all()
            : [];
        $socialLinks = $currentUser->hasAdminPermission('social_links', 'read')
            ? SocialLink::query()
                ->orderBy('sort_order')
                ->orderBy('id')
                ->get()
                ->map(fn (SocialLink $link): array => [
                    'id' => $link->id,
                    'platform' => $link->platform,
                    'label' => $link->label,
                    'url' => $link->url,
                    'is_active' => $link->is_active,
                    'sort_order' => $link->sort_order,
                ])
                ->values()
                ->all()
            : [];

        $faqs = $currentUser->hasAdminPermission('faqs', 'read')
            ? Faq::query()
                ->orderBy('sort_order')
                ->orderBy('id')
                ->get()
                ->map(fn (Faq $faq): array => [
                    'id' => $faq->id,
                    'question' => $faq->question,
                    'answer' => $faq->answer,
                    'category' => $faq->category,
                    'is_published' => $faq->is_published,
                    'sort_order' => $faq->sort_order,
                ])
                ->values()
                ->all()
            : [];

        $logSearch = $request->string('log_search')->trim()->toString();
        $logModuleFilter = $request->string('log_module', 'all')->toString();
        $logActionFilter = $request->string('log_action', 'all')->toString();

        $activityLogs = $currentUser->hasAdminPermission('activity_logs', 'read')
            ? ActivityLog::query()
                ->with('user')
                ->when($logSearch !== '', function ($query) use ($logSearch): void {
                    $query->where(function ($sub) use ($logSearch): void {
                        $sub->where('description', 'like', "%{$logSearch}%")
                            ->orWhereHas('user', function ($uq) use ($logSearch): void {
                                $uq->where('name', 'like', "%{$logSearch}%")
                                    ->orWhere('email', 'like', "%{$logSearch}%");
                            });
                    });
                })
                ->when($logModuleFilter !== 'all', fn ($query) => $query->where('module', $logModuleFilter))
                ->when($logActionFilter !== 'all', fn ($query) => $query->where('action', $logActionFilter))
                ->latest('id')
                ->paginate(20, ['*'], 'logs_page')
                ->withQueryString()
                ->through(fn (ActivityLog $log): array => [
                    'id' => $log->id,
                    'user_name' => $log->user?->name ?? 'System',
                    'user_email' => $log->user?->email,
                    'module' => $log->module,
                    'action' => $log->action,
                    'description' => $log->description,
                    'ip_address' => $log->ip_address,
                    'created_at' => $log->created_at?->timezone('Asia/Manila')->format('M j, Y · g:i A'),
                ])
            : ActivityLog::query()->whereRaw('1 = 0')->paginate(20, ['*'], 'logs_page');

        $paymentSetting = PaymentSetting::current();

        return Inertia::render('Admin/Dashboard', [
            'is_super_admin' => $currentUser->isSuperAdmin(),
            'permissions' => $permissions,
            'database_tables' => $currentUser->isSuperAdmin()
                ? DatabaseControlController::tableSummaries()
                : [],
            'payment_control' => [
                'mode' => $paymentSetting->mode,
                'paymongo_configured' => $paymentGateway->isConfigured(),
                'qr_label' => $paymentSetting->qr_label,
                'qr_account_name' => $paymentSetting->qr_account_name,
                'qr_account_number' => $paymentSetting->qr_account_number,
                'qr_instructions' => $paymentSetting->qr_instructions,
                'qr_image_url' => $paymentSetting->qr_image_path !== null
                    ? route('checkout.qr-image', ['v' => $paymentSetting->updated_at?->timestamp ?? 1])
                    : null,
            ],
            'kpis' => [
                'total_revenue' => $totalRevenue,
                'active_enrollments' => $activeEnrollments,
                'pending_reviews' => $stage2Count,
                'active_cohorts' => $activeCohortsCount,
                'pipeline' => [
                    'stage_1' => $stage1Count,
                    'stage_2' => $stage2Count,
                    'stage_3' => $stage3Count,
                ],
            ],
            'enrollments' => $enrollments,
            'pending_reviews_preview' => $pendingReviewsPreview,
            'materials' => $materials,
            'free_resources' => $freeResources,
            'social_links' => $socialLinks,
            'faqs' => $faqs,
            'orders' => $orders,
            'parent_accounts' => $parentAccounts,
            'users' => $users,
            'activity_logs' => $activityLogs,
            'session_overview' => [
                'workshop_id' => $selectedWorkshop?->id,
                'session_id' => $selectedSession?->id,
                'participants' => $sessionParticipants,
                'materials' => $sessionMaterials,
            ],
            'filters' => [
                'search' => $search,
                'stage' => $stageFilter,
                'group' => $groupFilter,
                'material_workshop' => $materialWorkshopFilter,
                'material_search' => $materialSearch,
                'order_search' => $orderSearch,
                'order_status' => $orderStatusFilter,
                'user_search' => $userSearch,
                'user_role' => $userRoleFilter,
                'parent_search' => $parentSearch,
                'log_search' => $logSearch,
                'log_module' => $logModuleFilter,
                'log_action' => $logActionFilter,
                'workshop_id' => $selectedWorkshop?->id,
                'session_id' => $selectedSession?->id,
            ],
            'workshops' => $workshops->map(fn (Workshop $workshop): array => [
                'id' => $workshop->id,
                'title' => $workshop->title,
                'slug' => $workshop->slug,
                'subtitle' => $workshop->subtitle,
                'category' => $workshop->category,
                'description' => $workshop->description,
                'price' => (float) $workshop->price,
                'currency' => $workshop->currency,
                'recording_access_days' => $workshop->recording_access_days,
                'is_featured' => $workshop->is_featured,
                'is_active' => $workshop->is_active,
                'variants' => $workshop->variants->map(fn (WorkshopVariant $variant): array => [
                    'id' => $variant->id,
                    'workshop_id' => $variant->workshop_id,
                    'name' => $variant->name,
                    'description' => $variant->description,
                    'price' => (float) $variant->price,
                    'discounted_price' => $variant->discounted_price !== null ? (float) $variant->discounted_price : null,
                    'access_days' => $variant->access_days,
                    'is_active' => $variant->is_active,
                    'sort_order' => $variant->sort_order,
                ])->values()->all(),
                'groups' => $workshop->groups->map(fn (WorkshopGroup $group): array => [
                    'id' => $group->id,
                    'workshop_id' => $group->workshop_id,
                    'name' => $group->name,
                    'capacity' => $group->capacity,
                    'enrollments_count' => $group->enrollments_count,
                    'remaining_slots' => $group->remainingSlots(),
                ])->values()->all(),
                'sessions' => $workshop->sessions->map(fn (WorkshopSession $session): array => [
                    'id' => $session->id,
                    'workshop_id' => $session->workshop_id,
                    'workshop_group_id' => $session->workshop_group_id,
                    'group_name' => $session->group->name ?? 'All Groups',
                    'session_number' => $session->session_number,
                    'title' => $session->title,
                    'starts_at' => $session->starts_at->timezone('Asia/Manila')->format('Y-m-d\TH:i'),
                    'ends_at' => $session->ends_at->timezone('Asia/Manila')->format('Y-m-d\TH:i'),
                    'starts_label' => $session->starts_at->timezone('Asia/Manila')->format('M j, Y · g:i A').' PHT',
                    'join_opens_minutes_before' => $session->join_opens_minutes_before,
                    'meeting_url' => $session->meeting_url,
                    'recording_url' => $session->recording_url,
                    'recording_available_at' => $session->recording_available_at?->timezone('Asia/Manila')->format('Y-m-d\TH:i'),
                ])->values()->all(),
                'screening_questions' => $workshop->screeningQuestions->map(fn (ScreeningQuestion $question): array => [
                    'id' => $question->id,
                    'workshop_id' => $question->workshop_id,
                    'question_text' => $question->question_text,
                    'field_type' => $question->field_type->value,
                    'options' => $question->options ?? [],
                    'is_required' => $question->is_required,
                    'sort_order' => $question->sort_order,
                ])->values()->all(),
            ])->values()->all(),
        ]);
    }
}
