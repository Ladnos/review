<script setup>
import { computed } from 'vue';

const props = defineProps({ value: { type: Number, required: true }, max: { type: Number, required: true } });
const percent = computed(() => (props.max ? (props.value / props.max) * 100 : 0));
</script>

<template>
    <div class="h-1.5 overflow-hidden rounded-full bg-line">
        <div class="h-full rounded-full bg-accent transition-[width]" :style="{ width: `${percent}%` }" />
    </div>
</template>
