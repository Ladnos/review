<script setup>
import { Head } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import CopyButton from '../components/CopyButton.vue';
import { TRAINER_PROMPT } from '../lib/questions';
import { isStatic } from '../lib/site';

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
        steps: 'Запустите агента в папке проекта и разрешите сервер trainer: он уже описан в .mcp.json. Готовый сценарий занятия это команда /mcp__trainer__training.',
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
        steps: 'Запустите агента в папке проекта и подтвердите, что доверяете ей: сервер уже описан в .gemini/settings.json. Готовый сценарий занятия это команда /training.',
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
    <Head title="Подключить агента" />
    <div class="mx-auto w-full max-w-3xl px-4 py-8 sm:px-6 sm:py-10">
        <h1 class="page-title">Подключить своего агента</h1>
        <p class="mt-3 max-w-[65ch] text-lg">
            Агент задаёт вопросы, проверяет ответы, ставит оценку и назначает повторение. Тренажёр работает на вашем компьютере, прогресс у каждого свой.
        </p>

        <ol class="sheet mt-8 divide-y divide-line px-5 sm:px-7">
            <li class="py-7">
                <h2 class="text-xl font-bold">1. Установите тренажёр</h2>
                <p v-if="!isStatic" class="mt-2">Уже сделано: вы открыли его на этом компьютере. Команды нужны тем, с кем вы делитесь.</p>
                <p v-else class="mt-2">Нужны PHP 8.3+ с SQLite, Composer и Node.js.</p>
                <pre class="board mt-4" tabindex="0">{{ INSTALL }}</pre>
                <CopyButton class="mt-3" :text="INSTALL" label="Скопировать команды" />
            </li>

            <li class="py-7">
                <h2 class="text-xl font-bold">2. Подключите агента</h2>
                <div class="mt-4 flex flex-wrap gap-2" role="group" aria-label="Агент">
                    <button
                        v-for="a in agents"
                        :key="a.name"
                        type="button"
                        class="min-h-11 rounded-md border px-4 text-[15px]"
                        :class="a.name === selected ? 'border-accent bg-accent font-semibold text-on-accent' : 'border-line-strong hover:border-ink'"
                        :aria-pressed="a.name === selected"
                        @click="selected = a.name"
                    >{{ a.name }}</button>
                </div>
                <p class="mt-4">{{ agent.steps }}</p>
                <template v-if="agent.code">
                    <pre class="board mt-4" tabindex="0">{{ agent.code }}</pre>
                    <CopyButton class="mt-3" :text="agent.code" label="Скопировать настройку" />
                </template>
            </li>

            <li class="py-7">
                <h2 class="text-xl font-bold">3. Начните занятие</h2>
                <p class="mt-2">Отправьте агенту этот текст.</p>
                <pre class="board mt-4 whitespace-pre-wrap">{{ TRAINER_PROMPT }}</pre>
                <CopyButton class="mt-3" :text="TRAINER_PROMPT" label="Скопировать запрос" />
            </li>
        </ol>

        <h2 class="mt-9 text-xl font-bold">Без установки</h2>
        <p class="mt-2 max-w-[65ch]">
            Нажмите «Скопировать для AI-чата» у любого вопроса и вставьте текст в ChatGPT, Claude, Gemini или другой чат.
            Он спросит и проверит вас, но оценка в тренажёр не попадёт.
        </p>
    </div>
</template>
