<?php

namespace App\Http\Middleware;

use App\Support\Trainer;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /** @var string */
    protected $rootView = 'app';

    /**
     * Содержание страниц не зависит от прогресса, а весь прогресс лежит в study:
     * в статической версии браузер подменяет только это поле.
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        return [
            ...parent::share($request),
            'study' => fn (): array => app(Trainer::class)->marks(),
        ];
    }
}
