<script setup>
import { Head, Link } from '@inertiajs/vue3';
import { url } from '../lib/site';
</script>

<template>
    <Head title="План пройден" />
    <div class="page py-16">
        <h1 class="page-title">План пройден</h1>
        <p class="mt-4 max-w-[60ch] text-lg">Дальше держите форму: повторяйте вопросы, у которых подошёл срок, и раз в неделю проводите мок-собеседование.</p>
        <Link :href="url('/questions')" class="btn-primary mt-8">Открыть вопросы</Link>
    </div>
</template>
