<script setup>
import { Head, Link } from '@inertiajs/vue3';
import { computed } from 'vue';
import NotebookCover from '../components/NotebookCover.vue';
import ProgressLine from '../components/ProgressLine.vue';
import { plural } from '../lib/questions';
import { topicOf, topicUrl } from '../lib/site';
import { useStudy } from '../lib/study';
import { onShelves } from '../lib/topics';

const props = defineProps({ topics: Array });
const { learned } = useStudy();

const shelves = computed(() => onShelves(props.topics));
const learnedByTopic = computed(() => {
    const counts = {};
    learned.value.forEach((key) => { counts[topicOf(key)] = (counts[topicOf(key)] ?? 0) + 1; });
    return counts;
});
const learnedIn = (topic) => learnedByTopic.value[topic.slug] ?? 0;
</script>

<template>
    <Head title="Теория" />
    <div class="page py-8 sm:py-10">
        <h1 class="page-title">Теория</h1>
        <p class="mt-3 max-w-[65ch] text-muted">Откройте тему, прочитайте урок и сразу ответьте на вопросы по нему.</p>

        <div class="mt-9 grid gap-x-6 gap-y-10 lg:grid-cols-6">
            <section v-for="shelf in shelves" :key="shelf.name" class="shelf" :style="{ '--size': Math.min(shelf.topics.length, 6) }">
                <h2 class="text-xl font-bold">{{ shelf.name }}</h2>
                <ul class="covers mt-4 grid grid-cols-2 gap-x-4 gap-y-7 sm:grid-cols-3 sm:gap-x-6">
                    <li v-for="topic in shelf.topics" :key="topic.slug">
                        <Link :href="topicUrl(topic.slug)" class="group block">
                            <NotebookCover :slug="topic.slug" :name="topic.name" class="transition-transform group-hover:-translate-y-1" />
                            <span class="mt-3 block text-sm text-muted">{{ topic.lessons ? `${plural(topic.lessons, 'урок', 'урока', 'уроков')}, ` : '' }}{{ plural(topic.questions, 'вопрос', 'вопроса', 'вопросов') }}</span>
                            <ProgressLine class="mt-2" :value="learnedIn(topic)" :max="topic.questions" />
                            <span class="mt-1.5 block text-sm text-muted">{{ learnedIn(topic) ? `Выучено ${learnedIn(topic)}` : 'Ещё не начато' }}</span>
                        </Link>
                    </li>
                </ul>
            </section>
        </div>
    </div>
</template>

<style scoped>
/* Короткие полки стоят рядом: полка занимает столько колонок, сколько в ней тетрадей */
@media (width >= 64rem) {
    .shelf { grid-column: span var(--size); }
    .covers { grid-template-columns: repeat(var(--size), minmax(0, 1fr)); }
}
</style>
