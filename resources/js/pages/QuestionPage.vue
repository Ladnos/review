<script setup>
import { Head, Link } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';
import AnswerBody from '../components/AnswerBody.vue';
import AppIcon from '../components/AppIcon.vue';
import CopyButton from '../components/CopyButton.vue';
import ProgressLine from '../components/ProgressLine.vue';
import TaskBody from '../components/TaskBody.vue';
import { lessonAnchor } from '../lib/markdown';
import { nextInPractice, practice, stopPractice } from '../lib/practice';
import { LEVELS, TYPES, duration, lessonRef, promptFor, titleOf } from '../lib/questions';
import { lessonUrl, questionUrl, topicUrl } from '../lib/site';
import { useStudy } from '../lib/study';

const props = defineProps({ topic: Object, question: Object, lessonTitle: String, previous: String, next: String });
const { learned, markQuestion } = useStudy();

const revealed = ref(false);
watch(() => props.question.key, () => { revealed.value = false; });

const isTask = computed(() => props.question.type !== 'theory');
const isLearned = computed(() => learned.value.has(props.question.key));

// В заданиях на поиск ошибок название раздела подсказывает ответ, поэтому до решения ведём просто в урок.
const lesson = computed(() => {
    const target = lessonRef(props.question);
    return target && props.question.type === 'review' && !revealed.value ? { ...target, heading: '' } : target;
});
const details = computed(() => [TYPES[props.question.type], LEVELS[props.question.level], props.question.minutes && duration(props.question.minutes)].filter(Boolean).join(', '));

// Тренировка идёт, только пока открыт текущий вопрос очереди: по ссылке в сторону её панель не нужна.
const inPractice = computed(() => practice.value?.queue[practice.value.index] === props.question.key);

function grade(known) {
    if (known !== isLearned.value) markQuestion(props.question.key, known);
    if (inPractice.value) nextInPractice(known ? 'known' : 'repeat');
}
</script>

<template>
    <Head :title="titleOf(question)" />
    <div class="mx-auto w-full max-w-3xl px-4 py-8 sm:px-6 sm:py-10">
        <div v-if="inPractice" class="mb-7">
            <div class="flex items-center justify-between gap-4 text-[15px]">
                <span>Вопрос {{ practice.index + 1 }} из {{ practice.queue.length }}</span>
                <button type="button" class="link min-h-11" @click="stopPractice">Закончить тренировку</button>
            </div>
            <ProgressLine :value="practice.index" :max="practice.queue.length" />
        </div>

        <Link :href="topicUrl(topic.slug)" class="link text-[15px]">{{ topic.name }}</Link>
        <h1 class="mt-3 text-2xl leading-snug font-extrabold tracking-tight sm:text-[2rem]">{{ titleOf(question) }}</h1>
        <p class="mt-2 flex flex-wrap items-center gap-x-4 text-[15px] text-muted">
            {{ details }}
            <span v-if="isLearned" class="inline-flex items-center gap-1 font-semibold text-good"><AppIcon name="check" class="size-4 [stroke-width:3]" />Выучено</span>
        </p>

        <Link v-if="lesson" :href="lessonUrl(lesson.slug, lessonAnchor(lesson.heading))" class="sheet mt-5 flex items-center gap-4 px-4 py-3 hover:border-pen">
            <AppIcon name="lesson" class="size-6 shrink-0 text-accent" />
            <span class="min-w-0">
                <span class="block font-semibold text-pen">Прочитать в теории</span>
                <span class="block text-[15px] text-muted">{{ lessonTitle }}<template v-if="lesson.heading">, раздел «{{ lesson.heading.replaceAll('`', '') }}»</template></span>
            </span>
        </Link>

        <TaskBody v-if="isTask" :key="question.key" :question="question" class="sheet mt-6 px-5 py-6 sm:px-7" />

        <section v-if="revealed" class="sheet mt-6 px-5 py-6 sm:px-7" aria-label="Ответ">
            <h2 class="mb-4 text-xl font-bold">{{ isTask ? 'Решение' : 'Ответ' }}</h2>
            <AnswerBody :question="question" />
        </section>
        <p v-else-if="!isTask" class="mt-7 max-w-[60ch]">Ответьте вслух, как на собеседовании, и только потом откройте ответ.</p>

        <div class="mt-6 flex flex-wrap items-center gap-3">
            <button v-if="!revealed" type="button" class="btn-primary" @click="revealed = true">{{ isTask ? 'Показать решение' : 'Показать ответ' }}</button>
            <template v-else>
                <button type="button" class="btn-primary" @click="grade(true)">Знаю</button>
                <button type="button" class="btn-secondary" @click="grade(false)">Повторить позже</button>
            </template>
            <button v-if="inPractice" type="button" class="btn-quiet" @click="nextInPractice(null)">Пропустить</button>
            <CopyButton :text="() => promptFor([question])" label="Скопировать для AI-чата" />
        </div>

        <nav v-if="!inPractice" class="mt-12 flex justify-between border-t border-line pt-3" aria-label="Соседние вопросы темы">
            <Link v-if="previous" :href="questionUrl(previous)" class="link min-h-11 py-2">Предыдущий</Link>
            <Link v-if="next" :href="questionUrl(next)" class="link ml-auto min-h-11 py-2">Следующий</Link>
        </nav>
    </div>
</template>
