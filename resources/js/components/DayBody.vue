<script setup>
import { computed } from 'vue';

/** Содержимое дня плана: урок, задания и практика. */
const props = defineProps({ day: Object, lessons: Array, questions: Array });

const dayLessons = computed(() => props.day.lessons.map((slug) => props.lessons.find((l) => l.slug === slug)));
const dayTasks = computed(() => props.day.tasks.map((slug) => props.questions.find((q) => q.key === `task:${slug}`)).filter(Boolean));
</script>

<template>
    <ul class="space-y-2 text-[15px]">
        <li v-for="lesson in dayLessons" :key="lesson.slug" class="flex gap-3">
            <span class="w-20 shrink-0 text-sm leading-6 text-slate-500 dark:text-slate-400">Урок</span>
            <a :href="`#/lessons/${lesson.slug}`" class="text-indigo-600 hover:underline dark:text-indigo-400">{{ lesson.title }}</a>
        </li>
        <li v-for="task in dayTasks" :key="task.key" class="flex gap-3">
            <span class="w-20 shrink-0 text-sm leading-6 text-slate-500 dark:text-slate-400">Задание</span>
            <span>
                <a :href="`#/question/${encodeURIComponent(task.key)}`" class="text-indigo-600 hover:underline dark:text-indigo-400">{{ task.title }}</a>
                <span v-if="task.learned" class="ml-2 text-sm text-emerald-700 dark:text-emerald-400">✓ готово</span>
            </span>
        </li>
        <li class="flex gap-3">
            <span class="w-20 shrink-0 text-sm leading-6 text-slate-500 dark:text-slate-400">Сделать</span>
            <span>{{ day.do }}</span>
        </li>
    </ul>
</template>
