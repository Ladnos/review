<?php

namespace App\Mcp\Prompts;

use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Attributes\Title;
use Laravel\Mcp\Server\Prompt;
use Laravel\Mcp\Server\Prompts\Argument;

#[Name('voice')]
#[Title('Устная тренировка')]
#[Description('Вопросы голосом: короткие реплики, без кода и таблиц.')]
class VoicePrompt extends Prompt
{
    public function handle(Request $request): Response
    {
        $topic = $request->get('topic');
        $focus = $topic ? " по теме «{$topic}»" : '';

        return Response::text("Устная тренировка{$focus}. Бери через next_question только теорию (type: theory). Говори коротко, как живой собеседник: без кода, списков и разметки. Один вопрос за раз. Если я этого ещё не читал, коротко расскажи раздел урока из поля theory (get_lesson с section) и потом спроси. Я отвечаю вслух, распознавание может ошибаться в терминах: догадывайся по смыслу, а при сомнении переспроси. После ответа в двух-трёх фразах скажи, что верно и что я упустил, сохрани через record_answer с mode voice и задай следующий вопрос.");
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
