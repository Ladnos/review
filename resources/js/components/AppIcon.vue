<script setup>
defineProps({ name: { type: String, required: true } });

const PATHS = {
    today: 'M4 6h16v14H4zM4 10h16M8 3v4M16 3v4M9 15l2 2 4-4',
    plan: 'M12 6v14M3 5h6a3 3 0 0 1 3 3 3 3 0 0 1 3-3h6v13h-6a3 3 0 0 0-3 2 3 3 0 0 0-3-2H3z',
    topics: 'M6 3h13v18H6a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2zM8 3v18M11 8h5',
    questions: 'M4 5h16v12H9l-5 4zM9.5 9.5a2.5 2.5 0 1 1 3 2.4c-.4.1-.5.4-.5.8M12 14.7v.1',
    progress: 'M4 20h16M6 16v-4M11 16V8M16 16V4',
    agent: 'M7 8V4M17 8V4M5 8h14v4a7 7 0 0 1-14 0zM12 19v3',
    check: 'M5 12.5l4.5 4.5L19 7.5',
    sun: 'M12 8a4 4 0 1 0 0 8 4 4 0 0 0 0-8zM12 2v2M12 20v2M2 12h2M20 12h2M5 5l1.4 1.4M17.6 17.6L19 19M19 5l-1.4 1.4M6.4 17.6L5 19',
    moon: 'M20 14.5A8.5 8.5 0 1 1 9.5 4 7 7 0 0 0 20 14.5z',
    lesson: 'M5 4h14v16H5zM9 9h6M9 13h6',
};
</script>

<template>
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
        <path :d="PATHS[name]" />
    </svg>
</template>
