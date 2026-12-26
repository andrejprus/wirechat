import assert from 'node:assert/strict';
import { readFileSync, readdirSync } from 'node:fs';
import { join } from 'node:path';
import test from 'node:test';
import { runInNewContext } from 'node:vm';
import { build } from 'vite';

// Use the current entries, even on a clean checkout with no built assets.
// Only capture Alpine.data registrations. Never evaluate Blade expressions.
async function registeredProviders(entry) {
    const result = await build({
        configFile: false,
        publicDir: false,
        logLevel: 'error',
        build: {
            write: false,
            lib: { entry, name: 'WirechatCheck', formats: ['iife'] },
            rolldownOptions: { output: { codeSplitting: false } },
        },
    });
    const [chunk] = [result].flat()[0].output;
    const providers = new Set();
    const Alpine = {
        data(name, factory) {
            assert.equal(typeof factory, 'function', name);
            assert.ok(!providers.has(name), 'Duplicate Alpine provider ' + name);
            providers.add(name);
        },
    };
    runInNewContext(chunk.code, { window: { Alpine } }, { filename: entry });
    assert.ok(providers.size, 'No Alpine providers in ' + entry);
    return providers;
}

// Check the source templates before building either application or package assets.
// The two synchronous external scripts and data passed with @js are intentional.
function checkView(source, file, providers = new Set()) {
    const markup = source.replace(/\{\{--[\s\S]*?--\}\}/g, '');
    assert.doesNotMatch(markup, /@(?:end)?script\b|\son[a-z]+\s*=|\s(?:href|src)\s*=\s*["']?\s*javascript:/i,
        file + ' contains inline JavaScript');
    const external = /<script\b[^>]*\ssrc\s*=\s*(?:"[^"]+"|'[^']+')[^>]*>\s*<\/script\s*>/gi;
    assert.doesNotMatch(markup.replace(external, ''), /<\/?script\b/i, file + ' contains a script block');

    if (file.split(/[\\/]/).includes('livewire')) {
        for (const [, css] of markup.matchAll(/<style(?=[\s>])[^>]*>([\s\S]*?)<\/style\s*>/gi)) {
            assert.match(css, /\{\{[\s\S]+?\}\}|\{!![\s\S]+?!!\}/,
                file + ' contains a static style block. Move it to the stylesheet.');
        }
    }

    // A component's :prop can contain a PHP closure. Only inspect Alpine bindings.
    const bindings = /\s(x-[\w.:-]+|@[\w.:-]+)\s*=\s*(["'])([\s\S]*?)\2/g;
    for (const [, name, , expression] of markup.matchAll(bindings)) {
        if (name === 'x-data') {
            const provider = expression.trimStart().match(/^[a-zA-Z_$][\w$]*/)?.[0];
            if (provider) assert.ok(providers.has(provider), file + ' uses unknown Alpine provider ' + provider);
        }
        assert.doesNotMatch(expression, /\)\s*\{|(?<!@)\b(?:if|for|while|function)\s*\(|(?:\)|\b\w+)\s*=>|;\s*\S/,
            file + ' ' + name + ' should call a TypeScript method');
    }
}

test('rejects inline scripts, HTML handlers, callbacks and method bodies', () => {
    for (const example of [
        '<script type="module">alert()</script>',
        '<script src="url">alert()</script>',
        '<script data-src="url"></script>',
        '<script src="local.js" onload="start()"></script>',
        '@script',
        '<a href="javascript:open()">',
        '<button onclick="doSomething()">',
        '<div x-data="{ toggle() { this.open = !this.open } }">',
        '<div x-init="$nextTick(() => focus())">',
        '<div x-on:click.stop="show(); focus()">',
        '<div x-bind:class="items.map(item => item.name)">',
        "<div @click='if (open) hide()'>",
    ]) assert.throws(() => checkView(example, 'example'), assert.AssertionError, example);
    checkView('<script src="local.js" data-navigate-once></script><div @click="toggle($event)">', 'example');
    checkView('<div x-on:click="open({ @if($id) id: @js($id) @endif })">', 'example');
    checkView('<x-row :selected="$items->contains(fn ($item) => $item->active)" />', 'example');
});

test('rejects static style blocks in Livewire views while allowing runtime values', () => {
    const file = 'resources/views/livewire/chat/chat.blade.php';
    const styles = '<style>emoji-picker { width: 100% }</style>';
    const dynamic = '<style>.panel { --wc-color: {{ $color }} }</style>';
    for (const markup of [
        styles,
        '@assets\n<STYLE nonce="{{ $nonce }}">\n.chat { display: flex }\n</STYLE>\n@endassets',
        dynamic + styles,
    ]) assert.throws(() => checkView(markup, file), /static style block/);
    assert.throws(() => checkView(styles, 'app\\views\\livewire\\widget.blade.php'), /static style block/);
    checkView(dynamic + '<div style="color: {{ $color }}" x-bind:style="position"></div>', file);
    checkView('{{-- ' + styles + ' --}}', file);
    checkView(styles, 'app/views/auth/layout.blade.php');
});

test('checks named Alpine providers against the TypeScript entries', async () => {
    const shared = await registeredProviders('resources/js/wirechat.ts');
    const profile = await registeredProviders('resources/js/profile.ts');
    const appearance = await registeredProviders('resources/js/chat-appearance.ts');
    const application = new Set([...shared, ...profile, ...appearance]);
    assert.equal(application.size, shared.size + profile.size + appearance.size, 'Application shadows a package provider');
    assert.throws(() => checkView('<div x-data="wirechatChatt()">', 'example', shared), /unknown Alpine provider/);
    const editor = '<form x-data="WirechatProfileEditor()">';
    assert.throws(() => checkView(editor, 'package', shared), /unknown Alpine provider/);
    checkView(editor, 'app', application);
    const preview = '<div x-data="wirechatChatAppearance">';
    assert.throws(() => checkView(preview, 'package', shared), /unknown Alpine provider/);
    checkView(preview, 'app', application);

    for (const [root, providers] of [['resources/views', shared], ['app/views', application]]) {
        const files = readdirSync(root, { recursive: true }).filter(file => file.endsWith('.blade.php'));
        assert.ok(files.length);
        for (const file of files) {
            const path = join(root, file);
            checkView(readFileSync(path, 'utf8'), path, providers);
        }
    }
});
