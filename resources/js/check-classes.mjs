import assert from 'node:assert/strict';
import { readFileSync, readdirSync } from 'node:fs';
import { join } from 'node:path';
import test from 'node:test';
import { build } from 'vite';
import { classesOf, readComponent } from './vue-source.mjs';

// Tailwind makes no rule for a name it does not know, so two class names that an
// edit glued together ("border-bborder-zinc-200") would silently lose both styles.
// Every static class of a view has to be a rule of the built style sheet or one
// of the names below, which scripts, tests or published views hold on to.
const hooks = new Set([
    // The Bootstrap Icons names of the inline drawings, for host style sheets.
    'bi', 'bi-folder-fill', 'bi-pause-fill', 'bi-play-fill', 'bi-plus-square-dotted', 'bi-plus-square-fill',
    'bi-reply-fill', 'bi-three-dots', 'bi-volume-mute-fill', 'bi-volume-off-fill', 'bi-x-circle', 'bi-dot',
    'bi-check2-square',
]);

async function styledClasses() {
    const result = await build({
        configFile: 'vite.config.js',
        logLevel: 'silent',
        build: { write: false, rollupOptions: { input: ['resources/css/app.scss'] } },
    });
    const css = [result].flat().flatMap(part => part.output).filter(file => file.fileName.endsWith('.css'))
        .map(file => file.source).join('\n');
    const names = new Set();
    for (const [, name] of css.matchAll(/\.((?:\\[0-9a-fA-F]{1,6} ?|\\.|[\w-])+)/g)) {
        names.add(name.replace(/\\([0-9a-fA-F]{1,6}) ?|\\(.)/g,
            (_, code, char) => code ? String.fromCodePoint(parseInt(code, 16)) : char));
    }
    return names;
}

// Class attributes of markup and the quoted entries of @class. Parts built by PHP are skipped.
export function staticClasses(source) {
    const markup = source.replace(/\{\{--[\s\S]*?--\}\}/g, '');
    const lists = [];
    for (const [, , list] of markup.matchAll(/(?<![:\w.-])class\s*=\s*(["'])([\s\S]*?)\1/g)) lists.push(list);
    for (const [, entries] of markup.matchAll(/@class\(\[([\s\S]*?)\]\)/g)) {
        // A quoted string that starts an entry is a class list; a condition follows "=>".
        for (const [, , list] of entries.matchAll(/(?:^|,)\s*(?:\/\/[^\n]*\n\s*)*(["'])((?:\\.|(?!\1)[^\\])*)\1/g)) lists.push(list);
    }
    return lists.flatMap(list => list
        // A name completed by an echo is skipped with it; a directive only separates names.
        .replace(/\{\{[\s\S]*?\}\}|\{!![\s\S]*?!!\}/g, '\0')
        .replace(/@\w+\s*\((?:[^()]|\([^()]*\))*\)|@end\w+|@else\b/g, ' ')
        .split(/\s+/))
        .filter(token => token && !token.includes('\0') && !/[{}$]/.test(token));
}

test('finds class names that no rule styles', () => {
    assert.deepEqual(staticClasses('<div class="border-bdark:flex p-1 {{ $class }}" :class="open()">'), ['border-bdark:flex', 'p-1']);
    assert.deepEqual(staticClasses("<div @class(['a b', 'c' => $x === 'd'])>"), ['a', 'b', 'c']);
});

test('every class of a view is styled or a known hook', async () => {
    const styled = await styledClasses();
    assert.ok(styled.has('flex'));
    const unknown = {};
    for (const root of ['resources/views', 'app/views']) {
        for (const file of readdirSync(root, { recursive: true }).filter(name => name.endsWith('.blade.php'))) {
            const path = join(root, file);
            // Mail is styled by its own inline sheet.
            if (path.includes('mail')) continue;
            for (const token of staticClasses(readFileSync(path, 'utf8'))) {
                if (!styled.has(token) && !hooks.has(token)) (unknown[token] ??= new Set()).add(path);
            }
        }
    }
    for (const file of readdirSync('resources/js', { recursive: true }).filter(name => name.endsWith('.vue'))) {
        const path = join('resources/js', file);
        for (const token of readComponent(readFileSync(path, 'utf8'), path).elements.flatMap(classesOf)) {
            if (!styled.has(token) && !hooks.has(token)) (unknown[token] ??= new Set()).add(path);
        }
    }
    assert.deepEqual(Object.entries(unknown).map(([token, files]) => token + ' in ' + [...files].join(', ')), []);
});
