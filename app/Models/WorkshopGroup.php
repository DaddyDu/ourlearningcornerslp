<?php

namespace App\Models;

use Database\Factories\WorkshopGroupFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $workshop_id
 * @property string $name
 * @property int $capacity
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['workshop_id', 'name', 'capacity'])]
class WorkshopGroup extends Model
{
    /** @use HasFactory<WorkshopGroupFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'capacity' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<Workshop, $this>
     */
    public function workshop(): BelongsTo
    {
        return $this->belongsTo(Workshop::class);
    }

    /**
     * @return HasMany<WorkshopSession, $this>
     */
    public function sessions(): HasMany
    {
        return $this->hasMany(WorkshopSession::class);
    }

    /**
     * @return HasMany<Enrollment, $this>
     */
    public function enrollments(): HasMany
    {
        return $this->hasMany(Enrollment::class);
    }

    /**
     * @return HasMany<LearningMaterial, $this>
     */
    public function learningMaterials(): HasMany
    {
        return $this->hasMany(LearningMaterial::class);
    }

    public function remainingSlots(): int
    {
        $assigned = array_key_exists('enrollments_count', $this->attributes)
            ? (int) $this->attributes['enrollments_count']
            : $this->enrollments()->count();

        return max(0, $this->capacity - $assigned);
    }
}
