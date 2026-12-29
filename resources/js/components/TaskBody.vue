<script setup>
import { computed, ref } from 'vue';
import { highlight, renderMarkdown } from '../lib/markdown';

/** Условие задания, подсказки по одной и файлы. Ответ здесь не показывается. */
const props = defineProps({ question: { type: Object, required: true } });
const shownHints = ref(0);
const html = computed(() => renderMarkdown(props.question.question));
const LANGUAGES = { py: 'python', mjs: 'javascript' };
const code = (file) => {
    const extension = file.name.split('.').pop();
    return highlight(file.code, LANGUAGES[extension] ?? extension);
};
</script>

<template>
    <div class="space-y-5">
        <div class="prose" v-html="html" />

        <ol v-if="shownHints" class="space-y-2">
            <li v-for="(hint, i) in question.hints.slice(0, shownHints)" :key="i" class="prose rounded-md bg-note px-4 py-3 text-[15px]" v-html="renderMarkdown(hint)" />
        </ol>
        <button v-if="shownHints < question.hints?.length" type="button" class="link min-h-11 text-[15px]" @click="shownHints++">
            Показать подсказку {{ shownHints + 1 }} из {{ question.hints.length }}
        </button>

        <div v-if="question.files?.length" class="divide-y divide-line border-y border-line">
            <details v-for="file in question.files" :key="file.name">
                <summary class="py-3 text-[15px] font-medium">{{ file.title }}, <code class="font-mono text-sm font-normal text-muted">{{ file.name }}</code></summary>
                <pre class="board mb-4" tabindex="0"><code v-html="code(file)" /></pre>
            </details>
        </div>
        <p v-if="question.run" class="text-[15px]">Запуск: <code class="rounded-xs bg-code px-1.5 py-0.5 font-mono text-sm">{{ question.run }}</code></p>
    </div>
</template>
