// Writes resources/emoji/catalog.php, the emoji the picker offers, from the data the picker
// ships. The server accepts a chosen emoji only from that list.
// Run with `npm run emoji`. `npm run build` only checks that the two agree.
import { mkdirSync, readFileSync, renameSync, rmSync, writeFileSync } from 'node:fs';
import { dirname, resolve } from 'node:path';
import { fileURLToPath } from 'node:url';

export const output = fileURLToPath(new URL('../emoji/catalog.php', import.meta.url));

const data = locale => fileURLToPath(new URL(`../../node_modules/emoji-picker-element-data/${locale}/emojibase/data.json`, import.meta.url));

/** The data files of the picker, by the name they are published under. */
export const pickerData = { 'data.json': data('en'), 'data-ru.json': data('ru') };

const header = `<?php

// GENERATED FILE, DO NOT EDIT. Rebuild with \`npm run emoji\`.
// Every emoji of the picker and its skin tones: keyed without U+FE0F, valued as the picker gives it.
`;

function entries(file) {
    const found = new Map();
    for (const { emoji, skins = [] } of JSON.parse(readFileSync(file, 'utf8'))) {
        for (const form of [emoji, ...skins.map(skin => skin.emoji)]) {
            const key = form.replaceAll('\uFE0F', '');
            if (/['\\]/.test(form) || (found.get(key) ?? form) !== form) {
                throw new Error(`The catalogue cannot hold ${JSON.stringify(form)} of ${file}`);
            }
            found.set(key, form);
        }
    }
    return found;
}

export function compileCatalogue() {
    const [first, ...others] = Object.values(pickerData).map(entries);
    for (const other of others) {
        if (other.size !== first.size || [...first].some(([key, form]) => other.get(key) !== form)) {
            throw new Error('The data files of the emoji picker hold different emoji');
        }
    }
    const lines = [...first].map(([key, form]) => `    '${key}' => '${form}',\n`);
    return `${header}\nreturn [\n${lines.join('')}];\n`;
}

if (process.argv[1] && resolve(process.argv[1]) === fileURLToPath(import.meta.url)) {
    const catalogue = compileCatalogue();
    let previous = '';
    try {
        previous = readFileSync(output, 'utf8');
    } catch (error) {
        if (error.code !== 'ENOENT') throw error;
    }
    if (previous !== catalogue) {
        mkdirSync(dirname(output), { recursive: true });
        const pending = `${output}.${process.pid}.tmp`;
        try {
            writeFileSync(pending, catalogue);
            renameSync(pending, output);
        } finally {
            rmSync(pending, { force: true });
        }
    }
    console.log(previous === catalogue ? 'resources/emoji/catalog.php is up to date' : 'Wrote resources/emoji/catalog.php');
}
