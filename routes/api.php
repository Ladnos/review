<?php

use App\Http\Controllers\Api\QuestionController;
use Illuminate\Support\Facades\Route;

Route::get('/questions', [QuestionController::class, 'index']);
Route::patch('/questions/{question}/learned', [QuestionController::class, 'setLearned']);
Route::post('/questions/reset-learned', [QuestionController::class, 'resetLearned']);
