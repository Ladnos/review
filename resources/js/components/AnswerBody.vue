<script setup>
import { computed } from 'vue';
import { renderMarkdown } from '../markdown';
import { rubricLabel } from '../questions';
import LessonLink from './LessonLink.vue';

/** Проверенный ответ, критерии оценки и ссылки на источники. */
const props = defineProps({ question: Object });
const html = computed(() => renderMarkdown(props.question.answer));
</script>

<template>
    <div class="space-y-4">
        <p v-if="question.flag" class="rounded-lg border border-amber-300 bg-amber-50 px-3 py-2 text-sm text-amber-900 dark:border-amber-800 dark:bg-amber-950 dark:text-amber-200">
            <strong>Под вопросом, не заучивайте:</strong> {{ question.flag }}
        </p>
        <div class="answer text-[15px]" v-html="html" />
        <div v-if="question.rubric?.length">
            <h3 class="text-sm font-semibold">Что должно прозвучать</h3>
            <ul class="mt-2 space-y-1.5 text-sm">
                <li v-for="(point, i) in question.rubric" :key="i" class="answer flex gap-2">
                    <span class="w-24 shrink-0 text-xs leading-5 text-slate-500 dark:text-slate-400">{{ rubricLabel(point.level) }}</span>
                    <span v-html="renderMarkdown(point.text)" />
                </li>
            </ul>
        </div>
        <p v-if="question.lesson && question.type === 'review'" class="text-sm"><LessonLink :lesson="question.lesson" /></p>
        <p class="flex flex-wrap gap-x-4 gap-y-1 text-xs text-slate-500 dark:text-slate-400">
            <a v-if="question.source" :href="question.source" target="_blank" rel="noopener noreferrer" class="underline">Документация по теме</a>
            <template v-if="question.origin">
                <a v-if="question.origin.url" :href="question.origin.url" target="_blank" rel="noopener noreferrer" class="underline">{{ question.origin.name }}</a>
                <span v-else>{{ question.origin.name }}</span>
            </template>
        </p>
    </div>
</template>
