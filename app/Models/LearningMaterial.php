<?php

namespace App\Models;

use App\Enums\LearningMaterialType;
use Database\Factories\LearningMaterialFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $workshop_id
 * @property int|null $workshop_group_id
 * @property LearningMaterialType $type
 * @property string $title
 * @property string|null $description
 * @property string|null $file_path
 * @property string|null $external_url
 * @property bool $is_published
 * @property string $upload_status
 * @property string|null $upload_error
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable([
    'workshop_id',
    'workshop_group_id',
    'type',
    'title',
    'description',
    'file_path',
    'external_url',
    'is_published',
    'upload_status',
    'upload_error',
])]
class LearningMaterial extends Model
{
    /** @use HasFactory<LearningMaterialFactory> */
    use HasFactory;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'is_published' => false,
        'upload_status' => 'ready',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => LearningMaterialType::class,
            'is_published' => 'boolean',
        ];
    }

    /**
     * @param  Builder<LearningMaterial>  $query
     * @return Builder<LearningMaterial>
     */
    #[Scope]
    protected function published(Builder $query): Builder
    {
        return $query->where('is_published', true);
    }

    /**
     * @return BelongsTo<Workshop, $this>
     */
    public function workshop(): BelongsTo
    {
        return $this->belongsTo(Workshop::class);
    }

    /**
     * @return BelongsTo<WorkshopGroup, $this>
     */
    public function group(): BelongsTo
    {
        return $this->belongsTo(WorkshopGroup::class, 'workshop_group_id');
    }

    /**
     * @return HasMany<SavedResource, $this>
     */
    public function savedResources(): HasMany
    {
        return $this->hasMany(SavedResource::class);
    }

    /**
     * @return BelongsToMany<User, $this>
     */
    public function savedByUsers(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'saved_resources')->withTimestamps();
    }

    public function isVisibleToGroup(?int $workshopGroupId): bool
    {
        return $this->workshop_group_id === null || $this->workshop_group_id === $workshopGroupId;
    }
}
