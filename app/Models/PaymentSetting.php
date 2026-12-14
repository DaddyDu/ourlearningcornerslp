<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $mode
 * @property string|null $qr_label
 * @property string|null $qr_account_name
 * @property string|null $qr_account_number
 * @property string|null $qr_instructions
 * @property string|null $qr_image_path
 * @property int|null $updated_by
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable([
    'mode',
    'qr_label',
    'qr_account_name',
    'qr_account_number',
    'qr_instructions',
    'qr_image_path',
    'updated_by',
])]
class PaymentSetting extends Model
{
    public const MODE_QR_MANUAL = 'qr_manual';

    public const MODE_GATEWAY = 'gateway';

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'mode' => self::MODE_GATEWAY,
    ];

    public static function current(): self
    {
        return self::query()->first() ?? self::query()->create([
            'mode' => self::MODE_GATEWAY,
        ]);
    }

    public function isQrManual(): bool
    {
        return $this->mode === self::MODE_QR_MANUAL;
    }

    public function isGateway(): bool
    {
        return $this->mode !== self::MODE_QR_MANUAL;
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
