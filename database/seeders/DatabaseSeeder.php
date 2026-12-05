<?php

namespace Database\Seeders;

use App\Enums\LearningMaterialType;
use App\Enums\OnboardingStage;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\ScreeningFieldType;
use App\Enums\UserRole;
use App\Models\Enrollment;
use App\Models\Faq;
use App\Models\LearningMaterial;
use App\Models\Order;
use App\Models\SavedResource;
use App\Models\ScreeningQuestion;
use App\Models\ScreeningResponse;
use App\Models\Testimonial;
use App\Models\User;
use App\Models\Workshop;
use App\Models\WorkshopGroup;
use App\Models\WorkshopSession;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Collection;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $admin = User::factory()->admin()->create([
            'name' => 'Teacher Jacq',
            'email' => 'teacherjacq@ourlearningcornerslp.com',
            'phone' => '+639171000001',
            'role' => UserRole::Admin,
            'timezone' => 'Asia/Manila',
        ]);

        $cohort = $this->seedWorkshops();
        $questions = $this->seedScreeningQuestions($cohort);
        $nonconversant = $cohort->groups()->where('name', 'Nonconversant Group')->firstOrFail();
        $this->seedSessions($cohort, $nonconversant);
        $materials = $this->seedLearningMaterials($cohort, $nonconversant);
        $this->seedParents($admin, $cohort, $nonconversant, $questions, $materials);
        $this->seedFaqs();
        $this->seedTestimonials();
    }

    private function seedWorkshops(): Workshop
    {
        $cohort = Workshop::query()->create([
            'title' => 'Home Strategies for Early Communication',
            'slug' => 'home-strategies-for-early-communication',
            'subtitle' => 'A small-group live cohort for families supporting children who are not yet conversational.',
            'category' => 'Live Online Parent Workshop',
            'description' => 'A neurodiversity-affirming, play-based workshop for Filipino families. Teacher Jacq reviews each child\'s communication profile, matches families into a small cohort, and teaches practical home strategies in English and Taglish. Live sessions include 3 months of replay access.',
            'price' => 3500,
            'currency' => 'PHP',
            'recording_access_days' => 90,
            'is_featured' => true,
            'is_active' => true,
        ]);

        $cohort->groups()->createMany([
            ['name' => 'Nonconversant Group', 'capacity' => 8],
            ['name' => 'Early Communicators', 'capacity' => 8],
        ]);

        $cohort->variants()->createMany([
            [
                'name' => '2 Weeks Access',
                'description' => 'Access to workshop recordings for 2 weeks after the workshop.',
                'price' => 1100,
                'access_days' => 14,
                'is_active' => true,
                'sort_order' => 1,
            ],
            [
                'name' => '1 Month Access',
                'description' => 'Access to workshop recordings for 1 month after the workshop.',
                'price' => 1500,
                'access_days' => 30,
                'is_active' => true,
                'sort_order' => 2,
            ],
            [
                'name' => '6 Months Access',
                'description' => 'Access to workshop recordings for 6 months after the workshop.',
                'price' => 3000,
                'access_days' => 180,
                'is_active' => true,
                'sort_order' => 3,
            ],
        ]);

        Workshop::query()->create([
            'title' => 'Parent Coaching: Everyday Language Routines',
            'slug' => 'parent-coaching-everyday-language-routines',
            'subtitle' => 'Complete recorded seminar bundle covering mealtime, play, and bedtime language routines.',
            'category' => 'Recorded Seminars Bundle',
            'description' => 'A parent-coaching series focused on mealtime, play, and bedtime language routines. Screening still guides how Teacher Jacq tailors strategies to your child\'s communication profile.',
            'price' => 2800,
            'currency' => 'PHP',
            'recording_access_days' => 90,
            'is_featured' => false,
            'is_active' => true,
        ]);

        Workshop::query()->create([
            'title' => 'Replay Library: Play-Based Communication',
            'slug' => 'replay-library-play-based-communication',
            'subtitle' => 'Self-paced replays and handouts you can revisit at home.',
            'category' => 'Individual Recorded Seminars',
            'description' => 'A self-paced library of previously recorded workshops and printable home strategies. Access opens after payment and a short screening so recommendations stay relevant.',
            'price' => 1500,
            'currency' => 'PHP',
            'recording_access_days' => 90,
            'is_featured' => false,
            'is_active' => true,
        ]);

        return $cohort;
    }

    /**
     * @return Collection<int, ScreeningQuestion>
     */
    private function seedScreeningQuestions(Workshop $workshop): Collection
    {
        $questions = [
            [
                'question_text' => 'What is your child\'s first name?',
                'field_type' => ScreeningFieldType::Text,
                'options' => null,
                'is_required' => true,
                'sort_order' => 1,
            ],
            [
                'question_text' => 'How old is your child?',
                'field_type' => ScreeningFieldType::Select,
                'options' => ['Under 2', '2–3 years', '4–5 years', '6 years or older'],
                'is_required' => true,
                'sort_order' => 2,
            ],
            [
                'question_text' => 'What does communication look like at home right now?',
                'field_type' => ScreeningFieldType::Textarea,
                'options' => null,
                'is_required' => true,
                'sort_order' => 3,
            ],
            [
                'question_text' => 'Which description fits your child best today?',
                'field_type' => ScreeningFieldType::Radio,
                'options' => [
                    'Not yet using words',
                    'Uses single words',
                    'Uses short phrases',
                    'Converses with support',
                ],
                'is_required' => true,
                'sort_order' => 4,
            ],
            [
                'question_text' => 'Which language do you mostly use at home?',
                'field_type' => ScreeningFieldType::Select,
                'options' => ['English', 'Filipino', 'Taglish', 'Other'],
                'is_required' => true,
                'sort_order' => 5,
            ],
        ];

        return $workshop->screeningQuestions()->createMany($questions);
    }

    private function seedSessions(Workshop $workshop, WorkshopGroup $nonconversant): void
    {
        $liveStartsAt = now()->addMinutes(30);

        WorkshopSession::query()->create([
            'workshop_id' => $workshop->id,
            'workshop_group_id' => null,
            'session_number' => 0,
            'title' => 'Welcome orientation for all groups',
            'starts_at' => now()->addDays(2)->setTime(10, 0),
            'ends_at' => now()->addDays(2)->setTime(10, 45),
            'join_opens_minutes_before' => 60,
            'meeting_url' => 'https://zoom.example.test/j/orientation',
        ]);

        WorkshopSession::query()->create([
            'workshop_id' => $workshop->id,
            'workshop_group_id' => $nonconversant->id,
            'session_number' => 1,
            'title' => 'Session 1: Getting Started at Home',
            'starts_at' => $liveStartsAt,
            'ends_at' => $liveStartsAt->copy()->addMinutes(90),
            'join_opens_minutes_before' => 60,
            'meeting_url' => 'https://zoom.example.test/j/nonconversant-1',
        ]);

        $upcomingStartsAt = now()->addWeek()->setTime(10, 0);

        WorkshopSession::query()->create([
            'workshop_id' => $workshop->id,
            'workshop_group_id' => $nonconversant->id,
            'session_number' => 2,
            'title' => 'Session 2: Play Routines that Invite Communication',
            'starts_at' => $upcomingStartsAt,
            'ends_at' => $upcomingStartsAt->copy()->addMinutes(90),
            'join_opens_minutes_before' => 60,
            'meeting_url' => 'https://zoom.example.test/j/nonconversant-2',
        ]);

        $completedStartsAt = now()->subDay()->setTime(10, 0);

        WorkshopSession::query()->create([
            'workshop_id' => $workshop->id,
            'workshop_group_id' => $nonconversant->id,
            'session_number' => 3,
            'title' => 'Session 3: Responding without Pressure',
            'starts_at' => $completedStartsAt,
            'ends_at' => $completedStartsAt->copy()->addMinutes(90),
            'join_opens_minutes_before' => 60,
            'meeting_url' => 'https://zoom.example.test/j/nonconversant-3',
            'recording_url' => 'https://replay.example.test/nonconversant-3',
            'recording_available_at' => $completedStartsAt->copy()->addDay(),
        ]);
    }

    /**
     * @return Collection<string, LearningMaterial>
     */
    private function seedLearningMaterials(Workshop $workshop, WorkshopGroup $nonconversant): Collection
    {
        $handout = LearningMaterial::query()->create([
            'workshop_id' => $workshop->id,
            'workshop_group_id' => $nonconversant->id,
            'type' => LearningMaterialType::Handout,
            'title' => 'Nonconversant Group home strategy handout',
            'description' => 'A printable guide for modeling language during play without pressure. Handouts stay available after recording access expires.',
            'file_path' => 'handouts/nonconversant-home-strategies.pdf',
            'is_published' => true,
        ]);

        $resource = LearningMaterial::query()->create([
            'workshop_id' => $workshop->id,
            'workshop_group_id' => null,
            'type' => LearningMaterialType::ResourceLink,
            'title' => 'Parent-friendly communication checklist',
            'description' => 'An additional resource for every cohort. Links remain accessible permanently.',
            'external_url' => 'https://ourlearningcornerslp.example/resources/communication-checklist',
            'is_published' => true,
        ]);

        LearningMaterial::query()->create([
            'workshop_id' => $workshop->id,
            'workshop_group_id' => $nonconversant->id,
            'type' => LearningMaterialType::Recording,
            'title' => 'Session 3 recording',
            'description' => 'Replay of Responding without Pressure. Available for the enrollment recording window.',
            'external_url' => 'https://replay.example.test/nonconversant-3',
            'is_published' => true,
        ]);

        LearningMaterial::query()->create([
            'workshop_id' => $workshop->id,
            'workshop_group_id' => $nonconversant->id,
            'type' => LearningMaterialType::Recording,
            'title' => 'Session 1 recording',
            'description' => 'Available within 24 hours after the live session.',
            'is_published' => false,
        ]);

        return collect([
            'handout' => $handout,
            'resource' => $resource,
        ]);
    }

    /**
     * @param  Collection<int, ScreeningQuestion>  $questions
     * @param  Collection<string, LearningMaterial>  $materials
     */
    private function seedParents(
        User $admin,
        Workshop $workshop,
        WorkshopGroup $nonconversant,
        Collection $questions,
        Collection $materials,
    ): void {
        $stageOneParent = $this->parent('Maria Santos', 'stage1.parent@ourlearningcornerslp.com', '+639171000101');
        $stageTwoParent = $this->parent('Ana Reyes', 'stage2.parent@ourlearningcornerslp.com', '+639171000102');
        $stageThreeParent = $this->parent('Luis Garcia', 'stage3.parent@ourlearningcornerslp.com', '+639171000103');

        $this->enroll($stageOneParent, $workshop, 'OLC-1001', PaymentMethod::Gcash, OnboardingStage::RegisteredPendingForm);

        $stageTwoEnrollment = $this->enroll(
            $stageTwoParent,
            $workshop,
            'OLC-1002',
            PaymentMethod::Maya,
            OnboardingStage::UnderReview,
            screeningSubmittedAt: now()->subHours(6),
        );
        $this->screeningResponse($stageTwoEnrollment, $questions, [
            'Sofia',
            '2–3 years',
            'Sofia points, brings toys, and uses a few sounds. She is not using words yet.',
            'Not yet using words',
            'Taglish',
        ]);

        $assignedAt = now()->subDay();
        $stageThreeEnrollment = $this->enroll(
            $stageThreeParent,
            $workshop,
            'OLC-1003',
            PaymentMethod::BankTransfer,
            OnboardingStage::GroupAssigned,
            $nonconversant,
            screeningSubmittedAt: $assignedAt->copy()->subDay(),
            groupAssignedAt: $assignedAt,
            recordingExpiresAt: $assignedAt->copy()->addDays($workshop->recording_access_days),
        );
        $this->screeningResponse($stageThreeEnrollment, $questions, [
            'Mateo',
            '4–5 years',
            'Mateo uses gestures and a few single words. He enjoys parallel play and songs.',
            'Uses single words',
            'Filipino',
        ], 'Matched to Nonconversant Group based on gesture-led communication and emerging single words.', $admin, $assignedAt);

        SavedResource::query()->create([
            'user_id' => $stageThreeParent->id,
            'learning_material_id' => $materials->get('handout')->id,
        ]);
    }

    private function parent(string $name, string $email, string $phone): User
    {
        return User::factory()->create([
            'name' => $name,
            'email' => $email,
            'phone' => $phone,
            'role' => UserRole::Parent,
            'timezone' => 'Asia/Manila',
        ]);
    }

    private function enroll(
        User $parent,
        Workshop $workshop,
        string $referenceNumber,
        PaymentMethod $paymentMethod,
        OnboardingStage $stage,
        ?WorkshopGroup $group = null,
        mixed $screeningSubmittedAt = null,
        mixed $groupAssignedAt = null,
        mixed $recordingExpiresAt = null,
    ): Enrollment {
        $paidAt = now()->subDays(2);

        $order = Order::query()->create([
            'user_id' => $parent->id,
            'workshop_id' => $workshop->id,
            'reference_number' => $referenceNumber,
            'amount' => $workshop->price,
            'currency' => $workshop->currency,
            'payment_method' => $paymentMethod,
            'gateway_transaction_id' => 'demo_'.$referenceNumber,
            'status' => OrderStatus::Paid,
            'paid_at' => $paidAt,
        ]);

        return Enrollment::query()->create([
            'user_id' => $parent->id,
            'workshop_id' => $workshop->id,
            'order_id' => $order->id,
            'workshop_group_id' => $group?->id,
            'onboarding_stage' => $stage,
            'screening_submitted_at' => $screeningSubmittedAt,
            'group_assigned_at' => $groupAssignedAt,
            'recording_expires_at' => $recordingExpiresAt,
        ]);
    }

    /**
     * @param  Collection<int, ScreeningQuestion>  $questions
     * @param  list<string>  $values
     */
    private function screeningResponse(
        Enrollment $enrollment,
        Collection $questions,
        array $values,
        ?string $adminNotes = null,
        ?User $reviewer = null,
        mixed $reviewedAt = null,
    ): ScreeningResponse {
        $answers = $questions->values()->map(fn (ScreeningQuestion $question, int $index): array => [
            'question_id' => $question->id,
            'value' => $values[$index],
        ])->all();

        return ScreeningResponse::query()->create([
            'enrollment_id' => $enrollment->id,
            'answers' => $answers,
            'admin_notes' => $adminNotes,
            'reviewed_by' => $reviewer?->id,
            'reviewed_at' => $reviewedAt,
        ]);
    }

    private function seedFaqs(): void
    {
        $faqs = [
            [
                'question' => 'Why is there a screening form?',
                'answer' => 'The screening form helps Teacher Jacq understand your child\'s communication profile before live sessions. It is how we keep groups small, relevant, and supportive instead of placing every family in the same room.',
            ],
            [
                'question' => 'How are groups assigned?',
                'answer' => 'After you submit the screening form, Teacher Jacq reviews your responses and matches you to a cohort such as the Nonconversant Group or Early Communicators. You will see the assignment, schedule, and materials in your parent portal.',
            ],
            [
                'question' => 'What if I miss a live Zoom session?',
                'answer' => 'Recordings are published after the live session and remain available for your recording-access window, typically 3 months. Handouts and additional resources stay available even after recordings expire.',
            ],
            [
                'question' => 'How long do I have access to recordings and handouts?',
                'answer' => 'Recordings are available for the workshop\'s recording access period, shown in your portal as a specific expiration date. Handouts and additional resources remain accessible permanently.',
            ],
            [
                'question' => 'Which payment methods are accepted?',
                'answer' => 'You can pay with GCash, Maya, bank transfer, or card. Pending GCash and bank transfers can be verified by Teacher Jacq before Stage 1 portal access opens.',
            ],
        ];

        foreach ($faqs as $index => $faq) {
            Faq::query()->create([
                ...$faq,
                'sort_order' => $index + 1,
                'is_published' => true,
            ]);
        }
    }

    private function seedTestimonials(): void
    {
        $testimonials = [
            [
                'author_name' => 'Camille D.',
                'relationship' => 'Parent of a 3-year-old',
                'quote' => 'Teacher Jacq explained everything in Taglish and gave us home strategies we could actually use during play. The small group made us feel less alone.',
            ],
            [
                'author_name' => 'Paolo M.',
                'relationship' => 'Father of a nonconversant child',
                'quote' => 'The screening form felt careful, not clinical. Once we were matched, the Zoom sessions and handouts finally matched where our child is.',
            ],
            [
                'author_name' => 'Rina S.',
                'relationship' => 'Caregiver',
                'quote' => 'I missed one live session and still caught up with the replay. The handouts stayed available, which helped our bedtime routine.',
            ],
        ];

        foreach ($testimonials as $index => $testimonial) {
            Testimonial::query()->create([
                ...$testimonial,
                'sort_order' => $index + 1,
                'is_published' => true,
            ]);
        }
    }
}
