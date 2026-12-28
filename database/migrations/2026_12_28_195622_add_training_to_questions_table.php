<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('questions', function (Blueprint $table) {
            $table->string('type')->default('theory'); // theory | code | review | design
            $table->string('title')->nullable();
            $table->unsignedInteger('minutes')->nullable();
            $table->string('source')->nullable();
            $table->json('origin')->nullable();
            $table->json('hints')->nullable();
            $table->json('rubric')->nullable();
            $table->json('files')->nullable();
            $table->string('run')->nullable();
            // Интервальное повторение: номер интервала и дата следующего показа.
            $table->unsignedTinyInteger('box')->default(0);
            $table->timestamp('due_at')->nullable()->index();
            // Замечание к ответу: «здесь может быть ошибка».
            $table->text('flag')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('questions', function (Blueprint $table) {
            $table->dropIndex(['due_at']);
            $table->dropColumn(['type', 'title', 'minutes', 'source', 'origin', 'hints', 'rubric', 'files', 'run', 'box', 'due_at', 'flag']);
        });
    }
};
