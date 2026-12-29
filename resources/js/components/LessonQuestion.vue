<script setup>
import { ref } from 'vue';
import { lessonAnchor } from '../lib/markdown';
import { lessonRef, titleOf } from '../lib/questions';
import { useStudy } from '../lib/study';
import AnswerBody from './AnswerBody.vue';
import MarkBox from './MarkBox.vue';

/** Вопрос по теории под уроком: сначала ответить самому, потом открыть ответ. */
const props = defineProps({ question: { type: Object, required: true } });
const { learned, markQuestion } = useStudy();
const open = ref(false);
const section = lessonRef(props.question)?.heading;
</script>

<template>
    <li class="flex gap-4 py-5">
        <MarkBox :checked="learned.has(question.key)" :label="`Выучено: ${titleOf(question)}`" @change="markQuestion(question.key, $event)" />
        <div class="min-w-0 flex-1">
            <h3 class="leading-snug font-semibold">{{ titleOf(question) }}</h3>
            <p class="mt-1 flex flex-wrap items-center gap-x-5 text-[15px]">
                <button type="button" class="link min-h-9" :aria-expanded="open" @click="open = !open">{{ open ? 'Скрыть ответ' : 'Показать ответ' }}</button>
                <a v-if="section" :href="`#${lessonAnchor(section)}`" class="link">Перечитать «{{ section.replaceAll('`', '') }}»</a>
            </p>
            <AnswerBody v-if="open" :question="question" class="mt-4 text-[15px]" />
        </div>
    </li>
</template>
