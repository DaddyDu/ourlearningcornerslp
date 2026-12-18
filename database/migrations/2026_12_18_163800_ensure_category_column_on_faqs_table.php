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
        if (! Schema::hasColumn('faqs', 'category')) {
            Schema::table('faqs', function (Blueprint $table) {
                $table->string('category')
                    ->default('About Our Learning Corner')
                    ->after('answer');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasColumn('faqs', 'category')) {
            Schema::table('faqs', function (Blueprint $table) {
                $table->dropColumn('category');
            });
        }
    }
};
