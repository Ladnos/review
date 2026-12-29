<script setup>
import { Head, Link } from '@inertiajs/vue3';
import { computed } from 'vue';
import ProgressLine from '../components/ProgressLine.vue';
import { renderMarkdown } from '../lib/markdown';
import { plural } from '../lib/questions';
import { topicOf, topicUrl, url } from '../lib/site';
import { useStudy } from '../lib/study';

const MODES = { text: 'письменно', voice: 'устно', code: 'код' };

// В статической версии progress пустой: оценки агента есть только на компьютере.
const props = defineProps({ progress: Object, topics: Array, passingScore: Number, totalDays: Number });
const { study, learned, completedDays } = useStudy();

const rows = computed(() => props.topics.map((topic) => ({
    ...topic,
    learned: [...learned.value].filter((key) => topicOf(key) === topic.slug).length,
    score: props.progress?.topics.find((t) => t.slug === topic.slug)?.score ?? null,
})));
const total = computed(() => props.topics.reduce((sum, topic) => sum + topic.total, 0));
const markColor = (score) => (score >= props.passingScore ? 'text-good' : score >= 3 ? 'text-mid' : 'text-bad');
const formatScore = (score) => (score === null ? '–' : String(score).replace('.', ','));
const formatDate = (iso) => new Date(iso).toLocaleString('ru-RU', { day: 'numeric', month: 'long', hour: '2-digit', minute: '2-digit' });
</script>

<template>
    <Head title="Прогресс" />
    <div class="page py-8 sm:py-10">
        <h1 class="page-title">Прогресс</h1>
        <p class="mt-3 max-w-[65ch] text-lg">
            Пройдено {{ plural(completedDays.size, 'день', 'дня', 'дней') }} из {{ totalDays }}, выучено {{ plural(learned.size, 'вопрос', 'вопроса', 'вопросов') }} из {{ total }}.
            <template v-if="progress">На повторение сегодня: {{ study.due }}.</template>
        </p>

        <div class="mt-9 grid gap-10 lg:grid-cols-2">
            <section>
                <h2 class="text-xl font-bold">По темам</h2>
                <table class="sheet mt-3 block px-5 text-[15px]">
                    <thead class="sr-only"><tr><th>Тема</th><th>Доля</th><th>Выучено</th><th v-if="progress">Оценка</th></tr></thead>
                    <tbody class="block divide-y divide-line">
                        <tr v-for="topic in rows" :key="topic.slug" class="flex items-center gap-4 py-2.5">
                            <td class="min-w-0 flex-1"><Link :href="topicUrl(topic.slug)" class="hover:text-pen hover:underline">{{ topic.name }}</Link></td>
                            <td class="hidden w-24 shrink-0 sm:block"><ProgressLine :value="topic.learned" :max="topic.total" /></td>
                            <td class="w-14 shrink-0 text-right text-muted tabular-nums">{{ topic.learned }}/{{ topic.total }}</td>
                            <td v-if="progress" class="w-10 shrink-0 text-right tabular-nums" :class="topic.score === null ? 'text-muted' : ['text-lg font-bold', markColor(topic.score)]">{{ formatScore(topic.score) }}</td>
                        </tr>
                    </tbody>
                </table>
                <p v-if="progress" class="mt-3 text-sm text-muted">Справа средняя оценка по последним ответам. {{ passingScore }} и выше — уровень middle.</p>
            </section>

            <section>
                <h2 class="text-xl font-bold">Последние ответы</h2>
                <p v-if="!progress" class="mt-3">Оценки и комментарии агента хранятся на вашем компьютере, в локальной версии тренажёра.</p>
                <p v-else-if="!progress.attempts.length" class="mt-3">
                    Здесь появятся оценки агента с разбором. Скопируйте запрос для занятия на странице <Link :href="url('/')" class="link">«Сегодня»</Link>.
                </p>
                <div v-else class="sheet mt-3 divide-y divide-line px-5">
                    <details v-for="a in progress.attempts" :key="a.id">
                        <summary class="flex gap-4 py-4">
                            <span class="w-8 shrink-0 text-3xl leading-8 font-extrabold" :class="markColor(a.score)" :aria-label="`Оценка ${a.score}`">{{ a.score }}</span>
                            <span class="min-w-0 flex-1">
                                <span class="leading-snug font-medium">{{ a.title }}</span>
                                <span class="mt-0.5 block text-sm text-muted">{{ a.topic }}, {{ MODES[a.mode] }}, {{ formatDate(a.created_at) }}</span>
                            </span>
                        </summary>
                        <div class="space-y-5 pb-6 pl-12 text-[15px]">
                            <div><h3 class="mb-1 font-bold">Комментарий</h3><div class="prose" v-html="renderMarkdown(a.feedback)" /></div>
                            <div v-if="a.missed.length">
                                <h3 class="mb-1 font-bold">Упущено</h3>
                                <ul class="list-disc space-y-1 pl-5 marker:text-bad"><li v-for="(point, i) in a.missed" :key="i">{{ point }}</li></ul>
                            </div>
                            <div><h3 class="mb-1 font-bold">Ваш ответ</h3><div class="prose" v-html="renderMarkdown(a.answer)" /></div>
                        </div>
                    </details>
                </div>
            </section>
        </div>
    </div>
</template>
