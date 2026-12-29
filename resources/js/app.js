import { createInertiaApp } from '@inertiajs/vue3';
import AppLayout from './layouts/AppLayout.vue';
import { isStatic, modernUrl } from './lib/site';

const pages = import.meta.glob('./pages/*.vue');

async function start() {
    // Закладки старой версии вида #/lessons/php/01-modern.
    const modern = modernUrl(location.hash);
    if (modern) {
        location.replace(modern);
        return;
    }

    // На GitHub Pages сервера нет: страницы лежат готовыми файлами, отметки хранит браузер.
    const options = isStatic ? await import('./lib/static-client').then((m) => m.staticOptions()) : {};

    await createInertiaApp({
        title: (title) => (title ? `${title} | Подготовка к собесу` : 'Подготовка к собесу'),
        resolve: async (name) => {
            const page = (await pages[`./pages/${name}.vue`]()).default;
            page.layout ??= AppLayout;
            return page;
        },
        progress: { color: 'var(--accent)' },
        ...options,
    });
}

start().catch((error) => {
    document.getElementById('app').textContent = 'Страница не загрузилась. Проверьте интернет и обновите её.';
    throw error;
});
