<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $type
 * @property string $title
 * @property string|null $description
 * @property string|null $file_path
 * @property string|null $external_url
 * @property string|null $button_label
 * @property bool $is_published
 * @property int $sort_order
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable([
    'type',
    'title',
    'description',
    'file_path',
    'external_url',
    'button_label',
    'is_published',
    'sort_order',
])]
class FreeResource extends Model
{
    public const TYPE_SEMINAR = 'free_seminar';

    public const TYPE_PRINTABLE = 'free_printable';

    public const TYPE_PROFESSIONAL = 'professional_support';

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'is_published' => true,
        'sort_order' => 0,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_published' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    /**
     * @param  Builder<FreeResource>  $query
     * @return Builder<FreeResource>
     */
    #[Scope]
    protected function published(Builder $query): Builder
    {
        return $query->where('is_published', true);
    }
}
