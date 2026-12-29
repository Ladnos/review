<script setup>
import { Head, Link } from '@inertiajs/vue3';
import { computed } from 'vue';
import AppIcon from '../components/AppIcon.vue';
import CopyButton from '../components/CopyButton.vue';
import PlanTrack from '../components/PlanTrack.vue';
import QuestionRow from '../components/QuestionRow.vue';
import { startPractice } from '../lib/practice';
import { TRAINER_PROMPT, plural } from '../lib/questions';
import { dayUrl, isStatic, lessonUrl, questionUrl, url } from '../lib/site';
import { useStudy } from '../lib/study';

const QUESTIONS_PER_DAY = 8;

const props = defineProps({ day: Object, week: Object, outline: Array, schedule: Array, parts: Array, questions: Array });
const { study, learned, answered, completedDays, markDay } = useStudy();

const done = computed(() => completedDays.value.has(`${props.day.week}-${props.day.day}`));
const lessons = computed(() => props.parts.flatMap((part) => part.lessons));
const tasks = computed(() => props.parts.flatMap((part) => part.tasks));
const firstTask = computed(() => tasks.value.find((task) => !learned.value.has(task.key)) ?? tasks.value[0]);
const questions = computed(() => props.questions
    .filter((q) => !learned.value.has(q.key) && !answered.value.has(q.key))
    .slice(0, QUESTIONS_PER_DAY));

const allDays = computed(() => props.outline.flatMap((week) => week.days.map((title, i) => ({ week: week.number, day: i + 1, title }))));
const index = computed(() => allDays.value.findIndex((d) => d.week === props.day.week && d.day === props.day.day));
const previous = computed(() => allDays.value[index.value - 1]);
const next = computed(() => allDays.value[index.value + 1]);
const totalMinutes = computed(() => props.schedule.reduce((sum, block) => sum + block.minutes, 0));

// Порядок дня: прочитать, ответить, решить, сделать руками. Пустые шаги пропускаем.
const steps = computed(() => ['read', 'answer', 'solve', 'do'].filter((step) => ({
    read: lessons.value.length, answer: questions.value.length, solve: tasks.value.length, do: true,
})[step]));
const number = (step) => steps.value.indexOf(step) + 1;
</script>

<template>
    <Head :title="day.title" />

    <section class="on-cover bg-cover text-on-cover">
        <div class="page pt-8 pb-7 sm:pt-12">
            <p class="text-on-cover-muted">Неделя {{ day.week }}, день {{ day.day }}. {{ week.title }}</p>
            <h1 class="mt-2 text-4xl leading-tight font-extrabold tracking-tight sm:text-6xl">{{ day.title }}</h1>
            <div class="mt-6 flex flex-wrap gap-3">
                <Link v-if="done && next" :href="dayUrl(next.week, next.day)" class="btn bg-on-cover text-cover-deep hover:bg-white">Следующий день</Link>
                <Link v-else-if="lessons.length" :href="lessonUrl(lessons[0].slug)" class="btn bg-on-cover text-cover-deep hover:bg-white">Читать урок</Link>
                <Link v-else-if="firstTask" :href="questionUrl(firstTask.key)" class="btn bg-on-cover text-cover-deep hover:bg-white">Решать задание</Link>
                <button type="button" class="btn border border-on-cover-muted hover:bg-on-cover/15" :aria-pressed="done" @click="markDay(day.week, day.day, !done)">
                    <AppIcon v-if="done" name="check" class="size-5 [stroke-width:2.6]" />{{ done ? 'День пройден' : 'Отметить день пройденным' }}
                </button>
            </div>
            <PlanTrack class="mt-9" :outline="outline" :day="day" />
        </div>
    </section>

    <div class="page grid gap-8 py-8 lg:grid-cols-[minmax(0,1fr)_19rem] lg:gap-10">
        <ol class="sheet divide-y divide-line px-5 sm:px-7">
            <li v-if="lessons.length" class="step">
                <span class="step-number">{{ number('read') }}</span>
                <div class="min-w-0 flex-1">
                    <h2 class="step-title">Прочитайте</h2>
                    <ul class="mt-3 space-y-2">
                        <li v-for="lesson in lessons" :key="lesson.slug">
                            <Link :href="lessonUrl(lesson.slug)" class="link font-medium">{{ lesson.title }}</Link>
                        </li>
                    </ul>
                </div>
            </li>
            <li v-if="questions.length" class="step">
                <span class="step-number">{{ number('answer') }}</span>
                <div class="min-w-0 flex-1">
                    <div class="flex flex-wrap items-baseline justify-between gap-x-4">
                        <h2 class="step-title">Ответьте на вопросы</h2>
                        <button type="button" class="link text-[15px]" @click="startPractice(questions.map((q) => q.key))">Пройти подряд</button>
                    </div>
                    <ul class="divide-y divide-line">
                        <QuestionRow v-for="q in questions" :key="q.key" :question="q" />
                    </ul>
                </div>
            </li>
            <li v-if="tasks.length" class="step">
                <span class="step-number">{{ number('solve') }}</span>
                <div class="min-w-0 flex-1">
                    <h2 class="step-title">Решите</h2>
                    <template v-for="part in parts" :key="part.heading">
                        <h3 v-if="part.heading && part.tasks.length" class="mt-3 text-[15px] text-muted">{{ part.heading }}</h3>
                        <ul class="divide-y divide-line">
                            <QuestionRow v-for="task in part.tasks" :key="task.key" :question="task" />
                        </ul>
                    </template>
                </div>
            </li>
            <li class="step">
                <span class="step-number">{{ number('do') }}</span>
                <div class="min-w-0 flex-1">
                    <h2 class="step-title">Сделайте руками</h2>
                    <div v-for="part in parts" :key="part.heading" class="mt-3 max-w-[65ch]">
                        <h3 v-if="part.heading" class="text-[15px] text-muted">{{ part.heading }}</h3>
                        <p>{{ part.do }}</p>
                    </div>
                    <p class="mt-4 max-w-[65ch] text-muted">Если осталось время. {{ week.extra }}</p>
                </div>
            </li>
        </ol>

        <aside class="space-y-9">
            <section>
                <h2 class="text-lg font-bold">Занятие с агентом</h2>
                <template v-if="isStatic">
                    <p class="mt-2 text-[15px] text-muted">Агент спрашивает и ставит оценки только на компьютере. Здесь откройте вопрос и скопируйте его для любого AI-чата.</p>
                </template>
                <template v-else>
                    <p class="mt-2 text-[15px] text-muted">{{ study.due ? `На повторение сегодня ${plural(study.due, 'вопрос', 'вопроса', 'вопросов')}.` : 'Повторять сегодня нечего.' }} Вставьте запрос в агента, он начнёт с нужного.</p>
                    <CopyButton class="mt-4 w-full" :text="TRAINER_PROMPT" label="Скопировать запрос" />
                </template>
                <Link :href="url('/connect')" class="link mt-3 inline-block text-[15px]">Как подключить агента</Link>
            </section>

            <section>
                <h2 class="text-lg font-bold">Как разложить {{ totalMinutes / 60 }} часов</h2>
                <ol class="mt-3">
                    <li v-for="block in schedule" :key="block.title" class="flex gap-3 border-l-4 border-accent pb-1 pl-3 not-first:mt-1.5" :style="{ minHeight: `${block.minutes * 0.9}px` }">
                        <span class="w-15 shrink-0 text-sm leading-6 whitespace-nowrap text-muted tabular-nums">{{ block.minutes }} мин</span>
                        <details class="min-w-0 text-[15px]">
                            <summary class="font-medium">{{ block.title }}</summary>
                            <p class="mt-1 text-sm text-muted">{{ block.text }}</p>
                        </details>
                    </li>
                </ol>
            </section>
        </aside>

        <nav class="flex flex-wrap justify-between gap-x-6 lg:col-span-full" aria-label="Соседние дни">
            <Link v-if="previous" :href="dayUrl(previous.week, previous.day)" class="link min-h-11">Назад: {{ previous.title }}</Link>
            <Link v-if="next" :href="dayUrl(next.week, next.day)" class="link ml-auto min-h-11">Дальше: {{ next.title }}</Link>
        </nav>
    </div>
</template>

<style scoped>
@reference '../../css/app.css';

.step { @apply flex gap-4 py-6 sm:gap-6; }
.step-number { @apply w-7 shrink-0 text-3xl leading-8 font-extrabold text-accent tabular-nums sm:w-9 sm:text-4xl; }
.step-title { @apply text-xl leading-8 font-bold; }
</style>
