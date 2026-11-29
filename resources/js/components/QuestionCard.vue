<script setup>
import { computed } from 'vue';
import { renderMarkdown } from '../markdown';
import LevelBadge from './LevelBadge.vue';

const props = defineProps({
    question: Object,
    category: String,
    open: Boolean,
    highlight: String,
});
defineEmits(['toggle', 'learned']);

const html = computed(() => (props.open ? renderMarkdown(props.question.answer) : ''));

// Разбиваем текст вопроса на части, чтобы подсветить совпадение с поиском без v-html.
const titleParts = computed(() => {
    const text = props.question.question;
    const s = props.highlight;
    if (!s) return [{ text, hit: false }];
    const parts = [];
    const lower = text.toLowerCase();
    let i = 0;
    while (i < text.length) {
        const at = lower.indexOf(s, i);
        if (at === -1) { parts.push({ text: text.slice(i), hit: false }); break; }
        if (at > i) parts.push({ text: text.slice(i, at), hit: false });
        parts.push({ text: text.slice(at, at + s.length), hit: true });
        i = at + s.length;
    }
    return parts;
});
</script>

<template>
    <article
        class="rounded-xl border bg-white transition-colors dark:bg-slate-900"
        :class="question.learned
            ? 'border-emerald-200 dark:border-emerald-900'
            : 'border-slate-200 dark:border-slate-800'"
    >
        <div class="flex items-start gap-3 px-4 py-3.5">
            <button
                class="mt-0.5 flex h-5 w-5 shrink-0 items-center justify-center rounded-md border text-xs transition-colors"
                :class="question.learned
                    ? 'border-emerald-500 bg-emerald-500 text-white'
                    : 'border-slate-300 hover:border-emerald-500 dark:border-slate-600'"
                :title="question.learned ? 'Снять отметку' : 'Отметить как выученный'"
                @click="$emit('learned', !question.learned)"
            >
                <span v-if="question.learned">✓</span>
            </button>

            <button class="min-w-0 flex-1 text-left" @click="$emit('toggle')">
                <div class="font-medium" :class="{ 'text-slate-500 dark:text-slate-400': question.learned }">
                    <template v-for="(p, i) in titleParts" :key="i">
                        <mark v-if="p.hit" class="rounded bg-yellow-200 px-0.5 text-inherit dark:bg-yellow-700/60">{{ p.text }}</mark>
                        <template v-else>{{ p.text }}</template>
                    </template>
                </div>
                <div class="mt-1.5 flex flex-wrap items-center gap-2">
                    <LevelBadge :level="question.level" />
                    <span v-if="category" class="text-xs text-slate-400">{{ category }}</span>
                </div>
            </button>

            <button
                class="shrink-0 text-slate-400 transition-transform"
                :class="{ 'rotate-180': open }"
                aria-label="Показать ответ"
                @click="$emit('toggle')"
            >▾</button>
        </div>

        <div v-if="open" class="border-t border-slate-100 px-4 pb-4 pt-3 sm:pl-12 dark:border-slate-800">
            <div class="answer text-[15px]" v-html="html" />
        </div>
    </article>
</template>
