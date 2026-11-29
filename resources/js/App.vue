<script setup>
import { computed, onMounted, ref, watch } from 'vue';
import { api, isStatic } from './api';
import QuestionCard from './components/QuestionCard.vue';
import PracticeMode from './components/PracticeMode.vue';
import ProgressBar from './components/ProgressBar.vue';

const LEVELS = [
    { value: 'junior', label: 'Junior' },
    { value: 'middle', label: 'Middle' },
    { value: 'senior', label: 'Senior' },
];

const categories = ref([]);
const questions = ref([]);
const loading = ref(true);
const error = ref(null);

// Состояние фильтров запоминается в браузере, чтобы после перезагрузки вернуться туда же.
const saved = readSaved();
const mode = ref(saved.mode ?? 'list'); // list | practice
const categoryId = ref(saved.categoryId ?? null);
const levels = ref(saved.levels ?? []);
const status = ref(saved.status ?? 'all'); // all | todo | learned
const search = ref('');
const sidebarOpen = ref(false);
const openIds = ref(new Set());

watch([mode, categoryId, levels, status], () => {
    try {
        localStorage.setItem('prep:filters', JSON.stringify({
            mode: mode.value, categoryId: categoryId.value, levels: levels.value, status: status.value,
        }));
    } catch { /* приватный режим и т.п. */ }
}, { deep: true });

function readSaved() {
    try { return JSON.parse(localStorage.getItem('prep:filters')) ?? {}; } catch { return {}; }
}

onMounted(load);

async function load() {
    loading.value = true;
    error.value = null;
    try {
        const data = await api.load();
        categories.value = data.categories;
        questions.value = data.questions;
        if (categoryId.value && !data.categories.some(c => c.id === categoryId.value)) categoryId.value = null;
    } catch (e) {
        error.value = 'Не удалось загрузить вопросы. Проверьте, что сервер запущен.';
    } finally {
        loading.value = false;
    }
}

const statsByCategory = computed(() => {
    const map = {};
    for (const q of questions.value) {
        map[q.category_id] ??= { total: 0, learned: 0 };
        map[q.category_id].total++;
        if (q.learned) map[q.category_id].learned++;
    }
    return map;
});

const totalStats = computed(() => ({
    total: questions.value.length,
    learned: questions.value.filter(q => q.learned).length,
}));

const categoryName = computed(() =>
    Object.fromEntries(categories.value.map(c => [c.id, c.name])),
);

const normalizedSearch = computed(() => search.value.trim().toLowerCase());

const filtered = computed(() => questions.value.filter(q => {
    if (categoryId.value && q.category_id !== categoryId.value) return false;
    if (levels.value.length && !levels.value.includes(q.level)) return false;
    if (status.value === 'todo' && q.learned) return false;
    if (status.value === 'learned' && !q.learned) return false;
    const s = normalizedSearch.value;
    if (s && !q.question.toLowerCase().includes(s) && !q.answer.toLowerCase().includes(s)) return false;
    return true;
}));

const filterKey = computed(() => JSON.stringify([categoryId.value, levels.value, status.value, normalizedSearch.value]));

const currentTitle = computed(() =>
    categoryId.value ? categoryName.value[categoryId.value] : 'Все вопросы',
);

function selectCategory(id) {
    categoryId.value = id;
    sidebarOpen.value = false;
}

function toggleLevel(level) {
    levels.value = levels.value.includes(level)
        ? levels.value.filter(l => l !== level)
        : [...levels.value, level];
}

function toggleOpen(id) {
    const next = new Set(openIds.value);
    next.has(id) ? next.delete(id) : next.add(id);
    openIds.value = next;
}

const allOpen = computed(() => filtered.value.length > 0 && filtered.value.every(q => openIds.value.has(q.id)));

function toggleAll() {
    openIds.value = allOpen.value ? new Set() : new Set(filtered.value.map(q => q.id));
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

async function resetProgress() {
    if (!window.confirm('Сбросить все отметки «выучено»?')) return;
    await api.resetLearned();
    questions.value.forEach(q => { q.learned = false; });
}
</script>

<template>
    <div class="min-h-screen lg:flex">
        <!-- Боковая панель с категориями -->
        <aside
            :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full lg:translate-x-0'"
            class="fixed inset-y-0 left-0 z-30 flex w-72 flex-col border-r border-slate-200 bg-white transition-transform lg:sticky lg:top-0 lg:h-screen dark:border-slate-800 dark:bg-slate-900"
        >
            <div class="border-b border-slate-200 px-5 py-5 dark:border-slate-800">
                <div class="text-lg font-semibold">Подготовка к собесу</div>
                <div class="text-sm text-slate-500 dark:text-slate-400">Laravel · backend / fullstack</div>
                <div class="mt-4">
                    <div class="mb-1.5 flex justify-between text-xs text-slate-500 dark:text-slate-400">
                        <span>Выучено</span>
                        <span>{{ totalStats.learned }} из {{ totalStats.total }}</span>
                    </div>
                    <ProgressBar :value="totalStats.learned" :max="totalStats.total" />
                </div>
            </div>

            <nav class="flex-1 overflow-y-auto p-3">
                <button
                    class="nav-item"
                    :class="{ active: categoryId === null }"
                    @click="selectCategory(null)"
                >
                    <span>Все вопросы</span>
                    <span class="nav-count">{{ totalStats.learned }}/{{ totalStats.total }}</span>
                </button>
                <button
                    v-for="c in categories"
                    :key="c.id"
                    class="nav-item"
                    :class="{ active: categoryId === c.id }"
                    @click="selectCategory(c.id)"
                >
                    <span class="truncate">{{ c.name }}</span>
                    <span class="nav-count">{{ statsByCategory[c.id]?.learned ?? 0 }}/{{ statsByCategory[c.id]?.total ?? 0 }}</span>
                </button>
            </nav>

            <div class="border-t border-slate-200 p-3 dark:border-slate-800">
                <button
                    class="w-full rounded-lg px-3 py-2 text-left text-sm text-slate-500 hover:bg-slate-100 hover:text-slate-700 dark:text-slate-400 dark:hover:bg-slate-800 dark:hover:text-slate-200"
                    @click="resetProgress"
                >
                    Сбросить прогресс
                </button>
                <p v-if="isStatic" class="px-3 pt-1 text-xs text-slate-400">
                    Прогресс хранится в этом браузере.
                </p>
            </div>
        </aside>

        <div
            v-if="sidebarOpen"
            class="fixed inset-0 z-20 bg-slate-900/40 lg:hidden"
            @click="sidebarOpen = false"
        />

        <!-- Основная часть -->
        <main class="min-w-0 flex-1">
            <header class="sticky top-0 z-10 border-b border-slate-200 bg-slate-50/90 backdrop-blur dark:border-slate-800 dark:bg-slate-950/90">
                <div class="mx-auto max-w-4xl px-4 py-3 sm:px-6">
                    <div class="flex items-center gap-3">
                        <button
                            class="rounded-lg border border-slate-300 px-2.5 py-1.5 text-sm lg:hidden dark:border-slate-700"
                            aria-label="Категории"
                            @click="sidebarOpen = true"
                        >☰</button>
                        <h1 class="min-w-0 flex-1 truncate text-xl font-semibold">{{ currentTitle }}</h1>
                        <div class="flex rounded-lg border border-slate-300 p-0.5 text-sm dark:border-slate-700">
                            <button class="seg" :class="{ active: mode === 'list' }" @click="mode = 'list'">Список</button>
                            <button class="seg" :class="{ active: mode === 'practice' }" @click="mode = 'practice'">Тренировка</button>
                        </div>
                    </div>

                    <div class="mt-3 flex flex-wrap items-center gap-2">
                        <input
                            v-model="search"
                            type="search"
                            placeholder="Поиск по вопросам и ответам…"
                            class="min-w-0 flex-1 basis-56 rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm outline-none focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 dark:border-slate-700 dark:bg-slate-900"
                        >
                        <div class="flex gap-1">
                            <button
                                v-for="l in LEVELS"
                                :key="l.value"
                                class="chip"
                                :class="{ active: levels.includes(l.value) }"
                                @click="toggleLevel(l.value)"
                            >{{ l.label }}</button>
                        </div>
                        <select
                            v-model="status"
                            class="rounded-lg border border-slate-300 bg-white px-2.5 py-2 text-sm dark:border-slate-700 dark:bg-slate-900"
                        >
                            <option value="all">Все</option>
                            <option value="todo">Не выученные</option>
                            <option value="learned">Выученные</option>
                        </select>
                    </div>
                </div>
            </header>

            <div class="mx-auto max-w-4xl px-4 py-5 sm:px-6">
                <div
                    v-if="error"
                    class="mb-4 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700 dark:border-red-900 dark:bg-red-950 dark:text-red-300"
                >
                    {{ error }}
                    <button class="ml-2 underline" @click="load">Повторить</button>
                </div>

                <div v-if="loading" class="py-16 text-center text-slate-500">Загрузка…</div>

                <template v-else-if="mode === 'list'">
                    <div class="mb-3 flex items-center justify-between text-sm text-slate-500 dark:text-slate-400">
                        <span>Найдено: {{ filtered.length }}</span>
                        <button v-if="filtered.length" class="hover:text-indigo-600" @click="toggleAll">
                            {{ allOpen ? 'Свернуть все' : 'Развернуть все' }}
                        </button>
                    </div>

                    <div v-if="!filtered.length" class="rounded-xl border border-dashed border-slate-300 py-16 text-center text-slate-500 dark:border-slate-700">
                        Ничего не найдено. Попробуйте изменить фильтры.
                    </div>

                    <div class="space-y-3">
                        <QuestionCard
                            v-for="q in filtered"
                            :key="q.id"
                            :question="q"
                            :category="categoryId ? null : categoryName[q.category_id]"
                            :open="openIds.has(q.id)"
                            :highlight="normalizedSearch"
                            @toggle="toggleOpen(q.id)"
                            @learned="setLearned(q, $event)"
                        />
                    </div>
                </template>

                <PracticeMode
                    v-else
                    :questions="filtered"
                    :category-name="categoryName"
                    :filter-key="filterKey"
                    @learned="(q, v) => setLearned(q, v)"
                />
            </div>
        </main>
    </div>
</template>

<style scoped>
@reference '../css/app.css';

.nav-item {
    @apply flex w-full items-center justify-between gap-2 rounded-lg px-3 py-2 text-left text-sm text-slate-600 hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-slate-800;
}
.nav-item.active {
    @apply bg-indigo-50 font-medium text-indigo-700 dark:bg-indigo-950 dark:text-indigo-300;
}
.nav-count {
    @apply shrink-0 text-xs tabular-nums text-slate-400;
}
.seg {
    @apply rounded-md px-3 py-1 text-slate-600 dark:text-slate-300;
}
.seg.active {
    @apply bg-indigo-600 text-white dark:text-white;
}
.chip {
    @apply rounded-lg border border-slate-300 bg-white px-2.5 py-2 text-sm text-slate-600 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-300;
}
.chip.active {
    @apply border-indigo-500 bg-indigo-50 text-indigo-700 dark:bg-indigo-950 dark:text-indigo-300;
}
</style>
