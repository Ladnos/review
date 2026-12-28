<?php

declare(strict_types=1);

interface Command
{
    public function apply(string $text): string;

    public function undo(string $text): string;
}

// Напишите классы Append, Replace и Editor.
