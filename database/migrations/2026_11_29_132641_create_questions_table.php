<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('questions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')->constrained()->cascadeOnDelete();
            // Стабильный ключ вопроса из файлов с данными: по нему сидер обновляет вопрос,
            // не теряя отметку «выучено».
            $table->string('key')->unique();
            $table->text('question');
            $table->text('answer');
            $table->string('level')->default('middle'); // junior | middle | senior
            $table->unsignedInteger('position')->default(0);
            $table->timestamp('learned_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('questions');
    }
};
