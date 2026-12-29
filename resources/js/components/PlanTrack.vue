<script setup>
import { Link } from '@inertiajs/vue3';
import { plural } from '../lib/questions';
import { dayUrl } from '../lib/site';
import { useStudy } from '../lib/study';

/** Все дни плана клетками по неделям: пройденные закрашены, каждая ведёт на свой день. */
defineProps({ outline: { type: Array, required: true }, day: { type: Object, required: true } });
const { completedDays } = useStudy();

const total = (outline) => outline.reduce((sum, week) => sum + week.days.length, 0);
</script>

<template>
    <div>
        <ol class="-m-1 flex gap-1.5 overflow-x-auto p-1 sm:gap-2" aria-label="Все дни плана">
            <li v-for="week in outline" :key="week.number" class="min-w-16 flex-1">
                <span class="mb-1.5 block text-sm tabular-nums" :class="week.number === day.week ? 'font-semibold text-on-cover' : 'text-on-cover-muted'">{{ week.number }}</span>
                <span class="grid grid-cols-3 gap-1">
                    <Link
                        v-for="(title, i) in week.days"
                        :key="i"
                        :href="dayUrl(week.number, i + 1)"
                        class="h-5 rounded-xs border"
                        :class="[
                            completedDays.has(`${week.number}-${i + 1}`) ? 'border-on-cover bg-on-cover' : 'border-on-cover-muted/60 hover:bg-on-cover/25',
                            week.number === day.week && i + 1 === day.day && 'outline-2 outline-offset-1 outline-on-cover',
                        ]"
                        :title="title"
                        :aria-label="`Неделя ${week.number}, день ${i + 1}: ${title}${completedDays.has(`${week.number}-${i + 1}`) ? ', пройден' : ''}`"
                        :aria-current="week.number === day.week && i + 1 === day.day ? 'page' : undefined"
                    />
                </span>
            </li>
        </ol>
        <p class="mt-3 text-sm text-on-cover-muted">Пройдено {{ plural(completedDays.size, 'день', 'дня', 'дней') }} из {{ total(outline) }}. Цифры сверху — недели.</p>
    </div>
</template>
