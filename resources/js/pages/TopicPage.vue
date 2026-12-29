<script setup>
import { Head, Link } from '@inertiajs/vue3';
import { computed } from 'vue';
import NotebookCover from '../components/NotebookCover.vue';
import ProgressLine from '../components/ProgressLine.vue';
import QuestionRow from '../components/QuestionRow.vue';
import { startPractice } from '../lib/practice';
import { lessonRef } from '../lib/questions';
import { lessonUrl, url } from '../lib/site';
import { useStudy } from '../lib/study';

const props = defineProps({ topic: Object, lessons: Array, questions: Array });
const { learned } = useStudy();

const theory = computed(() => props.questions.filter((q) => q.type === 'theory'));
const tasks = computed(() => props.questions.filter((q) => q.type !== 'theory'));
const learnedCount = computed(() => props.questions.filter((q) => learned.value.has(q.key)).length);
const byLesson = (slug) => theory.value.filter((q) => lessonRef(q)?.slug === slug);

// Вопросы, которые разобраны в уроках других тем или пока без урока.
const rest = computed(() => theory.value.filter((q) => !props.lessons.some((lesson) => lesson.slug === lessonRef(q)?.slug)));
</script>

<template>
    <Head :title="topic.name" />
    <div class="page py-8 sm:py-10">
        <Link :href="url('/topics')" class="link text-[15px]">Все темы</Link>
        <div class="mt-5 gap-10 lg:grid lg:grid-cols-[13rem_minmax(0,1fr)]">
            <aside>
                <NotebookCover :slug="topic.slug" :name="topic.name" class="hidden lg:block" />
                <h1 class="page-title lg:hidden">{{ topic.name }}</h1>
                <div class="mt-4">
                    <ProgressLine :value="learnedCount" :max="questions.length" />
                    <p class="mt-2 text-[15px] text-muted">Выучено {{ learnedCount }} из {{ questions.length }}</p>
                </div>
                <button v-if="theory.length" type="button" class="btn-secondary mt-4 w-full" @click="startPractice(theory.map((q) => q.key))">Тренировать вопросы</button>
            </aside>

            <div class="mt-8 min-w-0 lg:mt-0">
                <h1 class="page-title hidden lg:block">{{ topic.name }}</h1>

                <section v-if="lessons.length" class="lg:mt-6">
                    <h2 class="text-xl font-bold">Уроки</h2>
                    <ol class="sheet mt-3 divide-y divide-line px-5">
                        <li v-for="(lesson, i) in lessons" :key="lesson.slug" class="flex gap-4 py-4">
                            <span class="w-6 shrink-0 text-2xl leading-7 font-extrabold text-accent tabular-nums">{{ i + 1 }}</span>
                            <div class="min-w-0 flex-1">
                                <Link :href="lessonUrl(lesson.slug)" class="text-lg leading-7 font-semibold hover:text-pen hover:underline hover:underline-offset-4">{{ lesson.title }}</Link>
                                <details v-if="byLesson(lesson.slug).length" class="mt-1">
                                    <summary class="py-1 text-[15px] text-muted">Вопросы по уроку: {{ byLesson(lesson.slug).length }}</summary>
                                    <ul class="divide-y divide-line"><QuestionRow v-for="q in byLesson(lesson.slug)" :key="q.key" :question="q" /></ul>
                                </details>
                            </div>
                        </li>
                    </ol>
                </section>

                <section v-if="rest.length" class="mt-9">
                    <h2 class="text-xl font-bold">{{ rest.length === theory.length ? 'Вопросы' : 'Другие вопросы темы' }}</h2>
                    <ul class="sheet mt-3 divide-y divide-line px-5"><QuestionRow v-for="q in rest" :key="q.key" :question="q" /></ul>
                </section>

                <section v-if="tasks.length" class="mt-9">
                    <h2 class="text-xl font-bold">Задания</h2>
                    <ul class="sheet mt-3 divide-y divide-line px-5"><QuestionRow v-for="q in tasks" :key="q.key" :question="q" /></ul>
                </section>
            </div>
        </div>
    </div>
</template>
