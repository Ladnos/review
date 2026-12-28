<?php

declare(strict_types=1);

final class Container
{
    /** @var array<string, array{concrete: string|Closure, shared: bool}> */
    private array $bindings = [];

    /** @var array<string, object> */
    private array $instances = [];

    /** @var array<string, true> */
    private array $resolving = [];

    public function bind(string $id, string|Closure $concrete): void
    {
        $this->bindings[$id] = ['concrete' => $concrete, 'shared' => false];
        unset($this->instances[$id]);
    }

    public function singleton(string $id, string|Closure $concrete): void
    {
        $this->bindings[$id] = ['concrete' => $concrete, 'shared' => true];
        unset($this->instances[$id]);
    }

    public function get(string $id): object
    {
        if (isset($this->instances[$id])) {
            return $this->instances[$id];
        }
        if (isset($this->resolving[$id])) {
            throw new RuntimeException('Циклическая зависимость: '.implode(' -> ', [...array_keys($this->resolving), $id]));
        }

        $this->resolving[$id] = true;
        try {
            $object = $this->make($id);
        } finally {
            unset($this->resolving[$id]);
        }

        if ($this->bindings[$id]['shared'] ?? false) {
            $this->instances[$id] = $object;
        }

        return $object;
    }

    private function make(string $id): object
    {
        $concrete = $this->bindings[$id]['concrete'] ?? $id;

        if ($concrete instanceof Closure) {
            return $concrete($this);
        }

        return $concrete === $id ? $this->build($id) : $this->get($concrete);
    }

    private function build(string $class): object
    {
        if (! class_exists($class)) {
            throw new RuntimeException("Нет привязки для {$class}");
        }

        $reflection = new ReflectionClass($class);
        if (! $reflection->isInstantiable()) {
            throw new RuntimeException("Нельзя создать {$class}");
        }

        $arguments = array_map(
            fn (ReflectionParameter $parameter): mixed => $this->resolveParameter($parameter, $class),
            $reflection->getConstructor()?->getParameters() ?? [],
        );

        return $reflection->newInstanceArgs($arguments);
    }

    private function resolveParameter(ReflectionParameter $parameter, string $class): mixed
    {
        $type = $parameter->getType();

        if ($type instanceof ReflectionNamedType && ! $type->isBuiltin()) {
            return $this->get($type->getName());
        }
        if ($parameter->isDefaultValueAvailable()) {
            return $parameter->getDefaultValue();
        }

        throw new RuntimeException("Не знаю, что подставить в \${$parameter->getName()} класса {$class}");
    }
}
