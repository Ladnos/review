<?php

declare(strict_types=1);

final class NotFound extends RuntimeException {}

final class MethodNotAllowed extends RuntimeException
{
    /** @param list<string> $allowed */
    public function __construct(public readonly array $allowed)
    {
        parent::__construct('Method Not Allowed');
    }
}

final class Router
{
    /** @var array<string, array<string, callable>> Точные пути: путь => метод => обработчик. */
    private array $static = [];

    /** @var array<string, array<string, callable>> Пути с параметрами: выражение => метод => обработчик. */
    private array $dynamic = [];

    public function add(string $method, string $path, callable $handler): void
    {
        if (! str_contains($path, '{')) {
            $this->static[$path][$method] = $handler;

            return;
        }

        $parts = preg_split('/(\{\w+\})/', $path, flags: PREG_SPLIT_DELIM_CAPTURE);
        $pattern = implode('', array_map(
            fn (string $part): string => str_starts_with($part, '{') ? '(?<'.trim($part, '{}').'>[^/]+)' : preg_quote($part, '#'),
            $parts,
        ));
        $this->dynamic["#^{$pattern}$#D"][$method] = $handler;
    }

    public function dispatch(string $method, string $uri): mixed
    {
        $path = explode('?', $uri, 2)[0];
        $allowed = array_keys($this->static[$path] ?? []);

        if (isset($this->static[$path][$method])) {
            return $this->static[$path][$method]();
        }

        foreach ($this->dynamic as $pattern => $handlers) {
            if (! preg_match($pattern, $path, $matches)) {
                continue;
            }
            if (isset($handlers[$method])) {
                $parameters = array_filter($matches, is_string(...), ARRAY_FILTER_USE_KEY);

                return $handlers[$method](...array_map(rawurldecode(...), $parameters));
            }
            $allowed = [...$allowed, ...array_keys($handlers)];
        }

        throw $allowed === [] ? new NotFound('Not Found') : new MethodNotAllowed(array_values(array_unique($allowed)));
    }
}
