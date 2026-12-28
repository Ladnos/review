<?php

declare(strict_types=1);

function isBalanced(string $text): bool
{
    $pairs = [')' => '(', ']' => '[', '}' => '{'];
    $stack = [];

    foreach (str_split($text) as $char) {
        if (in_array($char, $pairs, true)) {
            $stack[] = $char;
        } elseif (isset($pairs[$char]) && array_pop($stack) !== $pairs[$char]) {
            return false;
        }
    }

    return $stack === [];
}
