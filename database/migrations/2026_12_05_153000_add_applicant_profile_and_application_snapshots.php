<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('birth_place', 120)->nullable();
            $table->date('date_of_birth')->nullable();
        });

        Schema::table('job_applications', function (Blueprint $table) {
            $table->string('applicant_name', 120)->nullable();
            $table->string('applicant_birth_place', 120)->nullable();
            $table->date('applicant_date_of_birth')->nullable();
            $table->string('applicant_domicile', 160)->nullable();
            $table->string('applicant_primary_skill', 120)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('job_applications', function (Blueprint $table) {
            $table->dropColumn([
                'applicant_name',
                'applicant_birth_place',
                'applicant_date_of_birth',
                'applicant_domicile',
                'applicant_primary_skill',
            ]);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['birth_place', 'date_of_birth']);
        });
    }
};
