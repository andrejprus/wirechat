import tailwindcss from '@tailwindcss/postcss';
import { mkdirSync, mkdtempSync, renameSync, rmSync } from 'node:fs';
import { dirname, join } from 'node:path';
import { fileURLToPath } from 'node:url';
import { defineConfig } from 'vite';

const manifest = 'manifest.json';

// Write into a fresh directory on the same filesystem. Even an unchanged
// hashed script can otherwise be truncated while an open page is loading it.
function publishApplication() {
    let destination, pending;
    const cleanup = () => {
        if (pending) rmSync(pending, { recursive: true, force: true });
        pending = undefined;
    };
    return {
        name: 'wirechat-publish-application',
        apply: (config, env) => env.command === 'build' && config.build?.write !== false,
        outputOptions(options) {
            destination = options.dir;
            mkdirSync(destination, { recursive: true });
            pending = mkdtempSync(join(destination, '.vite-'));
            return { ...options, dir: pending };
        },
        writeBundle(options, bundle) {
            const publish = file => {
                const path = join(destination, file);
                mkdirSync(dirname(path), { recursive: true });
                renameSync(join(options.dir, file), path);
            };
            for (const file of Object.keys(bundle)) {
                if (file !== manifest) publish(file);
            }
            // Only advertise the new URLs after all chunks and styles are ready.
            publish(manifest);
            cleanup();
        },
        closeBundle: cleanup,
    };
}

// Builds the application entries loaded through @vite().
export default defineConfig({
    base: '/build/',
    publicDir: false,
    plugins: [publishApplication()],
    css: {
        // app.scss is the only style file and ships with the package, where the host's own
        // Tailwind file imports it. These lines are what the application adds around it.
        preprocessorOptions: {
            scss: {
                additionalData: [
                    "@import 'tailwindcss/index.css';",
                    "@source '../../app/views/**/*.blade.php';",
                    // The package layout toggles the "dark" class on <html>.
                    '@custom-variant dark (&:where(.dark, .dark *));',
                    '',
                ].join('\n'),
            },
        },
        // Runs after Sass. The @tailwindcss/vite plugin only reads .css files.
        postcss: {
            plugins: [tailwindcss({ base: fileURLToPath(new URL('./app/views/', import.meta.url)) })],
        },
    },
    build: {
        outDir: 'public/build',
        // Pages already rendered by Blade can still request the previous hashed files.
        emptyOutDir: false,
        manifest,
        rollupOptions: {
            input: ['resources/css/app.scss', 'resources/js/app.js', 'resources/js/auth.ts', 'resources/js/profile.ts'],
        },
    },
});
