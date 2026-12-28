<?php

declare(strict_types=1);

use PHPUnit\Framework\TestCase;

require_once __DIR__.'/solution.php';

final class SolutionTest extends TestCase
{
    public function test_undo_and_redo(): void
    {
        $editor = new Editor('кот');
        $editor->run(new Append(' и кот'));
        $editor->run(new Replace('кот', 'пёс'));
        $this->assertSame('пёс и пёс', $editor->text());

        $editor->undo();
        $this->assertSame('кот и кот', $editor->text());
        $editor->undo();
        $this->assertSame('кот', $editor->text());
        $editor->redo();
        $editor->redo();
        $this->assertSame('пёс и пёс', $editor->text());
    }

    public function test_replace_restores_the_exact_text(): void
    {
        $editor = new Editor('кот и пёс');
        $editor->run(new Replace('кот', 'пёс'));
        $editor->undo();

        $this->assertSame('кот и пёс', $editor->text());
    }

    public function test_new_command_clears_redo(): void
    {
        $editor = new Editor('а');
        $editor->run(new Append('б'));
        $editor->undo();
        $editor->run(new Append('в'));
        $editor->redo();

        $this->assertSame('ав', $editor->text());
    }

    public function test_nothing_to_undo_or_redo(): void
    {
        $editor = new Editor('а');
        $editor->undo();
        $editor->redo();

        $this->assertSame('а', $editor->text());
    }
}
