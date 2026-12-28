<?php

declare(strict_types=1);

interface Rule
{
    /** @param array<string, mixed> $context */
    public function isSatisfiedBy(array $context): bool;
}

// Напишите классы Check, AtLeast, AllOf, AnyOf и Not.
