<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('courses', function (Blueprint $table) {
            $table->string('created_by_role', 20)->default('admin');
        });

        Schema::table('job_listings', function (Blueprint $table) {
            $table->string('created_by_role', 20)->default('admin');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->text('deactivation_reason')->nullable();
            $table->timestamp('deactivated_at')->nullable();
        });

        DB::table('courses')->whereNotNull('partner_id')->update(['created_by_role' => 'partner']);
        DB::table('job_listings')->whereNotNull('partner_id')->update(['created_by_role' => 'partner']);
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['deactivation_reason', 'deactivated_at']);
        });

        Schema::table('job_listings', function (Blueprint $table) {
            $table->dropColumn('created_by_role');
        });

        Schema::table('courses', function (Blueprint $table) {
            $table->dropColumn('created_by_role');
        });
    }
};
