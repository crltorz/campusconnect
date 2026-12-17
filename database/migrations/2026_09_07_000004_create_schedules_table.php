<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('schedules', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('subject_code', 20);
            $table->string('subject_name');
            $table->string('day', 20);
            $table->time('time_start');
            $table->time('time_end');
            $table->string('room')->nullable();
            $table->string('semester', 20);
            $table->string('school_year', 20);
            $table->timestamps();
        });
    }

    public function down(): void { Schema::dropIfExists('schedules'); }
};
