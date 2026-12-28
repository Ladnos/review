<script setup>
import { computed, ref } from 'vue';
import { isStatic } from '../api';
import { TRAINER_PROMPT } from '../questions';
import CopyButton from './CopyButton.vue';

const props = defineProps({ projectPath: String });

const INSTALL = 'git clone https://github.com/Ladnos/review.git\ncd review\ncomposer setup\nphp artisan serve';

const path = computed(() => props.projectPath ?? '/полный/путь/к/review');
const artisan = computed(() => `${path.value}/artisan`);
const json = computed(() => JSON.stringify(
    { mcpServers: { trainer: { command: 'php', args: [artisan.value, 'mcp:start', 'trainer'] } } }, null, 4,
));

const agents = computed(() => [
    {
        name: 'Claude Code',
        steps: 'Запустите агента в папке проекта и разрешите сервер trainer: он уже описан в .mcp.json. Готовый сценарий занятия — команда /mcp__trainer__training.',
        code: `cd "${path.value}"\nclaude`,
    },
    {
        name: 'Claude Desktop',
        steps: 'Settings → Developer → Edit Config. Добавьте сервер и перезапустите приложение.',
        code: json.value,
    },
    {
        name: 'Codex',
        steps: 'Выполните команду один раз, затем запустите codex.',
        code: `codex mcp add trainer -- php "${artisan.value}" mcp:start trainer`,
    },
    {
        name: 'Cursor',
        steps: 'Откройте папку проекта: сервер уже описан в .cursor/mcp.json. Включите trainer в настройках MCP.',
    },
    {
        name: 'VS Code',
        steps: 'Откройте папку проекта, запустите сервер trainer из .mcp.json, подтвердите доверие и включите режим агента в чате Copilot.',
    },
    {
        name: 'Gemini CLI',
        steps: 'Запустите агента в папке проекта и подтвердите, что доверяете ей: сервер уже описан в .gemini/settings.json. Готовый сценарий занятия — команда /training.',
        code: `cd "${path.value}"\ngemini`,
    },
    {
        name: 'Другой',
        steps: 'Подойдёт любой агент, который умеет запускать локальные MCP-серверы (stdio). Добавьте такую настройку в его файл.',
        code: json.value,
    },
]);

const selected = ref('Claude Code');
const agent = computed(() => agents.value.find((a) => a.name === selected.value));
</script>

<template>
    <div class="mx-auto max-w-3xl px-4 py-6 sm:px-6">
        <h1 class="text-2xl font-semibold">Подключить своего агента</h1>
        <p class="mt-2 text-slate-600 dark:text-slate-300">
            Агент задаёт вопросы, проверяет ответы, ставит оценку и назначает повторение. Тренажёр работает на вашем компьютере,
            прогресс у каждого свой.
        </p>

        <section class="mt-8">
            <h2 class="text-lg font-semibold">1. Установите тренажёр</h2>
            <p v-if="!isStatic" class="mt-2">Уже сделано: вы открыли его на этом компьютере. Команды ниже — для тех, с кем вы делитесь.</p>
            <p v-else class="mt-2">Нужны PHP 8.3+ с SQLite, Composer и Node.js.</p>
            <pre class="code-block mt-3">{{ INSTALL }}</pre>
            <CopyButton class="mt-3" :text="INSTALL" label="Скопировать команды" />
        </section>

        <section class="mt-8">
            <h2 class="text-lg font-semibold">2. Подключите агента</h2>
            <div class="mt-3 flex flex-wrap gap-2" role="group" aria-label="Агент">
                <button
                    v-for="a in agents"
                    :key="a.name"
                    type="button"
                    class="rounded-lg border px-3 py-1.5 text-sm"
                    :class="a.name === selected
                        ? 'border-indigo-600 bg-indigo-50 font-medium text-indigo-700 dark:border-indigo-400 dark:bg-indigo-950 dark:text-indigo-300'
                        : 'border-slate-300 hover:bg-slate-100 dark:border-slate-700 dark:hover:bg-slate-800'"
                    :aria-pressed="a.name === selected"
                    @click="selected = a.name"
                >{{ a.name }}</button>
            </div>
            <p class="mt-4">{{ agent.steps }}</p>
            <template v-if="agent.code">
                <pre class="code-block mt-3">{{ agent.code }}</pre>
                <CopyButton class="mt-3" :text="agent.code" label="Скопировать настройку" />
            </template>
        </section>

        <section class="mt-8">
            <h2 class="text-lg font-semibold">3. Начните занятие</h2>
            <p class="mt-2">Отправьте агенту этот текст.</p>
            <pre class="code-block mt-3 whitespace-pre-wrap">{{ TRAINER_PROMPT }}</pre>
            <CopyButton class="mt-3" :text="TRAINER_PROMPT" label="Скопировать запрос" />
        </section>

        <section class="mt-8">
            <h2 class="text-lg font-semibold">Без установки</h2>
            <p class="mt-2">
                В онлайн-версии нажмите «Скопировать для AI-чата» у любого вопроса и вставьте текст в ChatGPT, Claude, Gemini или другой чат.
                Он спросит и проверит вас, но оценка в тренажёр не попадёт.
            </p>
        </section>
    </div>
</template>
