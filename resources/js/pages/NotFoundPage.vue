<script setup>
import { Head, Link } from '@inertiajs/vue3';
import { url } from '../lib/site';
</script>

<template>
    <Head title="Страницы нет" />
    <div class="page py-16">
        <h1 class="page-title">Такой страницы нет</h1>
        <p class="mt-4 max-w-[60ch] text-lg">Возможно, вопрос переформулировали и адрес изменился. Найдите его поиском.</p>
        <Link :href="url('/questions')" class="btn-primary mt-8">Искать вопрос</Link>
    </div>
</template>
