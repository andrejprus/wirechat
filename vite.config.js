import tailwindcss from '@tailwindcss/postcss';
import { fileURLToPath } from 'node:url';
import { defineConfig } from 'vite';

// Builds the application entries loaded through @vite().
export default defineConfig({
    base: '/build/',
    publicDir: false,
    css: {
        // Runs after Sass. The @tailwindcss/vite plugin only reads .css files.
        postcss: {
            plugins: [tailwindcss({ base: fileURLToPath(new URL('./app/views/', import.meta.url)) })],
        },
    },
    build: {
        outDir: 'public/build',
        emptyOutDir: true,
        manifest: 'manifest.json',
        rollupOptions: {
            input: ['resources/css/application.scss', 'resources/js/app.js', 'resources/js/auth.ts', 'resources/js/profile.ts'],
        },
    },
});
