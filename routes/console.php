<?php

use App\Support\QuestionBank;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;

// Выгружает вопросы в JSON для статической версии сайта (GitHub Pages). БД не нужна.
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
        ['categories' => $categories, 'questions' => $questions],
        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES,
    ));

    $this->info(sprintf('Выгружено %d вопросов в %s', count($questions), $path));
})->purpose('Выгрузить вопросы в JSON для статической версии');
