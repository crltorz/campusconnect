<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('events', function (Blueprint $table): void {
            $table->date('date')->nullable();
            $table->time('time_start')->nullable();
            $table->time('time_end')->nullable();
            $table->string('category', 100)->nullable();
            $table->string('status', 20)->default('upcoming');
            $table->boolean('is_free')->default(true);
            $table->string('contact_email')->nullable();
            $table->date('registration_deadline')->nullable();
        });

        Schema::table('schedules', function (Blueprint $table): void {
            $table->unsignedSmallInteger('units')->default(0);
        });

        Schema::table('chatbot_messages', function (Blueprint $table): void {
            $table->text('message')->nullable();
            $table->text('response')->nullable();
            $table->string('conversation_id', 100)->nullable();
            $table->unsignedInteger('tokens_used')->nullable();
            $table->index(['user_id', 'conversation_id']);
        });
    }

    public function down(): void
    {
        Schema::table('chatbot_messages', function (Blueprint $table): void {
            $table->dropIndex(['user_id', 'conversation_id']);
            $table->dropColumn(['message', 'response', 'conversation_id', 'tokens_used']);
        });

        Schema::table('schedules', function (Blueprint $table): void {
            $table->dropColumn('units');
        });

        Schema::table('events', function (Blueprint $table): void {
            $table->dropColumn([
                'date',
                'time_start',
                'time_end',
                'category',
                'status',
                'is_free',
                'contact_email',
                'registration_deadline',
            ]);
        });
    }
};
