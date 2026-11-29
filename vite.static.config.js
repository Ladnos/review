// Сборка статической версии для GitHub Pages: npm run build:static → dist-static/
import { defineConfig } from 'vite';
import vue from '@vitejs/plugin-vue';
import tailwindcss from '@tailwindcss/vite';
import { resolve } from 'node:path';

export default defineConfig({
    root: resolve(import.meta.dirname, 'static'),
    base: './',
    define: { 'import.meta.env.VITE_STATIC': JSON.stringify('true') },
    plugins: [vue(), tailwindcss()],
    build: {
        outDir: resolve(import.meta.dirname, 'dist-static'),
        emptyOutDir: true,
    },
});
