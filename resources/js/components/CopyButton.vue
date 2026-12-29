<script setup>
import { ref } from 'vue';

const props = defineProps({ text: { type: [String, Function], required: true }, label: { type: String, required: true } });
const state = ref('idle'); // idle | done | failed

async function copy() {
    try {
        await navigator.clipboard.writeText(typeof props.text === 'function' ? props.text() : props.text);
        state.value = 'done';
    } catch {
        state.value = 'failed';
    }
    setTimeout(() => { state.value = 'idle'; }, 2500);
}
</script>

<template>
    <button type="button" class="btn-secondary" aria-live="polite" @click="copy">
        {{ state === 'done' ? 'Скопировано' : state === 'failed' ? 'Браузер не дал скопировать' : label }}
    </button>
</template>
