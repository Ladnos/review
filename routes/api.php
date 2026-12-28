<?php

use App\Http\Controllers\Api\QuestionController;
use App\Http\Controllers\Api\StudyController;
use Illuminate\Support\Facades\Route;

Route::get('/questions', [QuestionController::class, 'index']);
Route::patch('/questions/{question}/learned', [QuestionController::class, 'setLearned']);
Route::post('/questions/reset-learned', [QuestionController::class, 'resetLearned']);
Route::get('/study', [StudyController::class, 'index']);
Route::put('/study/days/{week}/{day}', [StudyController::class, 'markDay'])->whereNumber(['week', 'day']);
