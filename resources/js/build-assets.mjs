// Include the generated dist/ directory in the release. Applications install
// these prebuilt files with `vendor:publish --tag=wirechat-assets`.
import { createHash } from 'node:crypto';
import { existsSync, mkdirSync, readFileSync, renameSync, rmSync, writeFileSync } from 'node:fs';
import { dirname } from 'node:path';
import { fileURLToPath } from 'node:url';
import { build } from 'vite';
import { pickerData } from './build-emoji.mjs';

const modules = fileURLToPath(new URL('../../node_modules/', import.meta.url));
const dist = fileURLToPath(new URL('../../dist/', import.meta.url));
const published = fileURLToPath(new URL('../../public/vendor/wirechat/', import.meta.url));
const read = (file) => readFileSync(modules + file, 'utf8');

// Both directories can be serving active requests. Finish generation and
// validation before replacing any file, without clearing either directory.
const assets = new Map();

async function bundle(file, lib, plugins = [], define = {}) {
    const result = await build({
        configFile: false,
        logLevel: 'warn',
        publicDir: false,
        plugins,
        define,
        build: {
            write: false,
            lib,
            minify: 'oxc',
            sourcemap: false,
            rolldownOptions: { output: { codeSplitting: false } },
        },
    });
    const output = [result].flat().flatMap(build => build.output);
    const [chunk] = output;
    if (output.length !== 1 || chunk.type !== 'chunk' ||
        chunk.imports.length || chunk.dynamicImports.length || chunk.map || chunk.code.includes('sourceMappingURL')) {
        throw new Error(`Expected one standalone script for ${file}`);
    }
    assets.set(file, chunk.code);
}

// Both upstream modules have a network fallback. The chat supplies an explicit
// asset URL for subdirectory installs. Keep the defaults local as well.
function localEmojiData(fallback) {
    const defaultSource = /const DEFAULT_DATA_SOURCE = '[^']*';/;
    let replaced = 0;
    return {
        name: 'local-emoji-data',
        transform(code, id) {
            if (!id.includes('/emoji-picker-element/') || !defaultSource.test(code)) return null;
            replaced++;
            return code.replace(defaultSource, `const DEFAULT_DATA_SOURCE = ${fallback};`);
        },
        buildEnd(error) {
            if (!error && replaced !== 2) throw new Error(`Expected 2 emoji data URLs, replaced ${replaced}`);
        },
    };
}

// Loaded by the runtime when a picker is first opened. A classic script, so
// that another asset origin needs no CORS and a failed load can be repeated.
await bundle('emoji/picker.min.js', {
    entry: modules + 'emoji-picker-element/index.js',
    name: 'Wirechat_emoji',
    formats: ['iife'],
}, [localEmojiData("document.currentScript?.src.replace(/[^/]*$/, 'data.json') || '/vendor/wirechat/emoji/data.json'")]);

// Drawing and encoding are first needed when compressing or editing a photo.
await bundle('photo/tools.min.js', {
    entry: fileURLToPath(new URL('./wirechat/photo-tools.ts', import.meta.url)),
    name: 'Wirechat_photo',
    formats: ['iife'],
});

// Only the secret conversation page needs its controller and storage code.
await bundle('secret/chat.min.js', {
    entry: fileURLToPath(new URL('./wirechat/secret-entry.ts', import.meta.url)),
    name: 'Wirechat_secret',
    formats: ['iife'],
});

// The chat page and any number of widgets share this one classic script.
// The host supplies Livewire, Alpine and optional Echo.
const version = file => JSON.stringify(createHash('sha256').update(assets.get(file)).digest('hex').slice(0, 8));
await bundle('wirechat.min.js', {
    entry: fileURLToPath(new URL('./wirechat.ts', import.meta.url)),
    name: 'Wirechat',
    formats: ['iife'],
}, [], {
    __WIRECHAT_PICKER_VERSION__: version('emoji/picker.min.js'),
    __WIRECHAT_PHOTO_VERSION__: version('photo/tools.min.js'),
    __WIRECHAT_SECRET_VERSION__: version('secret/chat.min.js'),
});

// Guest pages only need the small theme initializer. Keep the previous picker
// URL for published views that import it directly.
await bundle('appearance.js', {
    entry: fileURLToPath(new URL('./appearance-script.ts', import.meta.url)),
    name: 'Wirechat_appearance',
    formats: ['iife'],
});
await bundle('emoji/picker.js', {
    entry: modules + 'emoji-picker-element/index.js',
    formats: ['es'],
}, [localEmojiData("import.meta.url.replace(/[^/]*$/, 'data.json')")]);

for (const [name, file] of Object.entries(pickerData)) {
    assets.set(`emoji/${name}`, readFileSync(file));
}

// Figtree, woff2 only, in the weights the layout uses.
const css = ['400', '500', '600']
    .map((weight) => read(`@fontsource/figtree/${weight}.css`))
    .join('\n')
    .replace(/, url\([^)]*\.woff\) format\('woff'\)/g, '');

for (const [, file] of css.matchAll(/url\(\.\/files\/([^)]+)\)/g)) {
    assets.set(`fonts/${file}`, readFileSync(`${modules}@fontsource/figtree/files/${file}`));
}

assets.set('fonts/figtree.css', css.replaceAll('url(./files/', 'url(./'));

const versions = {};
for (const name of ['emoji-picker-element', 'emoji-picker-element-data', '@fontsource/figtree']) {
    versions[name] = JSON.parse(read(`${name}/package.json`)).version;
    assets.set(`licenses/${name.replace(/^@.*\//, '')}.txt`, read(`${name}/LICENSE`));
}
assets.set('versions.json', JSON.stringify(versions, null, 4) + '\n');

for (const folder of [dist, published]) {
    for (const [file, contents] of assets) {
        const path = folder + file;
        // An unchanged file keeps its date, and browsers keep their copy.
        if (existsSync(path) && readFileSync(path).equals(Buffer.from(contents))) continue;
        mkdirSync(dirname(path), { recursive: true });
        const pending = `${path}.${process.pid}.tmp`;
        try {
            writeFileSync(pending, contents, { flag: 'wx' });
            renameSync(pending, path);
        } finally {
            rmSync(pending, { force: true });
        }
    }
}
console.log('Wirechat assets built');
