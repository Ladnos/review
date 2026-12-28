<?php

declare(strict_types=1);

interface Rule
{
    /** @param array<string, mixed> $context */
    public function isSatisfiedBy(array $context): bool;
}

final readonly class Check implements Rule
{
    public function __construct(private string $key, private mixed $expected) {}

    public function isSatisfiedBy(array $context): bool
    {
        return array_key_exists($this->key, $context) && $context[$this->key] === $this->expected;
    }
}

final readonly class AtLeast implements Rule
{
    public function __construct(private string $key, private int $min) {}

    public function isSatisfiedBy(array $context): bool
    {
        return isset($context[$this->key]) && $context[$this->key] >= $this->min;
    }
}

final readonly class AllOf implements Rule
{
    /** @var array<Rule> */
    private array $rules;

    public function __construct(Rule ...$rules)
    {
        $this->rules = $rules;
    }

    public function isSatisfiedBy(array $context): bool
    {
        foreach ($this->rules as $rule) {
            if (! $rule->isSatisfiedBy($context)) {
                return false;
            }
        }

        return true;
    }
}

final readonly class AnyOf implements Rule
{
    /** @var array<Rule> */
    private array $rules;

    public function __construct(Rule ...$rules)
    {
        $this->rules = $rules;
    }

    public function isSatisfiedBy(array $context): bool
    {
        foreach ($this->rules as $rule) {
            if ($rule->isSatisfiedBy($context)) {
                return true;
            }
        }

        return false;
    }
}

final readonly class Not implements Rule
{
    public function __construct(private Rule $rule) {}

    public function isSatisfiedBy(array $context): bool
    {
        return ! $this->rule->isSatisfiedBy($context);
    }
}
