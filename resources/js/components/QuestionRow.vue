<script setup>
import { Link } from '@inertiajs/vue3';
import { computed } from 'vue';
import { LEVELS, TYPES, duration } from '../lib/questions';
import { questionUrl } from '../lib/site';
import { useStudy } from '../lib/study';
import MarkBox from './MarkBox.vue';

/** Строка списка: отметка «выучено», название и сложность. Ответа здесь нет, он на странице вопроса. */
const props = defineProps({ question: { type: Object, required: true }, topic: { type: String, default: null }, highlight: { type: String, default: '' } });
const { learned, markQuestion } = useStudy();

const done = computed(() => learned.value.has(props.question.key));
const details = computed(() => [
    props.topic,
    props.question.type !== 'theory' && TYPES[props.question.type],
    LEVELS[props.question.level],
    props.question.minutes && duration(props.question.minutes),
].filter(Boolean).join(', '));

// Делим название на части, чтобы подсветить найденное без v-html.
const parts = computed(() => {
    const { title } = props.question;
    if (!props.highlight) return [title];
    const at = title.toLowerCase().indexOf(props.highlight);
    if (at === -1) return [title];
    const end = at + props.highlight.length;
    return [title.slice(0, at), title.slice(at, end), title.slice(end)];
});
</script>

<template>
    <li class="flex gap-4 py-3.5">
        <MarkBox :checked="done" :label="`Выучено: ${question.title}`" @change="markQuestion(question.key, $event)" />
        <Link :href="questionUrl(question.key)" class="group min-w-0 flex-1">
            <span class="leading-snug font-medium group-hover:text-pen group-hover:underline group-hover:underline-offset-4" :class="done && 'text-muted'">{{ parts[0] }}<mark v-if="parts[1]" class="bg-[#ffe28a] text-[#17212b]">{{ parts[1] }}</mark>{{ parts[2] }}</span>
            <span class="mt-0.5 block text-sm text-muted">{{ details }}<template v-if="question.flagged">. <span class="text-mid">Ответ под вопросом</span></template></span>
        </Link>
    </li>
</template>
