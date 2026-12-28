<?php

declare(strict_types=1);

interface Command
{
    public function apply(string $text): string;

    public function undo(string $text): string;
}

final readonly class Append implements Command
{
    public function __construct(private string $suffix) {}

    public function apply(string $text): string
    {
        return $text.$this->suffix;
    }

    public function undo(string $text): string
    {
        return substr($text, 0, strlen($text) - strlen($this->suffix));
    }
}

final class Replace implements Command
{
    private string $before = '';

    public function __construct(private readonly string $search, private readonly string $replacement) {}

    public function apply(string $text): string
    {
        $this->before = $text;

        return str_replace($this->search, $this->replacement, $text);
    }

    public function undo(string $text): string
    {
        return $this->before;
    }
}

final class Editor
{
    /** @var list<Command> */
    private array $done = [];

    /** @var list<Command> */
    private array $undone = [];

    public function __construct(private string $text = '') {}

    public function run(Command $command): void
    {
        $this->text = $command->apply($this->text);
        $this->done[] = $command;
        $this->undone = [];
    }

    public function undo(): void
    {
        $command = array_pop($this->done);
        if ($command !== null) {
            $this->text = $command->undo($this->text);
            $this->undone[] = $command;
        }
    }

    public function redo(): void
    {
        $command = array_pop($this->undone);
        if ($command !== null) {
            $this->text = $command->apply($this->text);
            $this->done[] = $command;
        }
    }

    public function text(): string
    {
        return $this->text;
    }
}
