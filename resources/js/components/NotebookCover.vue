<script setup>
import { coverColor } from '../lib/topics';

/** Обложка темы — школьная тетрадь: цвет зависит от полки каталога. */
defineProps({ slug: { type: String, required: true }, name: { type: String, required: true } });

const COLORS = {
    green: '#1a6049',
    red: '#93303a',
    blue: '#29548f',
    slate: '#4a5a68',
    teal: '#1d6a78',
    ochre: '#8a5a14',
    violet: '#5f478f',
};
</script>

<template>
    <div class="cover relative aspect-square sm:aspect-4/5 rounded-r-md rounded-l-xs p-3 pl-6" :style="{ backgroundColor: COLORS[coverColor(slug)] }">
        <div class="flex min-h-[46%] flex-col rounded-xs bg-white px-2.5 pt-2.5 pb-3 text-[#17212b]">
            <span class="text-[15px] leading-tight font-bold hyphens-auto wrap-break-word">{{ name }}</span>
            <span class="mt-auto space-y-1.5 pt-3" aria-hidden="true">
                <span class="block h-px bg-[#b9c9d5]" /><span class="block h-px bg-[#b9c9d5]" />
            </span>
        </div>
    </div>
</template>

<style scoped>
/* Корешок и две скрепки */
.cover::before { content: ''; position: absolute; inset: 0 auto 0 0; width: 12px; background: rgb(0 0 0 / 0.2); border-radius: 2px 0 0 2px; }
.cover::after {
    content: ''; position: absolute; left: 5px; top: 22%; bottom: 22%; width: 2px;
    background: linear-gradient(#e9eef2 14px, transparent 14px calc(100% - 14px), #e9eef2 calc(100% - 14px));
}
</style>
