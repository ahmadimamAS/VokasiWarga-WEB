<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->softDeletes();
        });

        Schema::table('courses', function (Blueprint $table) {
            $table->softDeletes();
        });

        Schema::table('job_listings', function (Blueprint $table) {
            $table->softDeletes();
            $table->text('requirements')->nullable()->after('description');
            $table->string('employment_type', 80)->nullable()->after('requirements');
            $table->unsignedSmallInteger('vacancies')->default(1)->after('employment_type');
            $table->timestamp('application_deadline')->nullable()->after('vacancies');
        });
    }

    public function down(): void
    {
        Schema::table('job_listings', function (Blueprint $table) {
            $table->dropSoftDeletes();
            $table->dropColumn(['requirements', 'employment_type', 'vacancies', 'application_deadline']);
        });

        Schema::table('courses', function (Blueprint $table) {
            $table->dropSoftDeletes();
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropSoftDeletes();
        });
    }
};
