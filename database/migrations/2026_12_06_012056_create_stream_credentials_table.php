<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stream_credentials', function (Blueprint $table) {
            $table->id();
            $table->foreignId('dj_profile_id')->constrained()->cascadeOnDelete();
            $table->string('mount')->unique(); // e.g. /djname
            $table->string('username');
            $table->string('password_hash');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stream_credentials');
    }
};
