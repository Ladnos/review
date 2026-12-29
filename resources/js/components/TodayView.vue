<script setup>
import { computed } from 'vue';
import { isStatic } from '../api';
import { TRAINER_PROMPT, promptFor, titleOf } from '../questions';
import CopyButton from './CopyButton.vue';
import DayBody from './DayBody.vue';

const QUESTIONS_PER_DAY = 6;

const props = defineProps({ plan: Object, day: Object, lessons: Array, categories: Array, questions: Array, due: Number });
const emit = defineEmits(['mark']);

const week = computed(() => (props.day ? props.plan.weeks[props.day.week - 1] : null));

const lessonsOf = (day) => [...day.lessons, ...(day.php?.lessons ?? [])];

// Новые вопросы только о прочитанном: сначала по урокам дня, потом по урокам прошлых дней.
const newQuestions = computed(() => {
    if (!props.day) return [];
    const order = { junior: 0, middle: 1, senior: 2 };
    const today = lessonsOf(props.day);
    const days = props.plan.weeks.flatMap((w) => w.days);
    const read = days.slice(0, days.findIndex((d) => d.week === props.day.week && d.day === props.day.day)).flatMap(lessonsOf);
    const about = (lessons) => props.questions
        .filter((q) => q.type === 'theory' && !q.learned && !q.answered && lessons.includes(q.lesson?.split('#')[0]))
        .sort((a, b) => order[a.level] - order[b.level]);
    return [...about(today), ...about(read)].slice(0, QUESTIONS_PER_DAY);
});

const prompt = () => (isStatic ? promptFor(newQuestions.value) : TRAINER_PROMPT);
</script>

<template>
    <div class="mx-auto max-w-3xl px-4 py-6 sm:px-6">
        <template v-if="day">
            <p class="text-sm text-slate-500 dark:text-slate-400">Неделя {{ day.week }} из {{ plan.weeks.length }}, день {{ day.day }}. {{ week.title }}</p>
            <h1 class="mt-1 text-2xl font-semibold">{{ day.title }}</h1>

            <section class="mt-5 rounded-xl border border-slate-200 bg-white p-5 dark:border-slate-800 dark:bg-slate-900">
                <DayBody :day="day" :lessons="lessons" :questions="questions" />
                <div class="mt-5 flex flex-wrap gap-2">
                    <button type="button" class="btn-primary" @click="emit('mark', day, true)">День пройден</button>
                    <CopyButton v-if="!isStatic || newQuestions.length" :text="prompt" :label="isStatic ? 'Скопировать вопросы дня для AI-чата' : 'Скопировать запрос для агента'" />
                </div>
                <p class="mt-3 text-sm text-slate-500 dark:text-slate-400">
                    <template v-if="isStatic">Вставьте текст в ChatGPT, Claude или другой чат: он спросит вас и проверит. Оценки сохраняются только в занятиях на компьютере.</template>
                    <template v-else>Вставьте его в агента на этом компьютере. {{ due ? `На повторение сегодня: ${due}.` : 'Повторять сегодня нечего.' }}</template>
                    <a href="#/connect" class="ml-1 text-indigo-600 underline dark:text-indigo-400">Как подключить агента</a>
                </p>
            </section>

            <section v-if="newQuestions.length" class="mt-8">
                <h2 class="text-lg font-semibold">Новые вопросы на сегодня</h2>
                <ul class="mt-3 divide-y divide-slate-200 dark:divide-slate-800">
                    <li v-for="q in newQuestions" :key="q.key">
                        <a :href="`#/question/${encodeURIComponent(q.key)}`" class="block py-2.5 hover:text-indigo-600 dark:hover:text-indigo-400">{{ titleOf(q) }}</a>
                    </li>
                </ul>
            </section>

            <section class="mt-8">
                <h2 class="text-lg font-semibold">Как разложить 5 часов</h2>
                <dl class="mt-3 space-y-3">
                    <div v-for="block in plan.schedule" :key="block.title" class="flex gap-4">
                        <dt class="w-16 shrink-0 text-sm leading-6 tabular-nums text-slate-500 dark:text-slate-400">{{ block.minutes }} мин</dt>
                        <dd><span class="font-medium">{{ block.title }}.</span> {{ block.text }}</dd>
                    </div>
                </dl>
                <p class="mt-4"><span class="font-medium">Если есть ещё время.</span> {{ week.extra }}</p>
            </section>
        </template>

        <template v-else>
            <h1 class="text-2xl font-semibold">План пройден</h1>
            <p class="mt-2">Дальше поддерживайте форму: повторяйте вопросы, у которых подошёл срок, и раз в неделю проводите мок-собеседование.</p>
        </template>
    </div>
</template>
