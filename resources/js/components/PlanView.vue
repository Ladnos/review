<script setup>
import { computed } from 'vue';
import DayBody from './DayBody.vue';
import ProgressBar from './ProgressBar.vue';

const props = defineProps({ plan: Object, lessons: Array, questions: Array, completed: Array, current: Object });
const emit = defineEmits(['mark']);

const isDone = (day) => props.completed.includes(`${day.week}-${day.day}`);
const doneIn = (week) => week.days.filter(isDone).length;
const totalDays = computed(() => props.plan.weeks.reduce((sum, week) => sum + week.days.length, 0));
</script>

<template>
    <div class="mx-auto max-w-3xl px-4 py-6 sm:px-6">
        <h1 class="text-2xl font-semibold">План на {{ plan.weeks.length }} недель</h1>
        <p class="mt-2 text-slate-600 dark:text-slate-300">Шесть дней в неделю по 5 часов. Главный язык — PHP: две первые недели целиком, потом час каждый день. Чтобы дойти до middle и в Go, и в Python, добавляйте блок «Сверх плана», 2–4 часа в день. Пропустили день — продолжайте с того же места: план не привязан к датам.</p>
        <div class="mt-4 flex items-center gap-3 text-sm">
            <ProgressBar class="flex-1" :value="completed.length" :max="totalDays" />
            <span class="tabular-nums text-slate-500 dark:text-slate-400">{{ completed.length }} из {{ totalDays }} дней</span>
        </div>

        <div class="mt-6 space-y-3">
            <details
                v-for="week in plan.weeks"
                :key="week.number"
                :open="week.number === current?.week"
                class="rounded-xl border border-slate-200 bg-white dark:border-slate-800 dark:bg-slate-900"
            >
                <summary class="flex cursor-pointer items-baseline gap-3 px-4 py-3.5">
                    <span class="w-7 shrink-0 text-sm tabular-nums text-slate-500 dark:text-slate-400">{{ week.number }}</span>
                    <span class="min-w-0 flex-1 font-medium">{{ week.title }}</span>
                    <span class="text-sm tabular-nums text-slate-500 dark:text-slate-400">{{ doneIn(week) }}/{{ week.days.length }}</span>
                </summary>
                <div class="border-t border-slate-100 px-4 py-4 dark:border-slate-800">
                    <p><span class="font-medium">Цель.</span> {{ week.goal }}</p>
                    <p class="mt-1.5"><span class="font-medium">Проект.</span> {{ week.project }}</p>
                    <p class="mt-1.5"><span class="font-medium">Сверх плана.</span> {{ week.extra }}</p>
                    <ol class="mt-4 divide-y divide-slate-100 dark:divide-slate-800">
                        <li v-for="day in week.days" :key="day.day" class="flex gap-3 py-4">
                            <input
                                type="checkbox"
                                class="mt-1 size-5 shrink-0 accent-emerald-600"
                                :checked="isDone(day)"
                                :aria-label="`Неделя ${day.week}, день ${day.day} пройден`"
                                @change="emit('mark', day, $event.target.checked)"
                            >
                            <div class="min-w-0 flex-1">
                                <h3 class="mb-2 font-medium">День {{ day.day }}. {{ day.title }}</h3>
                                <DayBody :day="day" :lessons="lessons" :questions="questions" />
                            </div>
                        </li>
                    </ol>
                </div>
            </details>
        </div>
    </div>
</template>
