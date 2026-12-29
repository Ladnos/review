<script setup>
import AppIcon from './AppIcon.vue';

/** Клетка с галочкой: день пройден, вопрос выучен. */
const props = defineProps({ checked: Boolean, label: { type: String, required: true } });
const emit = defineEmits(['change']);

// Галочку ставит только сохранённое состояние: если сервер не ответил, клетка останется как была.
function change(event) {
    const { checked } = event.target;
    event.target.checked = props.checked;
    emit('change', checked);
}
</script>

<template>
    <label class="relative flex size-6 shrink-0 items-center justify-center">
        <input
            type="checkbox"
            class="peer absolute -inset-2 cursor-pointer appearance-none"
            :checked="checked"
            :aria-label="label"
            @change="change"
        >
        <span class="pointer-events-none flex size-6 items-center justify-center rounded border-2 border-line-strong text-transparent peer-checked:border-accent peer-checked:bg-accent peer-checked:text-on-accent">
            <AppIcon name="check" class="size-4 [stroke-width:3.2]" />
        </span>
    </label>
</template>
