<script setup>
import { Head, Link } from '@inertiajs/vue3';
import { computed, nextTick, onMounted, onUnmounted, ref, watch } from 'vue';
import LessonQuestion from '../components/LessonQuestion.vue';
import QuestionRow from '../components/QuestionRow.vue';
import { renderMarkdown, sectionsOf } from '../lib/markdown';
import { lessonUrl, topicUrl } from '../lib/site';

const props = defineProps({ topic: Object, lesson: Object, lessons: Array, questions: Array });

const html = computed(() => renderMarkdown(props.lesson.body));
const sections = computed(() => sectionsOf(props.lesson.body));
const theory = computed(() => props.questions.filter((q) => q.type === 'theory'));
const tasks = computed(() => props.questions.filter((q) => q.type !== 'theory'));
const index = computed(() => props.lessons.findIndex((l) => l.slug === props.lesson.slug));
const next = computed(() => props.lessons[index.value + 1]);

// Оглавление подсвечивает раздел, который сейчас читают.
const active = ref(null);
let ticking = false;
function updateActive() {
    ticking = false;
    const passed = sections.value.filter((s) => document.getElementById(s.anchor)?.getBoundingClientRect().top < 140);
    active.value = passed.at(-1)?.anchor ?? sections.value[0]?.anchor;
}
function onScroll() {
    if (!ticking) {
        ticking = true;
        requestAnimationFrame(updateActive);
    }
}

// Inertia ищет якорь в закодированном виде и русский заголовок не находит, поэтому прокручиваем сами.
function scrollToHash() {
    const anchor = decodeURIComponent(location.hash.slice(1));
    if (anchor) setTimeout(() => document.getElementById(anchor)?.scrollIntoView());
}

onMounted(() => {
    window.addEventListener('scroll', onScroll, { passive: true });
    updateActive();
    scrollToHash();
});
onUnmounted(() => window.removeEventListener('scroll', onScroll));
watch(() => props.lesson.slug, () => nextTick(() => { updateActive(); scrollToHash(); }));
</script>

<template>
    <Head :title="lesson.title" />
    <div class="page grid gap-x-10 py-8 sm:py-10 lg:grid-cols-[13rem_minmax(0,1fr)] xl:grid-cols-[13rem_minmax(0,1fr)_13rem]">
        <nav class="hidden lg:block" aria-label="Уроки темы">
            <div class="sticky top-22 max-h-[calc(100dvh-7rem)] overflow-y-auto text-[15px]">
                <Link :href="topicUrl(topic.slug)" class="font-bold hover:text-pen">{{ topic.name }}</Link>
                <ol class="mt-3 space-y-0.5">
                    <li v-for="(l, i) in lessons" :key="l.slug">
                        <Link
                            :href="lessonUrl(l.slug)"
                            class="flex gap-2.5 rounded-md px-2 py-2 leading-snug"
                            :class="l.slug === lesson.slug ? 'bg-accent-soft font-semibold' : 'text-muted hover:text-ink'"
                            :aria-current="l.slug === lesson.slug ? 'page' : undefined"
                        ><span class="tabular-nums">{{ i + 1 }}</span>{{ l.title }}</Link>
                    </li>
                </ol>
            </div>
        </nav>

        <div class="min-w-0">
            <Link :href="topicUrl(topic.slug)" class="link text-[15px] lg:hidden">{{ topic.name }}</Link>
            <article class="sheet mt-4 px-5 py-7 sm:px-9 sm:py-9 lg:mt-0">
                <h1 class="text-3xl leading-tight font-extrabold tracking-tight sm:text-4xl">{{ lesson.title }}</h1>
                <details v-if="sections.length > 2" class="mt-5 border-y border-line py-1 xl:hidden">
                    <summary class="py-2 font-medium">Содержание урока</summary>
                    <ul class="pb-3"><li v-for="s in sections" :key="s.anchor"><a :href="`#${s.anchor}`" class="link inline-block py-1.5">{{ s.title }}</a></li></ul>
                </details>
                <div class="prose mt-7 max-w-[70ch] text-[17px]" v-html="html" />
            </article>

            <section v-if="theory.length" class="mt-10">
                <h2 class="text-2xl font-bold tracking-tight">Вопросы по уроку</h2>
                <p class="mt-1 text-muted">Ответьте вслух, потом сверьтесь.</p>
                <ul class="sheet mt-4 divide-y divide-line px-5 sm:px-7"><LessonQuestion v-for="q in theory" :key="q.key" :question="q" /></ul>
            </section>

            <section v-if="tasks.length" class="mt-10">
                <h2 class="text-2xl font-bold tracking-tight">Задания по уроку</h2>
                <ul class="sheet mt-4 divide-y divide-line px-5 sm:px-7"><QuestionRow v-for="q in tasks" :key="q.key" :question="{ ...q, flagged: Boolean(q.flag) }" /></ul>
            </section>

            <div class="mt-8 flex flex-wrap items-center gap-4">
                <Link v-if="next" :href="lessonUrl(next.slug)" class="btn-primary">Следующий урок: {{ next.title }}</Link>
                <Link v-else :href="topicUrl(topic.slug)" class="btn-primary">К вопросам темы «{{ topic.name }}»</Link>
            </div>
        </div>

        <nav v-if="sections.length > 1" class="hidden xl:block" aria-label="Содержание урока">
            <div class="sticky top-22 text-sm">
                <p class="font-bold">В этом уроке</p>
                <ul class="mt-2 border-l-2 border-line">
                    <li v-for="s in sections" :key="s.anchor">
                        <a :href="`#${s.anchor}`" class="-ml-0.5 block border-l-2 py-1.5 pl-3 leading-snug" :class="s.anchor === active ? 'border-accent font-semibold' : 'border-transparent text-muted hover:text-ink'">{{ s.title }}</a>
                    </li>
                </ul>
            </div>
        </nav>
    </div>
</template>
