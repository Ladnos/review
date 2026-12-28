<script setup>
import { computed, ref } from 'vue';
import { renderMarkdown } from '../markdown';

/** Условие задания, подсказки по одной и файлы. Ответ здесь не показывается. */
const props = defineProps({ question: Object });
const shownHints = ref(0);
const html = computed(() => renderMarkdown(props.question.question));
</script>

<template>
    <div class="space-y-4">
        <div class="answer text-[15px]" v-html="html" />

        <ol v-if="shownHints" class="space-y-2">
            <li
                v-for="(hint, i) in question.hints.slice(0, shownHints)"
                :key="i"
                class="answer rounded-lg bg-amber-50 px-3 py-2 text-sm dark:bg-amber-950/40"
                v-html="renderMarkdown(hint)"
            />
        </ol>
        <button
            v-if="shownHints < question.hints.length"
            type="button"
            class="text-sm text-indigo-600 hover:underline dark:text-indigo-400"
            @click="shownHints++"
        >
            Подсказка {{ shownHints + 1 }} из {{ question.hints.length }}
        </button>

        <details v-for="file in question.files" :key="file.name" class="rounded-lg border border-slate-200 dark:border-slate-800">
            <summary class="cursor-pointer px-3 py-2 text-sm">
                {{ file.title }} <span class="font-mono text-xs text-slate-500 dark:text-slate-400">{{ file.name }}</span>
            </summary>
            <div class="answer px-3 pb-3"><pre><code>{{ file.code }}</code></pre></div>
        </details>
        <p v-if="question.run" class="text-sm text-slate-600 dark:text-slate-400">
            Запуск: <code class="font-mono text-xs">{{ question.run }}</code>
        </p>
    </div>
</template>
