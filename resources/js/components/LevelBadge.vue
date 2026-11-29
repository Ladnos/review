<script setup>
defineProps({ level: String });

const styles = {
    junior: 'bg-sky-100 text-sky-700 dark:bg-sky-950 dark:text-sky-300',
    middle: 'bg-amber-100 text-amber-700 dark:bg-amber-950 dark:text-amber-300',
    senior: 'bg-rose-100 text-rose-700 dark:bg-rose-950 dark:text-rose-300',
};
</script>

<template>
    <span class="rounded-md px-1.5 py-0.5 text-xs font-medium capitalize" :class="styles[level]">{{ level }}</span>
</template>
