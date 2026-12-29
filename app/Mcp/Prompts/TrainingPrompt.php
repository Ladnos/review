<?php

namespace App\Mcp\Prompts;

use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Attributes\Title;
use Laravel\Mcp\Server\Prompt;
use Laravel\Mcp\Server\Prompts\Argument;

#[Name('training')]
#[Title('Начать занятие')]
#[Description('Обычное занятие по плану: повторение, новые вопросы, разбор.')]
class TrainingPrompt extends Prompt
{
    public function handle(Request $request): Response
    {
        $topic = $request->get('topic');
        $focus = $topic ? "Сегодня только тема «{$topic}»." : 'Вопросы бери по урокам, которые я уже прошёл.';

        return Response::text("Проведи со мной занятие. Начни с get_today и коротко скажи, что в плане. {$focus} Сначала теория: если урок дня я ещё не читал, дай мне его прочитать. Задавай вопросы по одному через next_question, называй урок и раздел, где это объяснено, жди мой ответ, разбирай его и сохраняй через record_answer. Продолжай, пока я не скажу «стоп», в конце подведи итог: что получилось и что повторить.");
    }

    /**
     * @return array<int, Argument>
     */
    public function arguments(): array
    {
        return [
            new Argument(name: 'topic', description: 'Тема: bug-hunt, php, oop, patterns, laravel, symfony, yii, db, python, python-web, go, go-web, rabbitmq, websockets, vue-js, react-node, http, security, architecture, devops, ai-agents, terms, algorithms, testing, interview.'),
        ];
    }
}
