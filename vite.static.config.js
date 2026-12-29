// Сборка статической версии для GitHub Pages: php artisan site:export && npm run build:static → dist-static/
import { copyFileSync, globSync } from 'node:fs';
import { defineConfig } from 'vite';
import vue from '@vitejs/plugin-vue';
import tailwindcss from '@tailwindcss/vite';
import { dirname, resolve } from 'node:path';

const outDir = resolve(import.meta.dirname, 'dist-static');
const base = process.env.SITE_BASE ?? '/review';

/** Одна и та же index.html лежит рядом с каждой page.json, чтобы прямые ссылки открывались без сервера. */
const pageShells = {
    name: 'page-shells',
    closeBundle() {
        const shell = `${outDir}/index.html`;
        globSync(`${outDir}/*/**/page.json`).forEach((page) => copyFileSync(shell, `${dirname(page)}/index.html`));
        copyFileSync(shell, `${outDir}/404.html`);
    },
};

export default defineConfig({
    root: resolve(import.meta.dirname, 'static'),
    base: `${base}/`,
    define: {
        'import.meta.env.VITE_STATIC': JSON.stringify('true'),
        'import.meta.env.VITE_SITE_BASE': JSON.stringify(base),
    },
    plugins: [vue(), tailwindcss(), pageShells],
    build: { outDir, emptyOutDir: true },
});
