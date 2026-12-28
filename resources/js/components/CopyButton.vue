<script setup>
import { ref } from 'vue';

const props = defineProps({ text: { type: [String, Function], required: true }, label: String });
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
    <button type="button" class="btn-secondary" @click="copy">
        {{ state === 'done' ? 'Скопировано, вставьте в чат' : state === 'failed' ? 'Браузер не дал скопировать' : label }}
    </button>
</template>
