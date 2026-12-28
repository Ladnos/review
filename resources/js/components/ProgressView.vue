<script setup>
import { computed } from 'vue';
import { renderMarkdown } from '../markdown';
import ProgressBar from './ProgressBar.vue';

const PASSING_SCORE = 4;
const MODES = { text: 'письменно', voice: 'устно', code: 'код' };

const props = defineProps({ progress: Object, categories: Array, questions: Array, completed: Number, totalDays: Number });

// На сервере темы приходят с оценками агента, в статической версии считаем только отметки «выучено».
const topics = computed(() => props.categories.map((c) => {
    const own = props.questions.filter((q) => q.category_id === c.id);
    return {
        name: c.name,
        total: own.length,
        learned: own.filter((q) => q.learned).length,
        score: props.progress?.topics.find((t) => t.slug === c.slug)?.score ?? null,
    };
}));
const learned = computed(() => topics.value.reduce((sum, t) => sum + t.learned, 0));
const formatDate = (iso) => new Date(iso).toLocaleString('ru-RU', { day: 'numeric', month: 'long', hour: '2-digit', minute: '2-digit' });
</script>

<template>
    <div class="mx-auto max-w-3xl px-4 py-6 sm:px-6">
        <h1 class="text-2xl font-semibold">Прогресс</h1>
        <p class="mt-2 text-slate-600 dark:text-slate-300">
            Пройдено дней: {{ completed }} из {{ totalDays }}. Выучено: {{ learned }} из {{ questions.length }}.
            <template v-if="progress">На повторение сегодня: {{ progress.due }}.</template>
        </p>

        <table class="mt-6 w-full text-sm">
            <thead class="text-left text-slate-500 dark:text-slate-400">
                <tr>
                    <th class="py-2 font-normal">Тема</th>
                    <th class="hidden w-2/5 py-2 font-normal sm:table-cell">Выучено</th>
                    <th class="py-2 pl-3 text-right font-normal"><span class="sm:hidden">Выучено</span></th>
                    <th v-if="progress" class="py-2 pl-3 text-right font-normal">Оценка</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-200 dark:divide-slate-800">
                <tr v-for="topic in topics" :key="topic.name">
                    <td class="py-2.5 pr-3">{{ topic.name }}</td>
                    <td class="hidden py-2.5 sm:table-cell"><ProgressBar :value="topic.learned" :max="topic.total" /></td>
                    <td class="py-2.5 pl-3 text-right tabular-nums">{{ topic.learned }}/{{ topic.total }}</td>
                    <td
                        v-if="progress"
                        class="py-2.5 pl-3 text-right tabular-nums"
                        :class="topic.score >= PASSING_SCORE ? 'text-emerald-700 dark:text-emerald-400' : ''"
                    >{{ topic.score ?? '—' }}</td>
                </tr>
            </tbody>
        </table>
        <p v-if="progress" class="mt-3 text-sm text-slate-500 dark:text-slate-400">Оценка — средняя по последнему ответу на каждый вопрос. {{ PASSING_SCORE }} и выше — уровень middle.</p>

        <section class="mt-8">
            <h2 class="text-lg font-semibold">Последние ответы</h2>
            <p v-if="!progress" class="mt-2 text-slate-600 dark:text-slate-300">Ответы и комментарии агента хранятся на вашем компьютере, в локальной версии тренажёра.</p>
            <p v-else-if="!progress.attempts.length" class="mt-2 text-slate-600 dark:text-slate-300">
                Пока пусто. Начните занятие с агентом: запрос для него есть на странице <a href="#/today" class="text-indigo-600 underline dark:text-indigo-400">«Сегодня»</a>.
            </p>
            <div v-else class="mt-3 space-y-2">
                <details v-for="a in progress.attempts" :key="a.id" class="rounded-xl border border-slate-200 bg-white dark:border-slate-800 dark:bg-slate-900">
                    <summary class="flex cursor-pointer gap-3 px-4 py-3">
                        <span class="w-8 shrink-0 font-semibold tabular-nums" :class="a.score >= PASSING_SCORE ? 'text-emerald-700 dark:text-emerald-400' : 'text-amber-700 dark:text-amber-400'">{{ a.score }}/5</span>
                        <span class="min-w-0 flex-1">
                            {{ a.title }}
                            <span class="block text-xs text-slate-500 dark:text-slate-400">{{ a.topic }}, {{ MODES[a.mode] }}, {{ formatDate(a.created_at) }}</span>
                        </span>
                    </summary>
                    <div class="space-y-4 border-t border-slate-100 px-4 py-4 text-[15px] dark:border-slate-800">
                        <div><h3 class="mb-1 text-sm font-semibold">Комментарий</h3><div class="answer" v-html="renderMarkdown(a.feedback)" /></div>
                        <div v-if="a.missed.length">
                            <h3 class="mb-1 text-sm font-semibold">Упущено</h3>
                            <ul class="list-disc pl-5"><li v-for="(point, i) in a.missed" :key="i">{{ point }}</li></ul>
                        </div>
                        <div><h3 class="mb-1 text-sm font-semibold">Ваш ответ</h3><div class="answer" v-html="renderMarkdown(a.answer)" /></div>
                    </div>
                </details>
            </div>
        </section>
    </div>
</template>
