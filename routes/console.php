<?php

use App\Support\StaticSite;
use Illuminate\Support\Facades\Artisan;

// Нужна база с вопросами: php artisan migrate --seed.
Artisan::command('site:export', function (StaticSite $site) {
    $this->info(sprintf('Выгружено страниц: %d, папка static/public', $site->export(base_path('static/public'))));
})->purpose('Выгрузить страницы сайта для статической версии (GitHub Pages)');
