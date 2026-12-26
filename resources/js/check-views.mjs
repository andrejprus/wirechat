import assert from 'node:assert/strict';
import { readFileSync, readdirSync } from 'node:fs';
import { join } from 'node:path';
import test from 'node:test';
import { runInNewContext } from 'node:vm';
import { build } from 'vite';

// Use the current entries, even on a clean checkout with no built assets.
// Inspect the providers without mounting them or evaluating Blade expressions.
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
    const providers = new Map();
    // These two factories read options before Alpine calls init().
    const inputs = new Map([
        ['wirechatHistory', [{}, { newerId: null }]],
        ['wirechatNotifications', [{}]],
    ]);
    const Alpine = {
        data(name, factory) {
            assert.equal(typeof factory, 'function', name);
            assert.ok(!providers.has(name), 'Duplicate Alpine provider ' + name);
            const data = factory(...(inputs.get(name) ?? []));
            // Reading a getter can require a live DOM or Livewire component.
            const descriptors = Object.getOwnPropertyDescriptors(data);
            providers.set(name, Object.keys(descriptors).filter(key => typeof descriptors[key].value === 'function'));
        },
    };
    runInNewContext(chunk.code, { window: { Alpine } }, { filename: entry });
    assert.ok(providers.size, 'No Alpine providers in ' + entry);
    return providers;
}

// Check the source templates before building either application or package assets.
// The two synchronous external scripts and data passed with @js are intentional.
function checkView(source, file, providers) {
    const markup = source.replace(/\{\{--[\s\S]*?--\}\}/g, '');
    assert.doesNotMatch(markup, /@(?:end)?script\b|\son[a-z]+\s*=|\s(?:href|src)\s*=\s*["']?\s*javascript:/i,
        file + ' contains inline JavaScript');
    const external = /<script\b[^>]*\ssrc\s*=\s*(?:"[^"]+"|'[^']+')[^>]*>\s*<\/script\s*>/gi;
    assert.doesNotMatch(markup.replace(external, ''), /<\/?script\b/i, file + ' contains a script block');

    // Account settings and the chat loading placeholder render outside livewire/.
    const path = file.replaceAll('\\', '/');
    const livewireView = path.split('/').includes('livewire')
        || path.startsWith('app/views/settings/')
        || path.startsWith('resources/views/components/placeholders/');
    if (livewireView) {
        for (const [, css] of markup.matchAll(/<style(?=[\s>])[^>]*>([\s\S]*?)<\/style\s*>/gi)) {
            assert.match(css, /\{\{[\s\S]+?\}\}|\{!![\s\S]+?!!\}/,
                file + ' contains a static style block. Move it to the stylesheet.');
        }
    }

    // Read each quoted attribute as a unit so comparisons inside it cannot change the tag.
    const tokens = /<([a-z][\w.:-]*)|\s([@\w.:-]+)\s*=\s*(["'])([\s\S]*?)\3/gi;
    let component = false;
    for (const [, tag, name, , expression] of markup.matchAll(tokens)) {
        if (tag) {
            component = /^(?:x[-:]|livewire:)/i.test(tag);
            continue;
        }
        if (!/^(?:x-|@|:)/.test(name)) continue;
        // Components evaluate :prop as PHP. Blade passes ::prop through to Alpine.
        if (component && /^:[^:]/.test(name)) continue;
        if (providers && name === 'x-data') {
            const provider = expression.trimStart().match(/^[a-zA-Z_$][\w$]*/)?.[0];
            if (provider) assert.ok(providers.has(provider), file + ' uses unknown Alpine provider ' + provider);
        } else if (providers) {
            // A partial may inherit actions from an enclosing component.
            const call = expression.match(/^\s*([a-zA-Z_]\w*)\s*\(/)?.[1];
            if (call && !['String', 'Number', 'Boolean'].includes(call)) {
                assert.ok([...providers.values()].some(methods => methods.includes(call)),
                    file + ' ' + name + ' calls unknown Alpine method ' + call);
            }
        }
        // A semicolon in an escaped operator or a quoted CSS value is not a statement boundary.
        const code = expression.replaceAll('&lt;', '<').replaceAll('&gt;', '>').replaceAll('&amp;', '&')
            .replace(/'(?:\\.|[^'\\])*'|"(?:\\.|[^"\\])*"/g, "''");
        assert.doesNotMatch(code, /\)\s*\{|(?<!@)\b(?:if|for|while|function)\s*\(|(?:\)|\b\w+)\s*=>|;\s*\S/,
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
});

test('checks Alpine shorthand without treating server-side component parameters as JavaScript', () => {
    for (const markup of [
        '<div :class="rows.map(row => row.name)">',
        '<button :title="rows.map(row =&gt; row.name)">',
        "<button :disabled='validate(); submit()'>",
        `<div :style="prepare('width; height'); apply()">`,
        '<x-wirechat::row :label="$row->name" ::class="rows.map(row => row.name)" />',
        '<x-row :selected="$active"><span :title="items.map(item => item.title)"></span></x-row>',
    ]) assert.throws(() => checkView(markup, 'example'), /should call a TypeScript method/, markup);
    checkView('<button :disabled="sending || !ready" :class="buttonClasses()">', 'example');
    checkView('<button :disabled="sending &amp;&amp; count &gt; 0">', 'example');
    checkView(`<div :style="'width: ' + width + 'px; height: ' + height + 'px'">`, 'example');
    checkView('<x-wirechat::row :label="$item->name" ::class="rowClasses()" />', 'example');
    checkView('<x-row :selected="$items->contains(fn ($item) => $item->active)" />', 'example');
    checkView('<x:row :visible="$count < $limit" :items="$items->map(fn ($item) => $item->name)" />', 'example');
    checkView('<livewire:wirechat.chat :items="$items->filter(fn ($item) => $item->active)" />', 'example');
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

test('includes Livewire settings and placeholders outside livewire directories in the style check', () => {
    for (const file of [
        'app/views/settings/profile.blade.php',
        'app\\views\\settings\\chat-appearance.blade.php',
        'app/views/settings/photo.blade.php',
        'resources/views/components/placeholders/chat.blade.php',
    ]) {
        assert.throws(() => checkView('<style>.profile { display: grid }</style>', file), /static style block/, file);
        checkView('<div style="--wc-color: {{ $color }}"></div>', file);
    }
});

test('checks named Alpine providers against the TypeScript entries', async t => {
    const shared = await registeredProviders('resources/js/wirechat.ts');
    const profile = await registeredProviders('resources/js/profile.ts');
    const appearance = await registeredProviders('resources/js/chat-appearance.ts');
    const application = new Map([...shared, ...profile, ...appearance]);
    assert.equal(application.size, shared.size + profile.size + appearance.size, 'Application shadows a package provider');
    assert.throws(() => checkView('<div x-data="wirechatChatt()">', 'example', shared), /unknown Alpine provider/);
    const editor = '<form x-data="WirechatProfileEditor()">';
    assert.throws(() => checkView(editor, 'package', shared), /unknown Alpine provider/);
    checkView(editor, 'app', application);
    const preview = '<div x-data="wirechatChatAppearance">';
    assert.throws(() => checkView(preview, 'package', shared), /unknown Alpine provider/);
    checkView(preview, 'app', application);

    await t.test('checks direct Alpine method calls against registered controllers', () => {
        assert.throws(() => checkView('<button x-on:click="selectTba(1)">', 'example', shared), /unknown Alpine method selectTba/);
        const save = '<button @click.prevent="saveProfile()">';
        assert.throws(() => checkView(save, 'package', shared), /unknown Alpine method saveProfile/);
        checkView(save, 'app', application);
        checkView('<button @click="selectTab(@js($tab))">', 'package', shared);
        checkView('<x-row :items="collect($rows)" ::class="String(id)" />', 'package', shared);
        checkView('<button x-on:click="$wire.save()" @focus="$dispatch(\'focus\')">', 'package', shared);
    });

    for (const [root, providers] of [['resources/views', shared], ['app/views', application]]) {
        const files = readdirSync(root, { recursive: true }).filter(file => file.endsWith('.blade.php'));
        assert.ok(files.length);
        for (const file of files) {
            const path = join(root, file);
            checkView(readFileSync(path, 'utf8'), path, providers);
        }
    }
});
