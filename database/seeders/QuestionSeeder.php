<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Question;
use App\Support\QuestionBank;
use Illuminate\Database\Seeder;

/**
 * Загружает вопросы и задания из database/data.
 * Можно запускать повторно: вопросы обновляются по ключу, отметки «выучено» и история ответов сохраняются,
 * а вопросы, удалённые из файлов, удаляются из базы.
 */
class QuestionSeeder extends Seeder
{
    public function run(): void
    {
        $keptKeys = [];
        $keptSlugs = [];

        foreach (QuestionBank::load() as $catIndex => $data) {
            $category = Category::updateOrCreate(
                ['slug' => $data['slug']],
                ['name' => $data['name'], 'position' => $catIndex],
            );
            $keptSlugs[] = $category->slug;

            foreach ($data['questions'] as $i => $item) {
                $keptKeys[] = $item['key'];

                Question::updateOrCreate(['key' => $item['key']], [
                    ...$item,
                    'category_id' => $category->id,
                    'position' => $i,
                ]);
            }
        }

        Question::whereNotIn('key', $keptKeys)->delete();
        Category::whereNotIn('slug', $keptSlugs)->delete();

        $this->command?->info(sprintf('Категорий: %d, вопросов: %d', count($keptSlugs), count($keptKeys)));
    }
}
