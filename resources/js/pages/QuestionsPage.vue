<script setup>
import { Head } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';
import QuestionRow from '../components/QuestionRow.vue';
import { practice, startPractice, stopPractice } from '../lib/practice';
import { LEVELS, plural } from '../lib/questions';
import { isStatic, topicOf } from '../lib/site';
import { useStudy } from '../lib/study';

const PAGE_SIZE = 60;
const STORAGE_KEY = 'prep:question-filters';
const KINDS = { theory: 'Вопросы по теории', code: 'Задачи на код', review: 'Поиск ошибок', design: 'Проектирование' };

const props = defineProps({ topics: Array, questions: Array });
const { learned, resetQuestions } = useStudy();

// Фильтры запоминаются в браузере, чтобы вернуться из вопроса туда же.
const saved = readSaved();
const filters = ref({
    topic: props.topics.some((t) => t.slug === saved.topic) ? saved.topic : '',
    level: saved.level ?? '',
    type: saved.type ?? '',
    status: saved.status ?? '',
});
const search = ref('');
const shown = ref(PAGE_SIZE);

function readSaved() {
    try {
        return JSON.parse(localStorage.getItem(STORAGE_KEY)) ?? {};
    } catch {
        return {};
    }
}

watch(filters, (value) => localStorage.setItem(STORAGE_KEY, JSON.stringify(value)), { deep: true });
watch([filters, search], () => { shown.value = PAGE_SIZE; }, { deep: true });

const topicName = computed(() => Object.fromEntries(props.topics.map((t) => [t.slug, t.name])));
const index = computed(() => props.questions.map((q) => ({ ...q, topic: topicOf(q.key), haystack: `${q.title}\n${q.text}`.toLowerCase() })));
const needle = computed(() => search.value.trim().toLowerCase());
const filtered = computed(() => {
    const { topic, level, type, status } = filters.value;
    return index.value.filter((q) => (!topic || q.topic === topic)
        && (!level || q.level === level)
        && (!type || q.type === type)
        && (!status || learned.value.has(q.key) === (status === 'learned'))
        && (!needle.value || q.haystack.includes(needle.value)));
});
const hasFilters = computed(() => needle.value || Object.values(filters.value).some(Boolean));
const finished = computed(() => practice.value && practice.value.index >= practice.value.queue.length);

function clearFilters() {
    search.value = '';
    filters.value = { topic: '', level: '', type: '', status: '' };
}

function reset() {
    if (window.confirm('Сбросить все отметки «выучено» и сроки повторения?')) resetQuestions();
}
</script>

<template>
    <Head title="Вопросы" />
    <div class="page py-8 sm:py-10">
        <h1 class="page-title">Вопросы и задания</h1>

        <div v-if="finished" class="mt-6 flex flex-wrap items-center gap-x-6 gap-y-2 rounded-md bg-accent-soft px-5 py-4">
            <p><strong>Круг пройден.</strong> Знаю: {{ practice.known }}, повторить: {{ practice.repeat }}.</p>
            <button type="button" class="link min-h-11" @click="startPractice(practice.queue)">Пройти ещё раз</button>
            <button type="button" class="link min-h-11" @click="stopPractice">Закрыть</button>
        </div>

        <div class="mt-6 grid grid-cols-2 gap-3 lg:grid-cols-[minmax(0,1.6fr)_repeat(4,minmax(0,1fr))]">
            <input v-model="search" type="search" placeholder="Искать в вопросах и ответах" aria-label="Поиск" class="field col-span-2 placeholder:text-muted lg:col-span-1">
            <select v-model="filters.topic" aria-label="Тема" class="field">
                <option value="">Все темы</option>
                <option v-for="t in topics" :key="t.slug" :value="t.slug">{{ t.name }}</option>
            </select>
            <select v-model="filters.type" aria-label="Вид" class="field">
                <option value="">Все виды</option>
                <option v-for="(label, value) in KINDS" :key="value" :value="value">{{ label }}</option>
            </select>
            <select v-model="filters.level" aria-label="Уровень" class="field">
                <option value="">Любой уровень</option>
                <option v-for="(label, value) in LEVELS" :key="value" :value="value">{{ label }}</option>
            </select>
            <select v-model="filters.status" aria-label="Отметка" class="field">
                <option value="">С отметкой и без</option>
                <option value="todo">Не выученные</option>
                <option value="learned">Выученные</option>
            </select>
        </div>

        <div class="mt-5 flex flex-wrap items-center gap-x-5 gap-y-2">
            <button type="button" class="btn-primary" :disabled="!filtered.length" @click="startPractice(filtered.map((q) => q.key))">Тренировать вразброс</button>
            <span class="text-muted" aria-live="polite">Найдено {{ filtered.length }}</span>
            <button v-if="hasFilters" type="button" class="link min-h-11" @click="clearFilters">Сбросить фильтры</button>
        </div>

        <ul v-if="filtered.length" class="sheet mt-5 divide-y divide-line px-5">
            <QuestionRow v-for="q in filtered.slice(0, shown)" :key="q.key" :question="q" :topic="filters.topic ? null : topicName[q.topic]" :highlight="needle" />
        </ul>
        <p v-else class="mt-8">Ничего не нашлось. Попробуйте другое слово или уберите часть фильтров.</p>

        <button v-if="shown < filtered.length" type="button" class="btn-secondary mt-5" @click="shown += PAGE_SIZE">Показать ещё {{ Math.min(PAGE_SIZE, filtered.length - shown) }}</button>

        <p class="mt-10 text-[15px] text-muted">
            Выучено {{ plural(learned.size, 'вопрос', 'вопроса', 'вопросов') }} из {{ questions.length }}.
            <template v-if="isStatic">Отметки хранятся в этом браузере.</template>
            <button v-if="learned.size" type="button" class="link ml-1 min-h-11" @click="reset">Сбросить отметки</button>
        </p>
    </div>
</template>
