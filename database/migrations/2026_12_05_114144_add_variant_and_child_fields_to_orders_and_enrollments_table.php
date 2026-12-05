<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->foreignId('workshop_variant_id')->nullable()->after('workshop_id')->constrained('workshop_variants')->nullOnDelete();
            $table->string('child_name')->nullable()->after('user_id');
            $table->string('child_age', 100)->nullable()->after('child_name');
        });

        Schema::table('enrollments', function (Blueprint $table) {
            $table->foreignId('workshop_variant_id')->nullable()->after('workshop_id')->constrained('workshop_variants')->nullOnDelete();
            $table->string('child_name')->nullable()->after('user_id');
            $table->string('child_age', 100)->nullable()->after('child_name');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('enrollments', function (Blueprint $table) {
            $table->dropConstrainedForeignId('workshop_variant_id');
            $table->dropColumn(['child_name', 'child_age']);
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->dropConstrainedForeignId('workshop_variant_id');
            $table->dropColumn(['child_name', 'child_age']);
        });
    }
};
