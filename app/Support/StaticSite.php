<?php

namespace App\Support;

use App\Http\Middleware\HandleInertiaRequests;
use App\Models\Category;
use App\Models\Question;
use Illuminate\Contracts\Http\Kernel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use RuntimeException;

/**
 * Выгружает страницы сайта для GitHub Pages: ответ Inertia на каждый адрес сохраняется в <адрес>/page.json.
 * Личные данные (отметки, ответы, путь к проекту) в выгрузку не попадают.
 */
class StaticSite
{
    public function __construct(private Kernel $kernel) {}

    /** @return int Сколько страниц записано. */
    public function export(string $directory): int
    {
        config(['session.driver' => 'array']);
        File::deleteDirectory($directory);

        $paths = $this->paths();
        foreach ($paths as $path) {
            File::ensureDirectoryExists($directory.$path);
            File::put("{$directory}{$path}/page.json", json_encode($this->page($path), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR));
        }

        return count($paths);
    }

    /** @return list<string> */
    public function paths(): array
    {
        return [
            '/plan', '/plan/finished', '/topics', '/questions', '/progress', '/connect',
            ...array_map(fn (array $day): string => "/plan/{$day['week']}/{$day['day']}", StudyPlan::days()),
            ...array_map(fn (array $lesson): string => "/lessons/{$lesson['slug']}", StudyPlan::lessons()),
            ...Category::pluck('slug')->map(fn (string $slug): string => "/topics/{$slug}"),
            ...Question::pluck('key')->map(fn (string $key): string => str_starts_with($key, 'task:')
                ? '/tasks/'.substr($key, 5)
                : '/questions/'.str_replace(':', '/', $key)),
        ];
    }

    /** @return array<string, mixed> */
    private function page(string $path): array
    {
        $request = Request::create($path);
        $request->headers->add([
            'X-Inertia' => 'true',
            'X-Inertia-Version' => (string) app(HandleInertiaRequests::class)->version($request),
        ]);

        $response = $this->kernel->handle($request);
        if ($response->getStatusCode() !== 200) {
            throw new RuntimeException("Страница {$path} ответила кодом {$response->getStatusCode()}");
        }

        $page = json_decode($response->getContent(), true, flags: JSON_THROW_ON_ERROR);
        $page['version'] = null;
        unset($page['props']['study']);
        foreach (['progress', 'projectPath'] as $private) {
            if (array_key_exists($private, $page['props'])) {
                $page['props'][$private] = null;
            }
        }

        return $page;
    }
}
