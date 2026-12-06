<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('chat_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('guest_nickname', 40)->nullable();
            $table->string('session_hash', 64)->nullable()->index();
            $table->string('ip_hash', 64)->nullable()->index();
            $table->text('body');
            $table->string('type')->default('chat'); // chat, track_request, system
            $table->boolean('is_pinned')->default(false);
            $table->timestamps();

            $table->index(['created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('chat_messages');
    }
};
