<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('schedules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('dj_profile_id')->nullable()->constrained()->nullOnDelete();
            $table->string('show_title');
            $table->unsignedTinyInteger('day_of_week')->default(0); // 0=Sunday
            $table->time('start_time');
            $table->time('end_time');
            $table->date('specific_date')->nullable();
            $table->boolean('is_autodj')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('schedules');
    }
};
