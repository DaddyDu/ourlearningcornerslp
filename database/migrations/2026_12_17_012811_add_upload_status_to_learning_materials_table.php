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
        Schema::table('learning_materials', function (Blueprint $table): void {
            $table->string('upload_status', 32)->default('ready')->after('is_published');
            $table->text('upload_error')->nullable()->after('upload_status');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('learning_materials', function (Blueprint $table): void {
            $table->dropColumn(['upload_status', 'upload_error']);
        });
    }
};
