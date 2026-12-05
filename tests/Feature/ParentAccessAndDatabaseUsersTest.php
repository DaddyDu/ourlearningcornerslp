<?php

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

test('super admin can dump and reset non-admin users while preserving admins', function () {
    $superAdmin = User::factory()->admin()->create([
        'email' => 'super@example.com',
        'admin_permissions' => null,
    ]);

    $coAdmin = User::factory()->admin()->create([
        'email' => 'coadmin@example.com',
        'admin_permissions' => [
            'overview' => ['read' => true, 'write' => false, 'update' => false, 'delete' => false],
        ],
    ]);

    $parentA = User::factory()->create(['role' => UserRole::Parent, 'email' => 'parent1@example.com']);
    $parentB = User::factory()->create(['role' => UserRole::Parent, 'email' => 'parent2@example.com']);

    $dumpResponse = $this->actingAs($superAdmin)
        ->post(route('admin.database.dump'), [
            'tables' => ['parent_users'],
        ]);

    $dumpResponse->assertOk();
    $json = json_decode($dumpResponse->streamedContent(), true, 512, JSON_THROW_ON_ERROR);
    $dumpedEmails = collect($json['tables']['users_non_admin'] ?? [])->pluck('email')->all();

    expect($dumpedEmails)->toContain('parent1@example.com', 'parent2@example.com')
        ->not->toContain('super@example.com', 'coadmin@example.com');

    $this->actingAs($superAdmin)
        ->post(route('admin.database.truncate'), [
            'tables' => ['parent_users'],
        ])
        ->assertRedirect();

    expect(User::query()->whereKey($parentA->id)->exists())->toBeFalse()
        ->and(User::query()->whereKey($parentB->id)->exists())->toBeFalse()
        ->and(User::query()->whereKey($superAdmin->id)->exists())->toBeTrue()
        ->and(User::query()->whereKey($coAdmin->id)->exists())->toBeTrue();
});

test('co-admin with parent_access permission can reset a parent password but not an admin password', function () {
    $coAdmin = User::factory()->admin()->create([
        'admin_permissions' => [
            'overview' => ['read' => true, 'write' => false, 'update' => false, 'delete' => false],
            'parent_access' => ['read' => true, 'write' => false, 'update' => true, 'delete' => false],
        ],
    ]);

    $otherAdmin = User::factory()->admin()->create();
    $parent = User::factory()->create(['role' => UserRole::Parent]);

    $this->actingAs($coAdmin)
        ->post(route('admin.parent-access.reset-password', $parent), [
            'password' => 'NewParentPass123!',
            'password_confirmation' => 'NewParentPass123!',
        ])
        ->assertRedirect();

    expect(Hash::check('NewParentPass123!', $parent->fresh()->password))->toBeTrue();

    // Cannot reset an admin's password from Parent Access
    $this->actingAs($coAdmin)
        ->post(route('admin.parent-access.reset-password', $otherAdmin), [
            'password' => 'HackedPass123!',
            'password_confirmation' => 'HackedPass123!',
        ])
        ->assertForbidden();
});

test('co-admin without parent_access update permission cannot reset parent password', function () {
    $coAdmin = User::factory()->admin()->create([
        'admin_permissions' => [
            'overview' => ['read' => true, 'write' => false, 'update' => false, 'delete' => false],
            'parent_access' => ['read' => true, 'write' => false, 'update' => false, 'delete' => false],
        ],
    ]);

    $parent = User::factory()->create(['role' => UserRole::Parent]);

    $this->actingAs($coAdmin)
        ->post(route('admin.parent-access.reset-password', $parent), [
            'password' => 'NewParentPass123!',
            'password_confirmation' => 'NewParentPass123!',
        ])
        ->assertForbidden();
});
