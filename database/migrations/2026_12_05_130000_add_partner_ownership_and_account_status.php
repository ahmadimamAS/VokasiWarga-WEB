<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('is_active')->default(true);
            $table->boolean('is_verified')->default(false);
        });

        Schema::table('courses', function (Blueprint $table) {
            $table->foreignId('partner_id')->nullable()->after('id')->constrained('users')->nullOnDelete();
            $table->string('thumbnail_path')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('courses', function (Blueprint $table) {
            $table->dropConstrainedForeignId('partner_id');
            $table->dropColumn('thumbnail_path');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['is_active', 'is_verified']);
        });
    }
};
