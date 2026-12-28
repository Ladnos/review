<?php

use App\Support\QuestionBank;
use App\Support\StudyPlan;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;

// Выгружает вопросы, задания, план и уроки в JSON для статической версии сайта (GitHub Pages). БД не нужна.
Artisan::command('questions:export {path=static/public/questions.json}', function (string $path) {
    $categories = [];
    $questions = [];

    foreach (QuestionBank::load() as $i => $cat) {
        $categories[] = ['id' => $cat['slug'], 'slug' => $cat['slug'], 'name' => $cat['name']];
        foreach ($cat['questions'] as $q) {
            $questions[] = ['id' => $q['key'], 'category_id' => $cat['slug']] + $q;
        }
    }

    File::ensureDirectoryExists(dirname(base_path($path)));
    File::put(base_path($path), json_encode(
        ['categories' => $categories, 'questions' => $questions, 'plan' => StudyPlan::load(), 'lessons' => StudyPlan::lessons()],
        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES,
    ));

    $this->info(sprintf('Выгружено вопросов и заданий: %d, файл %s', count($questions), $path));
})->purpose('Выгрузить вопросы в JSON для статической версии');
