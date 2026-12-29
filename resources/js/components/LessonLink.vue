<script setup>
import { computed } from 'vue';
import { lessonAnchor } from '../markdown';

/** Ссылка на раздел урока, где объяснён вопрос. lesson: «php/01-modern#Строгие типы». */
const props = defineProps({ lesson: String });
const section = computed(() => props.lesson.slice(props.lesson.indexOf('#') + 1));
const href = computed(() => `#/lessons/${props.lesson.split('#')[0]}/${lessonAnchor(section.value)}`);
</script>

<template>
    <a :href="href" class="text-indigo-600 hover:underline dark:text-indigo-400">Прочитать в теории: {{ section }}</a>
</template>
