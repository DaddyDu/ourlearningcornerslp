<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $workshop_id
 * @property string $name
 * @property string|null $description
 * @property string $price
 * @property string|null $discounted_price
 * @property int $access_days
 * @property bool $is_active
 * @property int $sort_order
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable([
    'workshop_id',
    'name',
    'description',
    'price',
    'discounted_price',
    'access_days',
    'is_active',
    'sort_order',
])]
class WorkshopVariant extends Model
{
    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'access_days' => 90,
        'is_active' => true,
        'sort_order' => 0,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'discounted_price' => 'decimal:2',
            'access_days' => 'integer',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function effectivePrice(): float
    {
        if ($this->discounted_price !== null && (float) $this->discounted_price < (float) $this->price) {
            return (float) $this->discounted_price;
        }

        return (float) $this->price;
    }

    /**
     * @param  Builder<WorkshopVariant>  $query
     * @return Builder<WorkshopVariant>
     */
    #[Scope]
    protected function active(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /**
     * @return BelongsTo<Workshop, $this>
     */
    public function workshop(): BelongsTo
    {
        return $this->belongsTo(Workshop::class);
    }
}
