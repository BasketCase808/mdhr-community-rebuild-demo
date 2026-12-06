<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Canonical roles: admin, user, djuser (+ legacy moderator kept valid).
        DB::table('users')->where('role', 'member')->update(['role' => 'user']);
        DB::table('users')->where('role', 'dj')->update(['role' => 'djuser']);

        Schema::table('users', function (Blueprint $table) {
            $table->string('role')->default('user')->change();
        });
    }

    public function down(): void
    {
        DB::table('users')->where('role', 'djuser')->update(['role' => 'dj']);
    }
};
