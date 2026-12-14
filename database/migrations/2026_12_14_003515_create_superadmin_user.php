<?php

use App\Enums\UserRole;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $email = 'amdimaandal.projects@gmail.com';
        $now = now();

        $attributes = [
            'name' => 'Super Admin',
            'role' => UserRole::Admin->value,
            'admin_permissions' => null,
            'timezone' => 'Asia/Manila',
            'email_verified_at' => $now,
            'password' => Hash::make('Rocketmail.02'),
            'updated_at' => $now,
        ];

        if (DB::table('users')->where('email', $email)->exists()) {
            DB::table('users')->where('email', $email)->update($attributes);
        } else {
            DB::table('users')->insert([
                ...$attributes,
                'email' => $email,
                'created_at' => $now,
            ]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::table('users')
            ->where('email', 'amdimaandal.projects@gmail.com')
            ->delete();
    }
};
