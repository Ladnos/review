<script setup>
import { ref } from 'vue';
import QuestionCard from './QuestionCard.vue';

const props = defineProps({ question: Object, categories: Array });
const emit = defineEmits(['learned']);
const open = ref(props.question?.type !== 'theory');
</script>

<template>
    <div class="mx-auto max-w-3xl px-4 py-6 sm:px-6">
        <a href="#/questions" class="mb-4 inline-block text-sm text-indigo-600 hover:underline dark:text-indigo-400">Все задания</a>
        <QuestionCard
            v-if="question"
            :question="question"
            :category="categories.find((c) => c.id === question.category_id)?.name"
            :open="open"
            @toggle="open = !open"
            @learned="emit('learned', question, $event)"
        />
        <p v-else class="text-slate-500">Такого задания нет.</p>
    </div>
</template>
