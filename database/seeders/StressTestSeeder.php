<?php

namespace Database\Seeders;

use App\Enums\LearningMaterialType;
use App\Enums\OnboardingStage;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\UserRole;
use App\Models\Enrollment;
use App\Models\Order;
use App\Models\ScreeningQuestion;
use App\Models\User;
use App\Models\Workshop;
use App\Models\WorkshopGroup;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class StressTestSeeder extends Seeder
{
    public function run(): void
    {
        if (Workshop::query()->count() === 0) {
            $this->call(DatabaseSeeder::class);
        }

        $admin = User::query()->where('role', UserRole::Admin)->first();
        $batchTag = Str::lower(Str::random(6));
        $categories = [
            'Individual Recorded Seminars',
            'Recorded Seminars Bundle',
            'Live Online Parent Workshop',
        ];

        // Create 12 additional workshops with cohort groups and screening questions.
        for ($w = 1; $w <= 12; $w++) {
            $workshop = Workshop::query()->create([
                'title' => "Parent Workshop Series #{$w}: Communication Support",
                'slug' => "stress-workshop-{$batchTag}-{$w}",
                'subtitle' => "Practical home strategies and caregiver coaching module #{$w}.",
                'category' => $categories[$w % count($categories)],
                'description' => "Stress-test workshop #{$w} covering neurodiversity-affirming, play-based routines at home.",
                'price' => 1500 + ($w * 250),
                'currency' => 'PHP',
                'recording_access_days' => 90,
                'is_featured' => $w <= 2,
                'is_active' => true,
            ]);

            $workshop->groups()->createMany([
                ['name' => "Cohort {$w}A · Early Builders", 'capacity' => 250],
                ['name' => "Cohort {$w}B · Phrase Builders", 'capacity' => 250],
            ]);

            $workshop->screeningQuestions()->create([
                'question_text' => 'What is your primary communication goal for your child?',
                'field_type' => 'text',
                'is_required' => true,
                'sort_order' => 1,
            ]);
        }

        $workshops = Workshop::query()->with(['groups', 'screeningQuestions'])->get();
        $primaryWorkshop = $workshops->firstOrFail();

        // Ensure every workshop has at least one group for stress-testing assignments.
        foreach ($workshops as $workshop) {
            if ($workshop->groups->isEmpty()) {
                $workshop->groups()->create([
                    'name' => "{$workshop->title} — Cohort A",
                    'capacity' => 500,
                ]);
            }
        }

        $workshops = Workshop::query()->with(['groups', 'screeningQuestions'])->get();
        $now = now();
        $passwordHash = Hash::make('password');

        // 1. Create 1,500 parent users in chunks.
        $userRows = [];
        for ($i = 1; $i <= 1500; $i++) {
            $userRows[] = [
                'name' => "Stress Parent {$i}",
                'email' => "stress.parent.{$batchTag}.{$i}@example.test",
                'phone' => '+63917'.str_pad((string) (100000 + $i), 6, '0', STR_PAD_LEFT),
                'role' => UserRole::Parent->value,
                'timezone' => 'Asia/Manila',
                'email_verified_at' => $now,
                'password' => $passwordHash,
                'remember_token' => Str::random(10),
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        foreach (array_chunk($userRows, 500) as $chunk) {
            DB::table('users')->insert($chunk);
        }

        $seededUsers = User::query()
            ->where('email', 'like', "stress.parent.{$batchTag}.%@example.test")
            ->orderBy('id')
            ->get();

        // 2. Create 1,500 orders across workshops & statuses.
        $orderRows = [];
        $methods = [PaymentMethod::Gcash->value, PaymentMethod::BankTransfer->value, PaymentMethod::Card->value];
        foreach ($seededUsers as $index => $user) {
            $workshop = $workshops[$index % $workshops->count()];
            $isPending = $index % 10 === 0;
            $orderRows[] = [
                'user_id' => $user->id,
                'workshop_id' => $workshop->id,
                'reference_number' => 'STR-'.strtoupper($batchTag).'-'.str_pad((string) ($index + 1), 5, '0', STR_PAD_LEFT),
                'amount' => $workshop->price,
                'currency' => $workshop->currency,
                'payment_method' => $methods[$index % count($methods)],
                'status' => $isPending ? OrderStatus::Pending->value : OrderStatus::Paid->value,
                'gateway_transaction_id' => $isPending ? null : 'stress_txn_'.$batchTag.'_'.($index + 1),
                'paid_at' => $isPending ? null : $now->copy()->subMinutes($index),
                'created_at' => $now->copy()->subMinutes($index),
                'updated_at' => $now,
            ];
        }

        foreach (array_chunk($orderRows, 500) as $chunk) {
            DB::table('orders')->insert($chunk);
        }

        $paidOrders = Order::query()
            ->where('reference_number', 'like', 'STR-'.strtoupper($batchTag).'-%')
            ->where('status', OrderStatus::Paid)
            ->orderBy('id')
            ->get();

        // 3. Create enrollments for paid orders distributed across Stage 1, 2, and 3.
        $enrollmentRows = [];
        $stages = [
            OnboardingStage::RegisteredPendingForm,
            OnboardingStage::UnderReview,
            OnboardingStage::GroupAssigned,
        ];

        foreach ($paidOrders as $index => $order) {
            $workshop = $workshops->firstWhere('id', $order->workshop_id) ?? $primaryWorkshop;
            /** @var WorkshopGroup|null $group */
            $group = $workshop->groups->first();
            $stage = $stages[$index % 3];

            $enrollmentRows[] = [
                'user_id' => $order->user_id,
                'workshop_id' => $order->workshop_id,
                'order_id' => $order->id,
                'workshop_group_id' => $stage === OnboardingStage::GroupAssigned ? $group?->id : null,
                'onboarding_stage' => $stage->value,
                'screening_submitted_at' => $stage !== OnboardingStage::RegisteredPendingForm ? $now->copy()->subMinutes($index) : null,
                'group_assigned_at' => $stage === OnboardingStage::GroupAssigned ? $now->copy()->subMinutes($index) : null,
                'recording_expires_at' => $stage === OnboardingStage::GroupAssigned ? $now->copy()->addDays($workshop->recording_access_days) : null,
                'created_at' => $now->copy()->subMinutes($index),
                'updated_at' => $now,
            ];
        }

        foreach (array_chunk($enrollmentRows, 500) as $chunk) {
            DB::table('enrollments')->insert($chunk);
        }

        // 4. Create screening responses for Stage 2 & Stage 3 enrollments.
        $questionId = $primaryWorkshop->screeningQuestions->first()?->id ?? ScreeningQuestion::query()->value('id') ?? 1;
        $reviewEnrollments = Enrollment::query()
            ->whereIn('order_id', $paidOrders->pluck('id'))
            ->whereIn('onboarding_stage', [OnboardingStage::UnderReview->value, OnboardingStage::GroupAssigned->value])
            ->get();

        $responseRows = [];
        foreach ($reviewEnrollments as $index => $enrollment) {
            $isAssigned = $enrollment->onboarding_stage === OnboardingStage::GroupAssigned;
            $responseRows[] = [
                'enrollment_id' => $enrollment->id,
                'answers' => json_encode([['question_id' => $questionId, 'value' => "Child #{$index}"]], JSON_THROW_ON_ERROR),
                'admin_notes' => $isAssigned ? 'Assigned during stress test seeding.' : null,
                'reviewed_by' => $isAssigned ? $admin?->id : null,
                'reviewed_at' => $isAssigned ? $now : null,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        foreach (array_chunk($responseRows, 500) as $chunk) {
            DB::table('screening_responses')->insert($chunk);
        }

        // 5. Create 120 workshop sessions across workshops.
        $sessionRows = [];
        for ($i = 1; $i <= 120; $i++) {
            $workshop = $workshops[$i % $workshops->count()];
            $group = $i % 2 === 0 ? $workshop->groups->first() : null;
            $start = $now->copy()->addDays($i)->setTime(10, 0);
            $sessionRows[] = [
                'workshop_id' => $workshop->id,
                'workshop_group_id' => $group?->id,
                'session_number' => $i,
                'title' => "Stress Session #{$i}",
                'starts_at' => $start,
                'ends_at' => $start->copy()->addMinutes(90),
                'join_opens_minutes_before' => 60,
                'meeting_url' => "https://zoom.example.test/j/stress-{$i}",
                'recording_url' => $i % 3 === 0 ? "https://replay.example.test/stress-{$i}" : null,
                'recording_available_at' => $i % 3 === 0 ? $now->copy()->subDay() : null,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }
        DB::table('workshop_sessions')->insert($sessionRows);

        // 6. Create 300 learning materials across workshops & groups.
        $materialRows = [];
        $types = [
            LearningMaterialType::Handout->value,
            LearningMaterialType::ResourceLink->value,
            LearningMaterialType::Recording->value,
        ];
        for ($i = 1; $i <= 300; $i++) {
            $workshop = $workshops[$i % $workshops->count()];
            $group = $i % 2 === 0 ? $workshop->groups->first() : null;
            $materialRows[] = [
                'workshop_id' => $workshop->id,
                'workshop_group_id' => $group?->id,
                'type' => $types[$i % count($types)],
                'title' => "Stress Resource #{$i}",
                'description' => "Sample resource item #{$i} for pagination stress testing.",
                'file_path' => null,
                'external_url' => "https://resources.example.test/item-{$i}",
                'is_published' => $i % 5 !== 0,
                'created_at' => $now->copy()->subMinutes($i),
                'updated_at' => $now,
            ];
        }
        DB::table('learning_materials')->insert($materialRows);

        // 7. Give the Stage 3 test parent account multiple enrollments across workshops.
        $stage3Parent = User::query()->where('email', 'stage3.parent@ourlearningcornerslp.com')->first();
        if ($stage3Parent !== null) {
            $existingWorkshopIds = Enrollment::query()
                ->where('user_id', $stage3Parent->id)
                ->pluck('workshop_id')
                ->all();

            foreach ($workshops->skip(1) as $extraIndex => $extraWorkshop) {
                if (in_array($extraWorkshop->id, $existingWorkshopIds, true)) {
                    continue;
                }

                $extraGroup = $extraWorkshop->groups->first();
                $order = Order::query()->create([
                    'user_id' => $stage3Parent->id,
                    'workshop_id' => $extraWorkshop->id,
                    'reference_number' => 'TEST-MULTI-'.strtoupper($batchTag).'-'.($extraIndex + 1),
                    'amount' => $extraWorkshop->price,
                    'currency' => $extraWorkshop->currency,
                    'payment_method' => PaymentMethod::Gcash,
                    'status' => OrderStatus::Paid,
                    'gateway_transaction_id' => 'test_multi_'.$batchTag.'_'.($extraIndex + 1),
                    'paid_at' => $now,
                ]);

                Enrollment::query()->create([
                    'user_id' => $stage3Parent->id,
                    'workshop_id' => $extraWorkshop->id,
                    'order_id' => $order->id,
                    'workshop_group_id' => $extraGroup?->id,
                    'onboarding_stage' => OnboardingStage::GroupAssigned,
                    'screening_submitted_at' => $now->copy()->subDays(2),
                    'group_assigned_at' => $now->copy()->subDay(),
                    'recording_expires_at' => $now->copy()->addDays($extraWorkshop->recording_access_days),
                ]);
            }
        }
    }
}
