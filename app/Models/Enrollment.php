<?php

namespace App\Models;

use App\Enums\OnboardingStage;
use Carbon\CarbonInterface;
use Database\Factories\EnrollmentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * @property int $id
 * @property int $user_id
 * @property int $workshop_id
 * @property int $order_id
 * @property int|null $workshop_group_id
 * @property OnboardingStage $onboarding_stage
 * @property CarbonInterface|null $screening_submitted_at
 * @property CarbonInterface|null $group_assigned_at
 * @property CarbonInterface|null $recording_expires_at
 * @property CarbonInterface|null $created_at
 * @property CarbonInterface|null $updated_at
 */
#[Fillable([
    'user_id',
    'child_name',
    'child_age',
    'workshop_id',
    'workshop_variant_id',
    'order_id',
    'workshop_group_id',
    'onboarding_stage',
    'screening_submitted_at',
    'group_assigned_at',
    'recording_expires_at',
])]
class Enrollment extends Model
{
    /** @use HasFactory<EnrollmentFactory> */
    use HasFactory;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'onboarding_stage' => 1,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'onboarding_stage' => OnboardingStage::class,
            'screening_submitted_at' => 'datetime',
            'group_assigned_at' => 'datetime',
            'recording_expires_at' => 'datetime',
        ];
    }

    /**
     * @param  Builder<Enrollment>  $query
     * @return Builder<Enrollment>
     */
    #[Scope]
    protected function atStage(Builder $query, OnboardingStage $stage): Builder
    {
        return $query->where('onboarding_stage', $stage);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<Workshop, $this>
     */
    public function workshop(): BelongsTo
    {
        return $this->belongsTo(Workshop::class);
    }

    /**
     * @return BelongsTo<WorkshopVariant, $this>
     */
    public function variant(): BelongsTo
    {
        return $this->belongsTo(WorkshopVariant::class, 'workshop_variant_id');
    }

    /**
     * @return BelongsTo<Order, $this>
     */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    /**
     * @return BelongsTo<WorkshopGroup, $this>
     */
    public function group(): BelongsTo
    {
        return $this->belongsTo(WorkshopGroup::class, 'workshop_group_id');
    }

    /**
     * @return HasOne<ScreeningResponse, $this>
     */
    public function screeningResponse(): HasOne
    {
        return $this->hasOne(ScreeningResponse::class);
    }

    public function isRegisteredPendingForm(): bool
    {
        return $this->onboarding_stage === OnboardingStage::RegisteredPendingForm;
    }

    public function isUnderReview(): bool
    {
        return $this->onboarding_stage === OnboardingStage::UnderReview;
    }

    public function isGroupAssigned(): bool
    {
        return $this->onboarding_stage === OnboardingStage::GroupAssigned;
    }

    public function recordingAccessIsActive(?CarbonInterface $at = null): bool
    {
        if (! $this->isGroupAssigned() || $this->recording_expires_at === null) {
            return false;
        }

        $at ??= now();

        return $this->recording_expires_at->greaterThan($at);
    }
}
