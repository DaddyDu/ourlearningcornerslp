<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Database\Factories\WorkshopSessionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $workshop_id
 * @property int|null $workshop_group_id
 * @property int $session_number
 * @property string $title
 * @property CarbonInterface $starts_at
 * @property CarbonInterface $ends_at
 * @property int $join_opens_minutes_before
 * @property string|null $meeting_url
 * @property string|null $recording_url
 * @property CarbonInterface|null $recording_available_at
 * @property CarbonInterface|null $created_at
 * @property CarbonInterface|null $updated_at
 */
#[Fillable([
    'workshop_id',
    'workshop_group_id',
    'session_number',
    'title',
    'starts_at',
    'ends_at',
    'join_opens_minutes_before',
    'meeting_url',
    'recording_url',
    'recording_available_at',
])]
class WorkshopSession extends Model
{
    /** @use HasFactory<WorkshopSessionFactory> */
    use HasFactory;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'join_opens_minutes_before' => 60,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'session_number' => 'integer',
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'join_opens_minutes_before' => 'integer',
            'recording_available_at' => 'datetime',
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
     * @return BelongsTo<WorkshopGroup, $this>
     */
    public function group(): BelongsTo
    {
        return $this->belongsTo(WorkshopGroup::class, 'workshop_group_id');
    }

    public function joinOpensAt(): CarbonInterface
    {
        return $this->starts_at->copy()->subMinutes($this->join_opens_minutes_before);
    }

    public function isJoinWindowOpen(?CarbonInterface $at = null): bool
    {
        if ($this->meeting_url === null) {
            return false;
        }

        $at ??= now();

        return $at->greaterThanOrEqualTo($this->joinOpensAt())
            && $at->lessThanOrEqualTo($this->ends_at);
    }

    public function recordingIsPublished(?CarbonInterface $at = null): bool
    {
        if ($this->recording_url === null || $this->recording_available_at === null) {
            return false;
        }

        $at ??= now();

        return $this->recording_available_at->lessThanOrEqualTo($at);
    }
}
