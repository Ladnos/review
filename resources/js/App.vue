<script setup>
import { computed, onMounted, onUnmounted, ref } from 'vue';
import { api } from './api';
import ConnectView from './components/ConnectView.vue';
import LessonsView from './components/LessonsView.vue';
import PlanView from './components/PlanView.vue';
import ProgressView from './components/ProgressView.vue';
import QuestionPage from './components/QuestionPage.vue';
import QuestionsView from './components/QuestionsView.vue';
import TodayView from './components/TodayView.vue';

const TABS = [
    { id: 'today', label: 'Сегодня' },
    { id: 'plan', label: 'План' },
    { id: 'lessons', label: 'Теория' },
    { id: 'questions', label: 'Задания' },
    { id: 'progress', label: 'Прогресс' },
];

const data = ref(null);
const loading = ref(true);
const error = ref(null);

// Адрес вида #/lessons/python/01-start: раздел и параметр. Работает и на GitHub Pages.
const route = ref(readRoute());

function readRoute() {
    const [view, ...rest] = location.hash.replace(/^#\/?/, '').split('/');
    return { view: view || 'today', param: decodeURIComponent(rest.join('/')) };
}

function onHashChange() {
    route.value = readRoute();
    window.scrollTo(0, 0);
}

onMounted(() => {
    window.addEventListener('hashchange', onHashChange);
    load();
});
onUnmounted(() => window.removeEventListener('hashchange', onHashChange));

const activeTab = computed(() => (route.value.view === 'question' ? 'questions' : route.value.view));
const allDays = computed(() => data.value?.plan.weeks.flatMap((week) => week.days) ?? []);
const currentDay = computed(() => allDays.value.find((d) => !data.value.completed_days.includes(`${d.week}-${d.day}`)) ?? null);

async function load() {
    loading.value = true;
    error.value = null;
    try {
        data.value = await api.load();
    } catch {
        error.value = 'Не удалось загрузить данные. Проверьте, что сервер запущен.';
    } finally {
        loading.value = false;
    }
}

async function setLearned(question, learned) {
    const prev = question.learned;
    question.learned = learned; // оптимистично
    try {
        await api.setLearned(question.id, learned);
    } catch {
        question.learned = prev;
        error.value = 'Не удалось сохранить отметку. Попробуйте ещё раз.';
    }
}

async function resetLearned() {
    try {
        await api.resetLearned();
        data.value.questions.forEach((q) => { q.learned = false; });
    } catch {
        error.value = 'Не удалось сбросить отметки. Попробуйте ещё раз.';
    }
}

async function markDay(day, completed) {
    try {
        const result = await api.markDay(day.week, day.day, completed);
        data.value.completed_days = result.completed_days;
    } catch {
        error.value = 'Не удалось сохранить день. Попробуйте ещё раз.';
    }
}
</script>

<template>
    <div class="min-h-screen pb-16 lg:pb-0">
        <header class="sticky top-0 z-20 hidden h-14 items-center gap-6 border-b border-slate-200 bg-white px-6 lg:flex dark:border-slate-800 dark:bg-slate-900">
            <a href="#/today" class="font-semibold">Подготовка к собесу</a>
            <nav class="flex gap-1" aria-label="Разделы">
                <a
                    v-for="tab in TABS"
                    :key="tab.id"
                    :href="`#/${tab.id}`"
                    class="rounded-lg px-3 py-1.5 text-sm"
                    :class="activeTab === tab.id
                        ? 'bg-indigo-50 font-medium text-indigo-700 dark:bg-indigo-950 dark:text-indigo-300'
                        : 'text-slate-600 hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-slate-800'"
                    :aria-current="activeTab === tab.id ? 'page' : undefined"
                >{{ tab.label }}</a>
            </nav>
            <a
                href="#/connect"
                class="ml-auto text-sm text-slate-600 hover:underline dark:text-slate-300"
                :aria-current="activeTab === 'connect' ? 'page' : undefined"
            >Подключить агента</a>
        </header>

        <div
            v-if="error"
            role="alert"
            class="mx-auto mt-4 max-w-3xl rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700 dark:border-red-900 dark:bg-red-950 dark:text-red-300"
        >
            {{ error }}
            <button class="ml-2 underline" @click="load">Обновить</button>
        </div>

        <main>
            <div v-if="loading && !data" class="py-16 text-center text-slate-500">Загрузка…</div>
            <template v-else-if="data">
                <QuestionsView
                    v-if="route.view === 'questions'"
                    :categories="data.categories"
                    :questions="data.questions"
                    @learned="setLearned"
                    @reset="resetLearned"
                />
                <QuestionPage
                    v-else-if="route.view === 'question'"
                    :key="route.param"
                    :question="data.questions.find((q) => q.key === route.param)"
                    :categories="data.categories"
                    @learned="setLearned"
                />
                <PlanView
                    v-else-if="route.view === 'plan'"
                    :plan="data.plan"
                    :lessons="data.lessons"
                    :questions="data.questions"
                    :completed="data.completed_days"
                    :current="currentDay"
                    @mark="markDay"
                />
                <LessonsView
                    v-else-if="route.view === 'lessons'"
                    :path="route.param"
                    :lessons="data.lessons"
                    :categories="data.categories"
                />
                <ProgressView
                    v-else-if="route.view === 'progress'"
                    :progress="data.progress"
                    :categories="data.categories"
                    :questions="data.questions"
                    :completed="data.completed_days.length"
                    :total-days="allDays.length"
                />
                <ConnectView v-else-if="route.view === 'connect'" :project-path="data.project_path" />
                <TodayView
                    v-else
                    :plan="data.plan"
                    :day="currentDay"
                    :lessons="data.lessons"
                    :categories="data.categories"
                    :questions="data.questions"
                    :due="data.progress?.due ?? null"
                    @mark="markDay"
                />
            </template>
        </main>

        <nav class="fixed inset-x-0 bottom-0 z-20 flex h-16 border-t border-slate-200 bg-white lg:hidden dark:border-slate-800 dark:bg-slate-900" aria-label="Разделы">
            <a
                v-for="tab in TABS"
                :key="tab.id"
                :href="`#/${tab.id}`"
                class="flex flex-1 items-center justify-center border-t-2 text-xs"
                :class="activeTab === tab.id
                    ? 'border-indigo-600 font-medium text-indigo-700 dark:border-indigo-400 dark:text-indigo-300'
                    : 'border-transparent text-slate-600 dark:text-slate-400'"
                :aria-current="activeTab === tab.id ? 'page' : undefined"
            >{{ tab.label }}</a>
        </nav>
    </div>
</template>
