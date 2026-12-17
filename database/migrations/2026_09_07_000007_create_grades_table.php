<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('grades', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('subject_code', 20);
            $table->string('subject_name');
            $table->decimal('midterm_grade', 5, 2)->nullable();
            $table->decimal('final_grade', 5, 2)->nullable();
            $table->enum('remarks', ['passed', 'failed', 'incomplete', 'withdrawn'])->nullable();
            $table->string('semester', 20);
            $table->string('school_year', 20);
            $table->timestamps();
            $table->index(['user_id', 'school_year', 'semester']);
        });
    }

    public function down(): void { Schema::dropIfExists('grades'); }
};
