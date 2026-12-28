<?php

namespace App\Mcp\Prompts;

use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Attributes\Title;
use Laravel\Mcp\Server\Prompt;
use Laravel\Mcp\Server\Prompts\Argument;

#[Name('bug_hunt')]
#[Title('Собеседование: поиск ошибок')]
#[Description('30 минут в формате лайвкодинга: вопросы, устный аудит кода, правка, вопросы про нагрузку и вердикт.')]
class BugHuntPrompt extends Prompt
{
    public function handle(Request $request): Response
    {
        $case = $request->get('case');
        $choice = $case ? "Возьми кейс «{$case}» через find_questions." : 'Возьми через find_questions (topic: bug-hunt, type: review) кейс на 30 минут, который я ещё не решал.';

        return Response::text(<<<TEXT
            Проведи собеседование на поиск ошибок в коде, 30 минут. {$choice} Ты интервьюер, говори коротко.

            1. Контекст, 3 минуты. Опиши задачу, покажи код целиком и спроси, есть ли вопросы. Отвечай на них по ключу. Не задал ни одного — напомни один раз.
            2. Аудит, 7 минут. Я называю проблемы вслух. Не подтверждай и не перечисляй за меня. Если я застрял, дай один наводящий вопрос из hints, а не ответ.
            3. Правка бэкенда, 7 минут, затем фронтенда, 6 минут. Скажи, что должно измениться, а не как. Точный синтаксис не важен. Задай один каверзный вопрос по моему коду.
            4. Нагрузка и сбои, 5 минут. Два вопроса «а если…», на слабый ответ — уточнение.
            5. Вердикт. Пройди по rubric: что найдено сам, что после подсказки, что пропущено. Итог: ниже middle, слабый middle, уверенный middle или сильный middle. Middle — это почти все критичные пункты без подсказок, рабочая правка и ответ хотя бы на один вопрос про нагрузку. Объясни пропущенное и сохрани результат через record_answer.
            TEXT);
    }

    /**
     * @return array<int, Argument>
     */
    public function arguments(): array
    {
        return [
            new Argument(name: 'case', description: 'Название кейса, например «Кошелёк». По умолчанию — любой нерешённый.'),
        ];
    }
}
