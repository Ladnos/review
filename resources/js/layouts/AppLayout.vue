<script setup>
import { Link, usePage } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import AppIcon from '../components/AppIcon.vue';
import { url } from '../lib/site';
import { saveFailed } from '../lib/study';

const NAV = [
    { icon: 'today', label: 'Сегодня', path: '/', pages: ['DayPage', 'PlanFinishedPage'] },
    { icon: 'plan', label: 'План', path: '/plan', pages: ['PlanPage'] },
    { icon: 'topics', label: 'Теория', path: '/topics', pages: ['TopicsPage', 'TopicPage', 'LessonPage'] },
    { icon: 'questions', label: 'Вопросы', path: '/questions', pages: ['QuestionsPage', 'QuestionPage'] },
    { icon: 'progress', label: 'Прогресс', path: '/progress', pages: ['ProgressPage'] },
];

const page = usePage();
const component = computed(() => page.component);
const theme = ref(document.documentElement.dataset.theme);

function toggleTheme() {
    theme.value = theme.value === 'dark' ? 'light' : 'dark';
    document.documentElement.dataset.theme = theme.value;
    localStorage.setItem('prep:theme', theme.value);
}
</script>

<template>
    <div class="flex min-h-dvh flex-col pb-16 md:pb-0">
        <a href="#main" class="sr-only z-50 bg-sheet px-4 py-3 focus:not-sr-only focus:fixed focus:top-2 focus:left-2">К содержанию</a>
        <header class="on-cover sticky top-0 z-30 bg-cover-deep text-on-cover">
            <div class="page flex h-14 items-center gap-6">
                <Link :href="url('/')" class="text-lg font-bold tracking-tight whitespace-nowrap">К собесу</Link>
                <nav class="hidden h-full gap-1 md:flex" aria-label="Разделы">
                    <Link
                        v-for="item in NAV"
                        :key="item.path"
                        :href="url(item.path)"
                        class="flex items-center border-b-3 px-3 pt-0.75 text-[15px]"
                        :class="item.pages.includes(component) ? 'border-on-cover font-semibold' : 'border-transparent text-on-cover-muted hover:text-on-cover'"
                        :aria-current="item.pages.includes(component) ? 'page' : undefined"
                    >{{ item.label }}</Link>
                </nav>
                <div class="ml-auto flex items-center gap-1">
                    <Link :href="url('/connect')" class="flex min-h-11 items-center gap-2 px-2 text-[15px] text-on-cover-muted hover:text-on-cover" :aria-current="component === 'ConnectPage' ? 'page' : undefined">
                        <AppIcon name="agent" class="size-5" />
                        <span class="hidden sm:inline">Подключить агента</span><span class="sm:hidden">Агент</span>
                    </Link>
                    <button type="button" class="flex size-11 items-center justify-center text-on-cover-muted hover:text-on-cover" :aria-label="theme === 'dark' ? 'Светлая тема' : 'Тёмная тема'" @click="toggleTheme">
                        <AppIcon :name="theme === 'dark' ? 'sun' : 'moon'" class="size-5" />
                    </button>
                </div>
            </div>
        </header>

        <p v-if="saveFailed" role="alert" class="bg-note">
            <span class="page flex items-center gap-4 py-2 text-[15px]">
                Отметка не сохранилась. Проверьте, что сервер запущен, и поставьте её ещё раз.
                <button type="button" class="link min-h-9" @click="saveFailed = false">Понятно</button>
            </span>
        </p>

        <main id="main" class="flex-1" tabindex="-1"><slot /></main>

        <nav class="fixed inset-x-0 bottom-0 z-30 flex border-t border-line bg-sheet pb-[env(safe-area-inset-bottom)] md:hidden" aria-label="Разделы">
            <Link
                v-for="item in NAV"
                :key="item.path"
                :href="url(item.path)"
                class="flex h-16 flex-1 flex-col items-center justify-center gap-1 text-xs"
                :class="item.pages.includes(component) ? 'font-semibold text-accent' : 'text-muted'"
                :aria-current="item.pages.includes(component) ? 'page' : undefined"
            ><AppIcon :name="item.icon" class="size-6" />{{ item.label }}</Link>
        </nav>
    </div>
</template>
