<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Question;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\File;

/**
 * Загружает вопросы из database/data/questions/*.php.
 * Можно запускать повторно: вопросы обновляются по ключу, отметки «выучено» сохраняются,
 * а вопросы, удалённые из файлов, удаляются из базы.
 */
class QuestionSeeder extends Seeder
{
    public function run(): void
    {
        $files = collect(File::files(database_path('data/questions')))
            ->filter(fn ($f) => $f->getExtension() === 'php')
            ->sortBy(fn ($f) => $f->getFilename());

        $keptKeys = [];
        $keptSlugs = [];

        foreach ($files->values() as $catIndex => $file) {
            $data = require $file->getPathname();

            $category = Category::updateOrCreate(
                ['slug' => $data['slug']],
                ['name' => $data['name'], 'position' => $catIndex],
            );
            $keptSlugs[] = $category->slug;

            foreach ($data['questions'] as $i => $item) {
                $key = $data['slug'].':'.substr(md5($item['q']), 0, 12);
                $keptKeys[] = $key;

                Question::updateOrCreate(['key' => $key], [
                    'category_id' => $category->id,
                    'question' => trim($item['q']),
                    'answer' => trim($item['a']),
                    'level' => $item['level'] ?? 'middle',
                    'position' => $i,
                ]);
            }
        }

        Question::whereNotIn('key', $keptKeys)->delete();
        Category::whereNotIn('slug', $keptSlugs)->delete();

        $this->command?->info(sprintf('Категорий: %d, вопросов: %d', count($keptSlugs), count($keptKeys)));
    }
}
