// Compiles styles/wirechat.scss into resources/css/app.scss, the plain CSS that ships with the
// package and that host applications import from their own Tailwind file.
// Run with `npm run styles`. `npm run build` only checks that the two agree.
import { readFileSync, renameSync, rmSync, writeFileSync } from 'node:fs';
import { resolve } from 'node:path';
import { fileURLToPath } from 'node:url';
import postcss from 'postcss';
import * as sass from 'sass-embedded';

const source = fileURLToPath(new URL('../../styles/wirechat.scss', import.meta.url));
export const output = fileURLToPath(new URL('../css/app.scss', import.meta.url));

const header = `/*
 * GENERATED FILE, DO NOT EDIT.
 * Source: styles/wirechat.scss. Rebuild with \`npm run styles\`.
 */
`;

// Sass indents by two spaces and drops the quotes of attribute values; the shipped file
// keeps four spaces and double quotes.
const readable = {
    postcssPlugin: 'wirechat-readable',
    Rule(rule) {
        const selector = rule.selector.replace(/\[([\w-]+)([~|^$*]?=)(["']?)([\w-]+)\3\]/g, '[$1$2"$4"]');
        if (selector !== rule.selector) rule.selector = selector;
    },
};

export function format(css) {
    const quoted = postcss([readable]).process(css, { from: undefined }).css;
    return quoted.replace(/^(?: {2})+/gm, indent => indent + indent);
}

export async function compileStyles() {
    const { css } = await sass.compileAsync(source, { style: 'expanded', charset: false, sourceMap: false });
    return `${header}\n${format(css)}\n`;
}

if (process.argv[1] && resolve(process.argv[1]) === fileURLToPath(import.meta.url)) {
    const css = await compileStyles();
    let previous = '';
    try {
        previous = readFileSync(output, 'utf8');
    } catch (error) {
        if (error.code !== 'ENOENT') throw error;
    }
    if (previous !== css) {
        const pending = `${output}.${process.pid}.tmp`;
        try {
            writeFileSync(pending, css);
            renameSync(pending, output);
        } finally {
            rmSync(pending, { force: true });
        }
    }
    console.log(previous === css ? 'resources/css/app.scss is up to date' : 'Wrote resources/css/app.scss');
}
