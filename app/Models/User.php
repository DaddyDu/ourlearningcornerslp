<?php

namespace App\Models;

use App\Enums\UserRole;
use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;
use Laravel\Fortify\Contracts\PasskeyUser;
use Laravel\Fortify\PasskeyAuthenticatable;
use Laravel\Fortify\TwoFactorAuthenticatable;

/**
 * @property int $id
 * @property string $name
 * @property string $email
 * @property string|null $phone
 * @property UserRole $role
 * @property array<string, array<string, bool>>|null $admin_permissions
 * @property string $timezone
 * @property Carbon|null $email_verified_at
 * @property string $password
 * @property string|null $two_factor_secret
 * @property string|null $two_factor_recovery_codes
 * @property Carbon|null $two_factor_confirmed_at
 * @property bool $is_locked
 * @property string|null $remember_token
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['name', 'email', 'phone', 'password', 'role', 'admin_permissions', 'timezone', 'is_locked'])]
#[Hidden(['password', 'two_factor_secret', 'two_factor_recovery_codes', 'remember_token'])]
class User extends Authenticatable implements MustVerifyEmail, PasskeyUser
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, PasskeyAuthenticatable, TwoFactorAuthenticatable;

    /**
     * @var list<string>
     */
    public const ADMIN_MODULES = [
        'overview',
        'reviews',
        'workshops',
        'materials',
        'orders',
        'forms',
        'social_links',
        'faqs',
        'parent_access',
        'users',
        'activity_logs',
    ];

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'role' => 'parent',
        'timezone' => 'Asia/Manila',
        'is_locked' => false,
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'role' => UserRole::class,
            'admin_permissions' => 'array',
            'is_locked' => 'boolean',
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'two_factor_confirmed_at' => 'datetime',
        ];
    }

    /**
     * @param  Builder<User>  $query
     * @return Builder<User>
     */
    #[Scope]
    protected function admins(Builder $query): Builder
    {
        return $query->where('role', UserRole::Admin);
    }

    /**
     * @param  Builder<User>  $query
     * @return Builder<User>
     */
    #[Scope]
    protected function parents(Builder $query): Builder
    {
        return $query->where('role', UserRole::Parent);
    }

    public function isAdmin(): bool
    {
        return $this->role === UserRole::Admin;
    }

    public function isSuperAdmin(): bool
    {
        return $this->isAdmin() && $this->admin_permissions === null;
    }

    public function hasAdminPermission(string $module, string $action = 'read'): bool
    {
        if (! $this->isAdmin()) {
            return false;
        }

        if ($this->admin_permissions === null) {
            return true;
        }

        return (bool) ($this->admin_permissions[$module][$action] ?? false);
    }

    /**
     * @return array<string, array{read: bool, write: bool, update: bool, delete: bool}>
     */
    public function resolvedAdminPermissions(): array
    {
        $resolved = [];

        foreach (self::ADMIN_MODULES as $module) {
            $resolved[$module] = [
                'read' => $this->hasAdminPermission($module, 'read'),
                'write' => $this->hasAdminPermission($module, 'write'),
                'update' => $this->hasAdminPermission($module, 'update'),
                'delete' => $this->hasAdminPermission($module, 'delete'),
            ];
        }

        return $resolved;
    }

    /**
     * @return HasMany<ActivityLog, $this>
     */
    public function activityLogs(): HasMany
    {
        return $this->hasMany(ActivityLog::class);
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
     * @return HasMany<SavedResource, $this>
     */
    public function savedResources(): HasMany
    {
        return $this->hasMany(SavedResource::class);
    }

    /**
     * @return BelongsToMany<LearningMaterial, $this>
     */
    public function savedMaterials(): BelongsToMany
    {
        return $this->belongsToMany(LearningMaterial::class, 'saved_resources')->withTimestamps();
    }

    /**
     * @return HasMany<ScreeningResponse, $this>
     */
    public function reviewedScreeningResponses(): HasMany
    {
        return $this->hasMany(ScreeningResponse::class, 'reviewed_by');
    }
}
