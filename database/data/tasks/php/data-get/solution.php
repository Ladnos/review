<?php

declare(strict_types=1);

function get(array $data, string $path, mixed $default = null): mixed
{
    $value = $data;
    $segments = explode('.', $path);

    while ($segments !== []) {
        $segment = array_shift($segments);

        if (! is_array($value)) {
            return $default;
        }

        if ($segment === '*') {
            return $segments === []
                ? array_values($value)
                : array_map(
                    fn (mixed $item): mixed => is_array($item) ? get($item, implode('.', $segments), $default) : $default,
                    array_values($value),
                );
        }

        if (! array_key_exists($segment, $value)) {
            return $default;
        }

        $value = $value[$segment];
    }

    return $value;
}
