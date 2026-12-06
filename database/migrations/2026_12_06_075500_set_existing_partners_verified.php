<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('users')
            ->where('role', 'partner')
            ->update(['is_verified' => true]);
    }

    public function down(): void
    {
    }
};
