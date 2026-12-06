<?php

namespace App\Models;

use App\Enums\OnboardingStage;
use Database\Factories\WorkshopFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $title
 * @property string $slug
 * @property string $subtitle
 * @property string $category
 * @property string $description
 * @property string $price
 * @property string $currency
 * @property int $recording_access_days
 * @property bool $is_featured
 * @property bool $is_active
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable([
    'title',
    'slug',
    'subtitle',
    'category',
    'description',
    'price',
    'currency',
    'recording_access_days',
    'is_featured',
    'is_active',
])]
class Workshop extends Model
{
    /** @use HasFactory<WorkshopFactory> */
    use HasFactory;

    /**
     * @var list<string>
     */
    public const RECORDED_CATEGORIES = [
        'Individual Recorded Seminars',
        'Recorded Seminars Bundle',
    ];

    public function isRecordedSeminar(): bool
    {
        return in_array($this->category, self::RECORDED_CATEGORIES, true);
    }

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'currency' => 'PHP',
        'recording_access_days' => 90,
        'is_featured' => false,
        'is_active' => true,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'recording_access_days' => 'integer',
            'is_featured' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    /**
     * @param  Builder<Workshop>  $query
     * @return Builder<Workshop>
     */
    #[Scope]
    protected function active(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /**
     * @param  Builder<Workshop>  $query
     * @return Builder<Workshop>
     */
    #[Scope]
    protected function featured(Builder $query): Builder
    {
        return $query->where('is_featured', true);
    }

    /**
     * @return HasMany<WorkshopVariant, $this>
     */
    public function variants(): HasMany
    {
        return $this->hasMany(WorkshopVariant::class)->orderBy('sort_order')->orderBy('id');
    }

    /**
     * @return HasMany<WorkshopGroup, $this>
     */
    public function groups(): HasMany
    {
        return $this->hasMany(WorkshopGroup::class);
    }

    /**
     * @return HasMany<WorkshopSession, $this>
     */
    public function sessions(): HasMany
    {
        return $this->hasMany(WorkshopSession::class);
    }

    /**
     * @return HasMany<Order, $this>
     */
    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    /**
     * @return HasMany<Enrollment, $this>
     */
    public function enrollments(): HasMany
    {
        return $this->hasMany(Enrollment::class);
    }

    /**
     * @return HasMany<ScreeningQuestion, $this>
     */
    public function screeningQuestions(): HasMany
    {
        return $this->hasMany(ScreeningQuestion::class)->orderBy('sort_order');
    }

    /**
     * @return HasMany<LearningMaterial, $this>
     */
    public function learningMaterials(): HasMany
    {
        return $this->hasMany(LearningMaterial::class);
    }

    public function assignedEnrollmentCount(): int
    {
        return $this->enrollments()
            ->where('onboarding_stage', OnboardingStage::GroupAssigned)
            ->count();
    }
}
