// Builds the files the package serves itself, from node_modules only, into dist/
// (committed; published with `vendor:publish --tag=wirechat-assets`).
import { copyFileSync, cpSync, mkdirSync, readFileSync, rmSync, writeFileSync } from 'node:fs';
import { fileURLToPath } from 'node:url';
import { build } from 'vite';

const modules = fileURLToPath(new URL('../node_modules/', import.meta.url));
const dist = fileURLToPath(new URL('../dist/', import.meta.url));
const published = fileURLToPath(new URL('../public/vendor/wirechat/', import.meta.url));
const read = (file) => readFileSync(modules + file, 'utf8');

rmSync(dist, { recursive: true, force: true });
for (const folder of ['emoji', 'fonts', 'licenses']) {
    mkdirSync(dist + folder, { recursive: true });
}

// The picker fetches its data from a CDN unless told otherwise. Make the file
// next to the script the default, and stop if upstream changes that constant.
const defaultSource = /const DEFAULT_DATA_SOURCE = '[^']*';/;
let replaced = 0;

await build({
    configFile: false,
    logLevel: 'warn',
    publicDir: false,
    plugins: [{
        name: 'local-emoji-data',
        transform(code) {
            if (!defaultSource.test(code)) return null;
            replaced++;

            return code.replace(defaultSource, "const DEFAULT_DATA_SOURCE = import.meta.url.replace(/[^/]*$/, 'data.json');");
        },
    }],
    build: {
        outDir: dist + 'emoji',
        emptyOutDir: false,
        minify: true,
        lib: {
            entry: modules + 'emoji-picker-element/index.js',
            formats: ['es'],
            fileName: () => 'picker.js',
        },
    },
});

// picker.js and database.js each declare the constant.
if (replaced !== 2) {
    throw new Error(`Expected to replace the emoji data URL in 2 files, replaced it in ${replaced}.`);
}

copyFileSync(modules + 'emoji-picker-element-data/en/emojibase/data.json', dist + 'emoji/data.json');

// Figtree, woff2 only, in the weights the layout uses.
const css = ['400', '500', '600']
    .map((weight) => read(`@fontsource/figtree/${weight}.css`))
    .join('\n')
    .replace(/, url\([^)]*\.woff\) format\('woff'\)/g, '');

for (const [, file] of css.matchAll(/url\(\.\/files\/([^)]+)\)/g)) {
    copyFileSync(`${modules}@fontsource/figtree/files/${file}`, `${dist}fonts/${file}`);
}

writeFileSync(dist + 'fonts/figtree.css', css.replaceAll('url(./files/', 'url(./'));

const versions = {};
for (const name of ['emoji-picker-element', 'emoji-picker-element-data', '@fontsource/figtree']) {
    versions[name] = JSON.parse(read(`${name}/package.json`)).version;
    copyFileSync(`${modules}${name}/LICENSE`, `${dist}licenses/${name.replace(/^@.*\//, '')}.txt`);
}
writeFileSync(dist + 'versions.json', JSON.stringify(versions, null, 4) + '\n');

// The application serves the repository's public/ folder.
rmSync(published, { recursive: true, force: true });
cpSync(dist, published, { recursive: true });
