<script setup>
import { computed } from 'vue';

const props = defineProps({ value: Number, max: Number });
const percent = computed(() => (props.max ? Math.round((props.value / props.max) * 100) : 0));
</script>

<template>
    <div class="h-2 overflow-hidden rounded-full bg-slate-200 dark:bg-slate-800">
        <div class="h-full rounded-full bg-emerald-500 transition-all" :style="{ width: percent + '%' }" />
    </div>
</template>
