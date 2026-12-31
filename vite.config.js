import tailwindcss from '@tailwindcss/postcss';
import vue from '@vitejs/plugin-vue';
import { mkdirSync, mkdtempSync, readFileSync, readdirSync, renameSync, rmSync, statSync, unlinkSync, utimesSync } from 'node:fs';
import { dirname, join } from 'node:path';
import { fileURLToPath } from 'node:url';
import { defineConfig } from 'vite';
import { globalRuntime } from './resources/js/global-runtime.mjs';

const manifest = 'manifest.json';

// A replaced file stays this long: open pages and the phone app still ask for it.
const keptFor = 14 * 24 * 60 * 60 * 1000;
const hashedName = /-[\w-]{8}\.\w+$/;

// The files the published manifest points at, or null when there is none to read.
function publishedFiles(destination) {
    try {
        const entries = Object.values(JSON.parse(readFileSync(join(destination, manifest), 'utf8')));
        return entries.flatMap(entry => [entry.file, ...(entry.css ?? []), ...(entry.assets ?? [])]);
    } catch {
        return null;
    }
}

// The age of a replaced file counts from now, not from the build that wrote it.
function touch(destination, files) {
    const now = new Date();
    for (const file of files) {
        try {
            utimesSync(join(destination, file), now, now);
        } catch {
            // A file that is already gone must not fail the build.
        }
    }
}

// Removes hashed files that no kept list names and that are older than the grace period.
function prune(destination, keep, warn) {
    try {
        const assets = join(destination, 'assets');
        const oldest = Date.now() - keptFor;
        for (const entry of readdirSync(assets, { withFileTypes: true })) {
            if (!entry.isFile() || !hashedName.test(entry.name) || keep.has(`assets/${entry.name}`)) continue;
            const path = join(assets, entry.name);
            if (statSync(path).mtimeMs < oldest) unlinkSync(path);
        }
    } catch (error) {
        warn(`Old build files were not removed: ${error.message}`);
    }
}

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
            const previous = publishedFiles(destination);
            if (previous) touch(destination, previous);
            for (const file of Object.keys(bundle)) {
                if (file !== manifest) publish(file);
            }
            // Only advertise the new URLs after all chunks and styles are ready.
            publish(manifest);
            cleanup();
            if (previous) prune(destination, new Set([...Object.keys(bundle), ...previous]), message => this.warn(message));
        },
        closeBundle: cleanup,
    };
}

// Builds the application entries loaded through @vite().
export default defineConfig({
    base: '/build/',
    publicDir: false,
    plugins: [
        globalRuntime(),
        vue({
            template: {
                transformAssetUrls: false,
                compilerOptions: {
                    // Elements of the application's and the package's scripts, and the emoji picker: not components.
                    isCustomElement: tag => ['wc-picker', 'wc-admin-chart', 'wc-admin-reveal', 'emoji-picker'].includes(tag),
                    // Blade keeps the line breaks between elements, and inline gaps are made of them.
                    whitespace: 'preserve',
                },
            },
        }),
        publishApplication(),
    ],
    css: {
        // app.scss is the only style file and ships with the package, where the host's own
        // Tailwind file imports it. These lines are what the application adds around it.
        preprocessorOptions: {
            scss: {
                additionalData: [
                    "@import 'tailwindcss/index.css';",
                    "@source '../../app/views/**/*.blade.php';",
                    "@source '../js/app-ui/**/*.{vue,ts}';",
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
            input: [
                'resources/css/app.scss', 'resources/js/app.js', 'resources/js/app-ui/index.ts',
                'resources/js/auth.ts', 'resources/js/profile.ts',
            ],
        },
    },
});
