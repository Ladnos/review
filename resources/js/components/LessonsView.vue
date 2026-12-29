<script setup>
import { computed, nextTick, watch } from 'vue';
import { renderMarkdown } from '../markdown';

const props = defineProps({ path: String, lessons: Array, categories: Array });

// Адрес «php/01-modern/строгие-типы»: урок и, если пришли из вопроса, раздел.
const slug = computed(() => props.path.split('/').slice(0, 2).join('/'));
const index = computed(() => props.lessons.findIndex((l) => l.slug === slug.value));
const lesson = computed(() => props.lessons[index.value] ?? null);
const next = computed(() => (lesson.value ? ordered.value[ordered.value.indexOf(lesson.value) + 1] ?? null : null));
const html = computed(() => (lesson.value ? renderMarkdown(lesson.value.body) : ''));

const topics = computed(() => props.categories
    .map((c) => ({ name: c.name, lessons: props.lessons.filter((l) => l.topic === c.slug) }))
    .filter((topic) => topic.lessons.length));
const ordered = computed(() => topics.value.flatMap((topic) => topic.lessons));

watch(() => props.path, async (path) => {
    const anchor = path.split('/')[2];
    await nextTick();
    if (anchor) document.getElementById(anchor)?.scrollIntoView();
}, { immediate: true, flush: 'post' });
</script>

<template>
    <article v-if="lesson" class="mx-auto max-w-3xl px-4 py-6 sm:px-6">
        <a href="#/lessons" class="text-sm text-indigo-600 hover:underline dark:text-indigo-400">Все уроки</a>
        <h1 class="mt-3 text-2xl font-semibold leading-snug">{{ lesson.title }}</h1>
        <div class="answer mt-5" v-html="html" />
        <a v-if="next" :href="`#/lessons/${next.slug}`" class="mt-10 block rounded-xl border border-slate-200 bg-white px-4 py-3 hover:border-indigo-400 dark:border-slate-800 dark:bg-slate-900">
            <span class="block text-sm text-slate-500 dark:text-slate-400">Следующий урок</span>
            {{ next.title }}
        </a>
    </article>

    <div v-else class="mx-auto max-w-3xl px-4 py-6 sm:px-6">
        <h1 class="text-2xl font-semibold">Теория</h1>
        <section v-for="topic in topics" :key="topic.name" class="mt-6">
            <h2 class="font-semibold">{{ topic.name }}</h2>
            <ul class="mt-1 divide-y divide-slate-200 dark:divide-slate-800">
                <li v-for="l in topic.lessons" :key="l.slug">
                    <a :href="`#/lessons/${l.slug}`" class="block py-2.5 text-indigo-600 hover:underline dark:text-indigo-400">{{ l.title }}</a>
                </li>
            </ul>
        </section>
    </div>
</template>
