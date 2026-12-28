<?php

namespace App\Mcp\Prompts;

use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Attributes\Title;
use Laravel\Mcp\Server\Prompt;
use Laravel\Mcp\Server\Prompts\Argument;

#[Name('mock_interview')]
#[Title('Мок-собеседование')]
#[Description('Репетиция собеседования: без подсказок до конца, затем разбор.')]
class MockInterviewPrompt extends Prompt
{
    public function handle(Request $request): Response
    {
        $topic = $request->get('topic') ?: 'fullstack: в первую очередь PHP и Laravel, затем SQL, Vue, Python, Go';
        $minutes = $request->get('minutes') ?: '45';

        return Response::text("Проведи мок-собеседование на middle, {$minutes} минут, направление: {$topic}. Сначала посмотри get_progress и сделай упор на слабые темы. План: рассказ о себе, пять вопросов по теории, код-ревью или задача (next_question с type review или code), вопрос на рост нагрузки, мои вопросы. Во время собеседования не подсказывай и не оценивай вслух, но задавай уточняющие вопросы. В конце разбери каждый ответ, сохрани их через record_answer и дай честный вывод: взяли бы меня или нет, и какие три темы подтянуть первыми.");
    }

    /**
     * @return array<int, Argument>
     */
    public function arguments(): array
    {
        return [
            new Argument(name: 'topic', description: 'Тема: bug-hunt, php, oop, patterns, laravel, symfony, yii, db, python, python-web, go, go-web, rabbitmq, websockets, vue-js, react-node, http, security, architecture, devops, ai-agents, terms, algorithms, testing, interview.'),
            new Argument(name: 'minutes', description: 'Сколько минут, по умолчанию 45.'),
        ];
    }
}
