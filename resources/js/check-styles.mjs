import assert from 'node:assert/strict';
import { readdirSync, readFileSync } from 'node:fs';
import { fileURLToPath } from 'node:url';
import test from 'node:test';
import tailwindcss from '@tailwindcss/postcss';
import postcss from 'postcss';
import { compileStyles } from './build-styles.mjs';

const root = new URL('../../', import.meta.url);
const source = readFileSync(new URL('resources/css/app.scss', root), 'utf8');

test('the application and the package share one style file', () => {
    const styles = readdirSync(new URL('resources/', root), { recursive: true })
        .filter(file => /\.(s[ac]ss|css|less)$/.test(file));
    assert.deepEqual(styles.map(file => file.replaceAll('\\', '/')), ['css/app.scss']);
});

// app.scss is generated from styles/wirechat.scss. Only check: rewriting it here would
// silently drop an edit that somebody made in the generated file.
test('app.scss matches its Sass source', async () => {
    assert.ok(await compileStyles() === source,
        'resources/css/app.scss differs from styles/wirechat.scss. Move any hand edit of app.scss into '
        + 'styles/wirechat.scss, then run `npm run styles`.');
});

// A host imports app.scss from its own Tailwind file: no Sass, no application files.
test('app.scss compiles as plain CSS in a host application', async () => {
    assert.doesNotMatch(source, /@import\b|@custom-variant\b|@plugin\b|app\/views/);
    assert.doesNotMatch(source, /url\(\s*["']?\./, 'A relative url() would point at a file the host does not have');

    const from = fileURLToPath(new URL('resources/css/host.css', root));
    const { css } = await postcss([tailwindcss()]).process("@import 'tailwindcss';\n@import './app.scss';", { from });
    assert.match(css, /\.wc-dropdown-item/);
    // The application's logo needs its own marker.
    for (const [selector] of css.matchAll(/[^{}]*h2\[dusk=["']?heading["']?\]::before/g)) {
        assert.match(selector, /meta\[name=["']?wirechat-app/);
    }
});
