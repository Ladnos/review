<script setup>
import { computed } from 'vue';
import { renderInline, renderMarkdown } from '../lib/markdown';
import { rubricLabel } from '../lib/questions';

/** Проверенный ответ, критерии оценки и ссылки на источники. */
const props = defineProps({ question: { type: Object, required: true } });
const html = computed(() => renderMarkdown(props.question.answer));
</script>

<template>
    <div class="space-y-6">
        <p v-if="question.flag" class="rounded-md bg-note px-4 py-3 text-[15px]">
            <strong>Под вопросом, не заучивайте.</strong> {{ question.flag }}
        </p>
        <div class="prose" v-html="html" />
        <div v-if="question.rubric?.length">
            <h3 class="font-bold">Что должно прозвучать</h3>
            <ul class="mt-2 divide-y divide-line text-[15px]">
                <li v-for="(point, i) in question.rubric" :key="i" class="gap-4 py-2 sm:flex">
                    <span class="block w-28 shrink-0 text-sm leading-6" :class="point.level === 'critical' ? 'font-semibold text-bad' : 'text-muted'">{{ rubricLabel(point.level) }}</span>
                    <span class="prose min-w-0" v-html="renderInline(point.text)" />
                </li>
            </ul>
        </div>
        <p v-if="question.source || question.origin" class="flex flex-wrap gap-x-5 gap-y-1 text-sm">
            <a v-if="question.source" :href="question.source" target="_blank" rel="noopener noreferrer" class="link">Документация по теме</a>
            <template v-if="question.origin">
                <a v-if="question.origin.url" :href="question.origin.url" target="_blank" rel="noopener noreferrer" class="link">{{ question.origin.name }}</a>
                <span v-else class="text-muted">{{ question.origin.name }}</span>
            </template>
        </p>
    </div>
</template>
