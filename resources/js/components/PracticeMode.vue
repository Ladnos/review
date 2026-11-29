<script setup>
import { computed, ref, watch } from 'vue';
import { renderMarkdown } from '../markdown';
import LevelBadge from './LevelBadge.vue';

// filterKey меняется только при смене фильтров: отметка «выучено» не должна перемешивать круг заново,
// даже если вопрос из-за неё выпадает из отфильтрованного списка.
const props = defineProps({ questions: Array, categoryName: Object, filterKey: String });
const emit = defineEmits(['learned']);

const queue = ref([]);
const index = ref(0);
const revealed = ref(false);
const sessionKnown = ref(0);
const sessionRepeat = ref(0);

function shuffle(list) {
    const a = [...list];
    for (let i = a.length - 1; i > 0; i--) {
        const j = Math.floor(Math.random() * (i + 1));
        [a[i], a[j]] = [a[j], a[i]];
    }
    return a;
}

function restart() {
    queue.value = shuffle(props.questions);
    index.value = 0;
    revealed.value = false;
    sessionKnown.value = 0;
    sessionRepeat.value = 0;
}

watch(() => props.filterKey, restart, { immediate: true });

const current = computed(() => queue.value[index.value] ?? null);
const done = computed(() => queue.value.length > 0 && index.value >= queue.value.length);
const html = computed(() => (current.value && revealed.value ? renderMarkdown(current.value.answer) : ''));

function next() {
    index.value++;
    revealed.value = false;
}

function answer(known) {
    if (known) {
        sessionKnown.value++;
        if (!current.value.learned) emit('learned', current.value, true);
    } else {
        sessionRepeat.value++;
        if (current.value.learned) emit('learned', current.value, false);
    }
    next();
}
</script>

<template>
    <div v-if="!questions.length" class="rounded-xl border border-dashed border-slate-300 py-16 text-center text-slate-500 dark:border-slate-700">
        Под текущие фильтры нет вопросов.
    </div>

    <div v-else-if="done" class="rounded-xl border border-slate-200 bg-white px-6 py-12 text-center dark:border-slate-800 dark:bg-slate-900">
        <div class="text-2xl font-semibold">Круг пройден</div>
        <p class="mt-2 text-slate-500 dark:text-slate-400">
            Знаю: {{ sessionKnown }} · На повтор: {{ sessionRepeat }}
        </p>
        <button class="btn-primary mt-6" @click="restart">Начать заново</button>
    </div>

    <div v-else-if="current">
        <div class="mb-3 flex items-center justify-between text-sm text-slate-500 dark:text-slate-400">
            <span>Вопрос {{ index + 1 }} из {{ queue.length }}</span>
            <button class="hover:text-indigo-600" @click="restart">Перемешать</button>
        </div>

        <div class="rounded-xl border border-slate-200 bg-white dark:border-slate-800 dark:bg-slate-900">
            <div class="px-6 pb-6 pt-5">
                <div class="mb-3 flex flex-wrap items-center gap-2">
                    <LevelBadge :level="current.level" />
                    <span class="text-xs text-slate-400">{{ categoryName[current.category_id] }}</span>
                    <span v-if="current.learned" class="text-xs text-emerald-600">✓ выучен</span>
                </div>
                <h2 class="text-xl font-semibold leading-snug">{{ current.question }}</h2>
                <p v-if="!revealed" class="mt-3 text-sm text-slate-500 dark:text-slate-400">
                    Сначала ответьте вслух или про себя, потом откройте ответ.
                </p>
            </div>

            <div v-if="revealed" class="border-t border-slate-100 px-6 py-5 dark:border-slate-800">
                <div class="answer text-[15px]" v-html="html" />
            </div>

            <div class="flex flex-wrap gap-2 border-t border-slate-100 px-6 py-4 dark:border-slate-800">
                <button v-if="!revealed" class="btn-primary" @click="revealed = true">Показать ответ</button>
                <template v-else>
                    <button class="btn-success" @click="answer(true)">Знаю</button>
                    <button class="btn-secondary" @click="answer(false)">Повторить позже</button>
                </template>
                <button class="btn-ghost ml-auto" @click="next">Пропустить</button>
            </div>
        </div>
    </div>
</template>

<style scoped>
@reference '../../css/app.css';

.btn-primary { @apply rounded-lg bg-indigo-600 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-500; }
.btn-success { @apply rounded-lg bg-emerald-600 px-4 py-2 text-sm font-medium text-white hover:bg-emerald-500; }
.btn-secondary { @apply rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium hover:bg-slate-100 dark:border-slate-700 dark:hover:bg-slate-800; }
.btn-ghost { @apply rounded-lg px-3 py-2 text-sm text-slate-500 hover:bg-slate-100 dark:hover:bg-slate-800; }
</style>
