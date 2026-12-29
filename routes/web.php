<?php

use App\Http\Controllers\DayController;
use App\Http\Controllers\LessonController;
use App\Http\Controllers\PlanController;
use App\Http\Controllers\ProgressController;
use App\Http\Controllers\QuestionController;
use App\Http\Controllers\TopicController;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

// Все GET-адреса, кроме «/», выгружает для GitHub Pages команда site:export (App\Support\StaticSite).
Route::get('/', [DayController::class, 'today'])->name('today');
Route::get('/plan', PlanController::class)->name('plan');
Route::get('/plan/finished', [DayController::class, 'finished'])->name('plan.finished');
Route::get('/plan/{week}/{day}', [DayController::class, 'show'])->whereNumber(['week', 'day'])->name('days.show');
Route::get('/topics', [TopicController::class, 'index'])->name('topics.index');
Route::get('/topics/{category:slug}', [TopicController::class, 'show'])->name('topics.show');
Route::get('/lessons/{category:slug}/{lesson}', LessonController::class)->name('lessons.show');
Route::get('/questions', [QuestionController::class, 'index'])->name('questions.index');
Route::get('/questions/{category:slug}/{id}', [QuestionController::class, 'theory'])->name('questions.show');
Route::get('/tasks/{category:slug}/{slug}', [QuestionController::class, 'task'])->name('tasks.show');
Route::get('/progress', ProgressController::class)->name('progress');
Route::get('/connect', fn () => Inertia::render('ConnectPage', ['projectPath' => base_path()]))->name('connect');

// Отметки. В статической версии эти же адреса обрабатывает браузер: resources/js/lib/static-client.js.
Route::put('/study/days/{week}/{day}', [DayController::class, 'update'])->whereNumber(['week', 'day'])->name('days.update');
Route::put('/study/questions/{question:key}', [QuestionController::class, 'update'])->where('question', '.*')->name('questions.update');
Route::delete('/study/questions', [QuestionController::class, 'reset'])->name('questions.reset');
