<script setup>
import { computed } from 'vue';

/** Содержимое дня плана: час PHP (если он есть) и тема дня — уроки, задания и практика. */
const props = defineProps({ day: Object, lessons: Array, questions: Array });

const toPart = (heading, part) => ({
    heading,
    do: part.do,
    lessons: part.lessons.map((slug) => props.lessons.find((l) => l.slug === slug)),
    tasks: part.tasks.map((slug) => props.questions.find((q) => q.key === `task:${slug}`)).filter(Boolean),
});

const parts = computed(() => (props.day.php
    ? [toPart('Час PHP', props.day.php), toPart('Тема дня', props.day)]
    : [toPart(null, props.day)]));
</script>

<template>
    <div class="space-y-5">
        <div v-for="part in parts" :key="part.heading">
            <h4 v-if="part.heading" class="mb-2 text-sm font-semibold">{{ part.heading }}</h4>
            <ul class="space-y-2 text-[15px]">
                <li v-for="lesson in part.lessons" :key="lesson.slug" class="flex gap-3">
                    <span class="w-20 shrink-0 text-sm leading-6 text-slate-500 dark:text-slate-400">Урок</span>
                    <a :href="`#/lessons/${lesson.slug}`" class="text-indigo-600 hover:underline dark:text-indigo-400">{{ lesson.title }}</a>
                </li>
                <li v-for="task in part.tasks" :key="task.key" class="flex gap-3">
                    <span class="w-20 shrink-0 text-sm leading-6 text-slate-500 dark:text-slate-400">Задание</span>
                    <span>
                        <a :href="`#/question/${encodeURIComponent(task.key)}`" class="text-indigo-600 hover:underline dark:text-indigo-400">{{ task.title }}</a>
                        <span v-if="task.learned" class="ml-2 text-sm text-emerald-700 dark:text-emerald-400">✓ готово</span>
                    </span>
                </li>
                <li class="flex gap-3">
                    <span class="w-20 shrink-0 text-sm leading-6 text-slate-500 dark:text-slate-400">Сделать</span>
                    <span>{{ part.do }}</span>
                </li>
            </ul>
        </div>
    </div>
</template>
