<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('schedule_reminders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('schedule_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('minutes_before')->default(15);
            // ISO datetime (station tz) of the occurrence we last notified for — dedupe key.
            $table->string('notified_for')->nullable();
            $table->timestamps();

            $table->unique(['user_id', 'schedule_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('schedule_reminders');
    }
};
