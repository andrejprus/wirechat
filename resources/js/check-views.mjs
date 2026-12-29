import assert from 'node:assert/strict';
import { readFileSync, readdirSync } from 'node:fs';
import { join } from 'node:path';
import test from 'node:test';
import { runInNewContext } from 'node:vm';
import { build, parseAst } from 'vite';
import { ATTRIBUTE, DIRECTIVE, classesOf, expressionOf, readComponent } from './vue-source.mjs';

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
        magic(name, factory) {
            assert.equal(typeof factory, 'function', name);
        },
        data(name, factory) {
            assert.equal(typeof factory, 'function', name);
            assert.ok(!providers.has(name), 'Duplicate Alpine provider ' + name);
            const data = factory(...(inputs.get(name) ?? []));
            // Reading a getter can require a live DOM or Livewire component.
            const descriptors = Object.getOwnPropertyDescriptors(data);
            providers.set(name, Object.keys(descriptors).filter(key => typeof descriptors[key].value === 'function'));
        },
    };
    // Entries can register document listeners before Alpine mounts. Keep
    // them on a private event target for this one provider inspection.
    const document = Object.assign(new EventTarget(), { documentElement: { hasAttribute: () => false } });
    runInNewContext(chunk.code, { window: { Alpine, document }, document }, { filename: entry });
    assert.ok(providers.size, 'No Alpine providers in ' + entry);
    return providers;
}

// Blade serializes each @js(...) as one value. Skip its PHP without running it,
// including nested calls, casts and quoted closing parentheses in translations.
function maskBladeValues(expression, location) {
    let result = '';
    const directive = /@js\s*\(/g;
    let cursor = 0;
    for (let match; (match = directive.exec(expression));) {
        result += expression.slice(cursor, match.index) + 'null';
        let depth = 1;
        let quote;
        cursor = directive.lastIndex;
        while (depth && cursor < expression.length) {
            const char = expression[cursor++];
            if (quote) {
                if (char === '\\') cursor++;
                else if (char === quote) quote = undefined;
            } else if (char === '"' || char === "'") quote = char;
            else if (char === '(') depth++;
            else if (char === ')') depth--;
        }
        assert.equal(depth, 0, location + ' has an unterminated @js expression');
        directive.lastIndex = cursor;
    }
    return result + expression.slice(cursor);
}

function checkBindings(code, name, location, providers) {
    let expression;
    try {
        expression = parseAst('(' + code + '\n)').body[0].expression;
    } catch (error) {
        assert.fail(location + ' contains invalid Alpine syntax. ' + error.message);
    }

    const provider = name === 'x-data' ? expression : null;
    if (provider) {
        const reference = provider.type === 'CallExpression' ? provider.callee : provider;
        assert.equal(reference.type, 'Identifier', location + ' should use a named Alpine provider');
        assert.ok(providers.has(reference.name), location + ' uses unknown Alpine provider ' + reference.name);
    }

    // Partials inherit actions from their parent. Check unqualified calls at
    // any depth, leaving object methods and Alpine magics to their owners.
    function visit(node) {
        if (node === null || typeof node !== 'object') return;
        if (node !== provider && node.type === 'CallExpression' && node.callee.type === 'Identifier') {
            const call = node.callee.name;
            if (!call.startsWith('$') && !['String', 'Number', 'Boolean'].includes(call)) {
                assert.ok([...providers.values()].some(methods => methods.includes(call)),
                    location + ' calls unknown Alpine method ' + call);
            }
        }
        for (const child of Object.values(node)) visit(child);
    }
    visit(expression);
}

// Imports, qualified names, static calls and constants, and type checks.
// CSS pseudo-elements such as ::before follow no capitalized name.
const classReference = /@(?:use|inject|php)\b|\\[A-Z]\w*\\|(?<![\w-])(?:[A-Z]\w*|self|static|parent|\$\w+)::[A-Za-z_$]|\binstanceof\b|\bnew\s+\\[A-Z]/;

// Check the source templates before building either application or package assets.
// The two synchronous external scripts and data passed with @js are intentional.
function checkView(source, file, providers) {
    const markup = source.replace(/\{\{--[\s\S]*?--\}\}/g, '');
    // Views receive data from render(), a view composer or a support class.
    const reference = markup.match(classReference);
    assert.ok(!reference, file + ' refers to a PHP class (' + reference?.[0] + '). Prepare the value in PHP.');
    assert.doesNotMatch(markup, /@(?:end)?script\b|\son[a-z]+\s*=|\s(?:href|src)\s*=\s*["']?\s*javascript:/i,
        file + ' contains inline JavaScript');
    assert.doesNotMatch(markup, /<script\b[^>]*\ssrc\s*=\s*["']\s*(?:[a-z][\w+.-]*:|\/\/)/i,
        file + ' must use a local script file');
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
        // Blade leaves @js literal in any attribute it forwards, wire: and data- ones included.
        if (component) assert.doesNotMatch(expression, /@js\s*\(/,
            file + ' ' + name + ' contains @js on a component. Pass a bound prop or data attribute.');
        if (!/^(?:x-(?:anchor|bind|data|effect|html|if|init|intersect|model|on|show|text|trap)\b|@|:)/.test(name)) continue;
        // Components evaluate :prop as PHP. Blade passes ::prop through to Alpine.
        if (component && /^:[^:]/.test(name)) continue;
        const location = file + ' ' + name;
        assert.doesNotMatch(name, /^@error(?:\.|$)/, location + ' conflicts with Blade. Use x-on:error.');
        // A component tag cannot use @js: an echoed json_encode() stands for one value there.
        const values = component ? expression.replace(/\{\{[\s\S]*?\}\}/g, 'null') : expression;
        const code = maskBladeValues(values, location)
            .replaceAll('&lt;', '<').replaceAll('&gt;', '>').replaceAll('&amp;', '&');
        // A semicolon in an escaped operator or a quoted CSS value is not a statement boundary.
        const unquoted = code.replace(/'(?:\\.|[^'\\])*'|"(?:\\.|[^"\\])*"/g, "''");
        assert.doesNotMatch(unquoted, /\)\s*\{|(?<!@)\b(?:if|for|while|function)\s*\(|(?:\)|\b\w+)\s*=>|;\s*\S/,
            location + ' should call a TypeScript method');
        if (providers) checkBindings(code, name, location, providers);
    }
}

// Templates carry no comments. Outlook's conditional comments are markup that Outlook runs.
function checkComments(source, file) {
    assert.doesNotMatch(source, /\{\{--|<!--(?!\s*(?:\[if\b|<!\[endif\]))|^\s*(?:\/\/|\/\*)/m,
        file + ' contains a comment. Delete it.');
}

// Controls, links, labels and drawings are written once, as components. Mail needs plain markup.
const rawElement = /<(?:a|button|input|label|select|svg|textarea)(?=[\s/>])/i;

function checkElements(source, file) {
    const path = file.replaceAll('\\', '/');
    if (/(?:^|\/)(?:components|mail|emails)\//.test(path)) return;
    const found = source.replace(/\{\{--[\s\S]*?--\}\}/g, '').match(rawElement);
    assert.ok(!found, file + ' writes ' + found?.[0] + '> itself. Use the wirechat component.');
}

test('screen views are built from components', () => {
    for (const markup of ['<button type="button">', '<input>', '<a href="#">', '<svg viewBox="0 0 1 1">', '<textarea></textarea>', '<select>', '<label for="x">']) {
        assert.throws(() => checkElements(markup, 'resources/views/livewire/x.blade.php'), /component/, markup);
        checkElements(markup, 'resources/views/components/x.blade.php');
    }
    checkElements('<x-wirechat::button /> <article> <aside> {{-- the `<audio>` --}}', 'resources/views/livewire/x.blade.php');

    for (const root of ['resources/views', 'app/views']) {
        for (const file of readdirSync(root, { recursive: true }).filter(name => name.endsWith('.blade.php'))) {
            checkElements(readFileSync(join(root, file), 'utf8'), join(root, file));
        }
    }
});

test('every checkbox and radio button is a styled one', () => {
    for (const folder of ['resources/views', 'app/views']) {
        for (const file of readdirSync(folder, { recursive: true }).filter(name => name.endsWith('.blade.php'))) {
            const path = join(folder, file).replaceAll('\\', '/');
            const source = readFileSync(path, 'utf8');
            if (/components\/checkbox(-switch)?\.blade\.php$/.test(path)) continue;
            assert.doesNotMatch(source, /type=["']checkbox["']/, path + ': use x-wirechat::checkbox or checkbox-switch');
            // A radio button is drawn by what follows it, or by the class.
            for (const [tag] of source.matchAll(/<(?:x-wirechat::)?input\b[\s\S]*?\/?>(?=\s*(?:<|\{\{|@|$))/g)) {
                if (/type=["']radio["']/.test(tag)) assert.match(tag, /sr-only|wc-radio/, path + ': ' + tag);
            }
        }
    }
});

test('every dropdown is the styled one', () => {
    for (const folder of ['resources/views', 'app/views']) {
        for (const file of readdirSync(folder, { recursive: true }).filter(name => name.endsWith('.blade.php'))) {
            const path = join(folder, file).replaceAll('\\', '/');
            if (path.endsWith('components/select.blade.php')) continue;
            assert.doesNotMatch(readFileSync(path, 'utf8'), /<(?:select|datalist)[\s>]/i, path + ': use x-wirechat::select');
        }
    }
});

// The hosts that Livewire windows open in, and a question asked in place inside the composer.
const windowHosts = ['resources/views/livewire/modals/modal.blade.php', 'resources/views/livewire/chats/drawer.blade.php',
    'resources/views/livewire/chat/drawer.blade.php'];
const inlineQuestions = ['resources/views/livewire/chat/partials/recorder.blade.php'];

function checkWindows(source, file) {
    const path = file.replaceAll('\\', '/');
    if (/components\/(native-dialog|side-sheet)\.blade\.php$/.test(path)) return;
    // What a caller passes on to the dialog component is that component's business.
    const markup = source.replace(/\{\{--[\s\S]*?--\}\}/g, '').replace(/<x-wirechat::native-dialog\b(?:"[^"]*"|'[^']*'|[^>"'])*>/g, '');
    assert.doesNotMatch(markup, /<dialog[\s>]/i, path + ': use x-wirechat::native-dialog');
    if (windowHosts.some(host => path.endsWith(host))) return;
    if (!inlineQuestions.some(view => path.endsWith(view))) {
        assert.doesNotMatch(markup, /role=["'](?:alert)?dialog["']|aria-modal/,
            path + ': open a window with x-wirechat::native-dialog, side-sheet or a Livewire modal or drawer');
    }
    for (const [classes] of markup.matchAll(/class="[^"]*"/g)) {
        if (/(?<![\w:-])fixed(?![\w-])/.test(classes) && /(?<![\w:-])inset-(?:0|y-0)(?![\w-])/.test(classes)) {
            assert.match(classes, /pointer-events-none|wc-side-menu/, path + ': an overlay over the screen belongs to a window component');
        }
    }
}

test('every window is one of the shared ones', () => {
    assert.throws(() => checkWindows('<dialog></dialog>', 'resources/views/components/x.blade.php'), /native-dialog/);
    assert.throws(() => checkWindows('<div role="dialog">', 'resources/views/livewire/x.blade.php'), /window/);
    assert.throws(() => checkWindows('<div class="fixed inset-0 z-50">', 'app/views/x.blade.php'), /overlay/);
    checkWindows('<x-wirechat::native-dialog role="alertdialog" x-ref="d">', 'resources/views/livewire/x.blade.php');
    for (const root of ['resources/views', 'app/views']) {
        for (const file of readdirSync(root, { recursive: true }).filter(name => name.endsWith('.blade.php'))) {
            checkWindows(readFileSync(join(root, file), 'utf8'), join(root, file));
        }
    }
    // The phone's Back closes a dialog only when whoever opens it says so.
    for (const file of readdirSync('resources/js', { recursive: true }).filter(name => /\.(?:ts|vue)$/.test(name))) {
        const source = readFileSync(join('resources/js', file), 'utf8');
        if (source.includes('.showModal(')) {
            assert.match(source, /from '(?:\.\.?\/)+(?:[\w-]+\/)*(?:layers|dialog-layer)'/, file + ' opens a dialog that Back cannot close');
        }
    }
});

test('every choice of a dropdown or a menu has a picture', () => {
    // The dropdown draws "glyph" or "glyphs" for each choice; a menu entry brings its own.
    const picture = /(?:\s|:)icon=|<x-wirechat::(?:settings-icon|user-status|list-mark)\b|<x-wirechat::glyph\b(?![^>]*text-wc-brand)/;
    for (const folder of [new URL('../views/', import.meta.url), new URL('../../app/views/', import.meta.url)]) {
        for (const file of readdirSync(folder, { recursive: true }).filter(name => name.endsWith('.blade.php'))) {
            const source = readFileSync(new URL(file, folder), 'utf8').replace(/\{\{--[\s\S]*?--\}\}/g, '');
            for (const [tag] of source.matchAll(/<x-wirechat::select\b(?:"[^"]*"|'[^']*'|[^>"'])*>/g)) {
                assert.match(tag, /\s:?glyphs?=/, file + ' has a dropdown without pictures: ' + tag);
            }
            // The dropdown's own row gets its picture from the script.
            if (file.replaceAll('\\', '/') === 'components/select.blade.php') continue;
            for (const [entry] of source.matchAll(/<x-wirechat::(dropdown-item|dropdown-link|dropdown-button)\b[\s\S]*?<\/x-wirechat::\1>/g)) {
                assert.match(entry, picture, file + ' has a menu entry without a picture: ' + entry);
            }
        }
    }
});

test('every dropdown trigger says whether it is open, which outlines it', () => {
    for (const folder of [new URL('../views/', import.meta.url), new URL('../../app/views/', import.meta.url)]) {
        for (const file of readdirSync(folder, { recursive: true }).filter(name => name.endsWith('.blade.php'))) {
            const source = readFileSync(new URL(file, folder), 'utf8').replace(/\{\{--[\s\S]*?--\}\}/g, '');
            for (const [, trigger] of source.matchAll(/<x-wirechat::dropdown(?![-\w])[\s\S]*?<x-slot name="trigger"([\s\S]*?)<\/x-slot>/g)) {
                assert.match(trigger, /aria-expanded/, file + ' has a trigger without aria-expanded: ' + trigger);
            }
        }
    }
});

test('rejects comments in Blade views', () => {
    for (const markup of [
        '{{-- A note. --}}',
        '<!-- Fonts -->',
        "@class([\n    // 'ml-9' => ! $own,\n])",
    ]) assert.throws(() => checkComments(markup, 'example'), /contains a comment/, markup);
    checkComments('<!--[if mso]><table role="presentation"><tr><td><![endif]-->\n<!--[if mso]></td></tr></table><![endif]-->', 'example');

    for (const file of readdirSync('stubs', { recursive: true }).filter(file => file.endsWith('.blade.php'))) {
        checkComments(readFileSync('stubs/' + file, 'utf8'), 'stubs/' + file);
    }

    for (const root of ['resources/views', 'app/views']) {
        const files = readdirSync(root, { recursive: true }).filter(file => file.endsWith('.blade.php'));
        assert.ok(files.length);
        for (const file of files) {
            const path = join(root, file);
            checkComments(readFileSync(path, 'utf8'), path);
        }
    }
});

test('rejects PHP class references, constants and static calls', () => {
    for (const markup of [
        "@use('Vendor\\Package\\Thing')",
        "@inject('clock', 'Vendor\\Clock')",
        '@foreach (\\Vendor\\Support\\Mute::DURATIONS as $duration)',
        '{{ Str::limit($text, 3) }}',
        '{{ Vendor\\Package\\Thing::label($value) }}',
        '@if ($type === Indicator::Count)',
        '@if ($photo instanceof \\Vendor\\Upload)',
        '{{ $model::CONSTANT }}',
        '{{ new \\DateTime }}',
        '@php($value = 1)',
    ]) assert.throws(() => checkView(markup, 'example'), /refers to a PHP class/, markup);
    checkView('<div class="[&::-webkit-scrollbar]:hidden after:content-[\'\']" style="x">{{ $label }} {{-- Str::of --}}</div>', 'example');
});

test('requires local script files even for an empty script tag', () => {
    for (const src of ['data:text/javascript,void(0)', '//example.test/app.js', 'https://example.test/app.js']) {
        assert.throws(() => checkView(`<script defer src="${src}"></script>`, 'example'), /local script/);
    }
    checkView('<script src="/vendor/wirechat/appearance.js" data-navigate-once></script>', 'example');
});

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

test('rejects uncompiled @js in Alpine attributes on Blade components', () => {
    for (const markup of [
        '<x-wirechat::actions.open-chats-drawer x-show="showSetting($el, @js((bool) $setting))" />',
        '<x-row ::class="active(@js($id))" />',
        '<x:row @click="selectTab(@js($tab))" />',
        '<livewire:wirechat.chats x-show="showSetting($el, @js($setting))" />',
    ]) assert.throws(() => checkView(markup, 'example'), /@js on a component/);
    assert.throws(() => checkView('<x-row wire:click="toggle(@js($id))" />', 'example'), /@js on a component/);
    checkView('<x-row :data-id="$id" ::class="active($el.dataset.id)" />', 'example');
    checkView('<x-row><span x-show="active(@js($id))"></span></x-row>', 'example');
});

test('distinguishes an Alpine error listener from the Blade validation directive', () => {
    assert.throws(() => checkView('<video @error="onError()">', 'example'), /Use x-on:error/);
    checkView('<video x-on:error="onError()"> @error(\'media\') {{ $message }} @enderror', 'example');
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
    const occasions = await registeredProviders('resources/js/occasions.ts');
    const application = new Map([...shared, ...profile, ...appearance, ...occasions]);
    assert.equal(application.size, shared.size + profile.size + appearance.size + occasions.size, 'Application shadows a package provider');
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

    await t.test('checks nested and conditional calls without interpreting PHP or quoted text', () => {
        for (const markup of [
            '<button @click="ready && selectTba(1)">',
            '<button x-show="!selectTba()">',
            '<div :class="active ? selectTab(selectTba()) : null">',
            '<div x-data="wirechatMembers(selectTba())">',
        ]) assert.throws(() => checkView(markup, 'example', shared), /unknown Alpine method selectTba/);
        assert.throws(() => checkView('<div x-data="{ loaded: false }">', 'example', shared), /named Alpine provider/);
        assert.throws(() => checkView('<div x-show="ready && selectTab(">', 'example', shared), /invalid Alpine syntax/);
        assert.throws(() => checkView('<div x-show="@js(($a)">', 'example', shared), /unterminated @js/);
        checkView('<div :title="ready && selectTab(@js(__(\'label)\', [\'key\' => (int) $id])), @js($other))">', 'example', shared);
        checkView('<button x-show="!!$wire.ok() && !selectTab(\'selectTba()\')">', 'example', shared);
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

/*
 * Vue components keep the rules of the views. They also take no markup, code or attribute name from
 * data: Alpine still runs on the body, under a policy that allows eval, so an x- attribute would run.
 */
const rawControl = /^(?:a|button|input|label|select|svg|textarea)$/;
// The kit's twins of x-wirechat::native-dialog and side-sheet.
const windowComponent = /resources\/js\/ui\/kit\/(?:NativeDialog|SideSheet)\.vue$/;
const sinks = /\b(?:innerHTML|outerHTML|insertAdjacentHTML|createContextualFragment)\b|\bdocument\.write\b|\beval\s*\(|\bnew\s+Function\b/;
const runsAsCode = /^(?:x-|wire:)|^(?:inner|outer)-?html$|^srcdoc$/i;

const pascal = tag => /[A-Z-]/.test(tag) ? tag.replace(/(?:^|-)(\w)/g, (_, letter) => letter.toUpperCase()) : tag;
const has = (element, name) => element.props.some(prop => prop.type === ATTRIBUTE
    ? prop.name === name : prop.name === 'bind' && prop.arg?.content === name);
const below = element => element.children.flatMap(child => child.tag ? [child, ...below(child)] : []);
const isPicture = element => /^(?:Icon\w*|SettingsIcon|UserStatus|ListMark)$/.test(pascal(element.tag))
    || (pascal(element.tag) === 'Glyph' && !classesOf(element).includes('text-wc-brand'));

// Only names and imported components written in the template: then no value can choose the element.
function isWritten(node, imported) {
    if (node.type === 'Literal') return typeof node.value === 'string';
    if (node.type === 'Identifier') return imported.has(node.name);
    return node.type === 'ConditionalExpression' && isWritten(node.consequent, imported) && isWritten(node.alternate, imported);
}

function importsOf(code) {
    return new Set(code.flatMap(block => parseAst(block, { lang: 'ts' }).body)
        .filter(statement => statement.type === 'ImportDeclaration')
        .flatMap(statement => statement.specifiers.map(specifier => specifier.local.name)));
}

function checkProps(element, path, imported) {
    // A component takes "on..." as a listener, an element runs it.
    const native = !/[A-Z]/.test(element.tag);
    const refused = name => runsAsCode.test(name) || (native && /^on[a-z]/i.test(name));

    for (const prop of element.props) {
        if (prop.type === ATTRIBUTE) {
            assert.ok(!refused(prop.name), path + ' writes ' + prop.name + ', which runs as code');
            assert.doesNotMatch(prop.value?.content ?? '', /^\s*javascript:/i, path + ' contains inline JavaScript');
            continue;
        }
        assert.notEqual(prop.name, 'html', path + ' uses v-html');
        if (prop.name !== 'bind' && prop.name !== 'on') continue;
        assert.ok(!prop.arg || prop.arg.isStatic, path + ' takes an attribute or event name from a value');
        if (prop.name === 'on') continue;
        if (!prop.arg) assert.equal(prop.exp?.content.trim(), '$attrs', path + ' spreads an object over an element');
        else if (prop.arg.content === 'is') {
            assert.ok(isWritten(expressionOf(prop.exp.content), imported), path + ' takes :is from a value. Name the elements in the template.');
        } else assert.ok(!refused(prop.arg.content), path + ' binds ' + prop.arg.content + ', which runs as code');
    }
}

function checkComponent(source, file) {
    const path = file.replaceAll('\\', '/');
    const inKit = path.includes('resources/js/ui/kit/');
    const { descriptor, elements, comments } = readComponent(source, path);
    const { template, script, scriptSetup, styles } = descriptor;
    const markup = template?.content ?? '';
    const code = [script?.content, scriptSetup?.content].filter(Boolean);

    assert.equal(styles.length, 0, path + ' has a style block. Move it to styles/wirechat.scss.');
    assert.ok(![template, script, scriptSetup].some(block => block?.src) && !template?.lang, path + ' takes a block from elsewhere');
    const outsideCode = code.reduce((rest, block) => rest.replace(block, ''), source);
    assert.ok(!comments.length && !/<!--/.test(outsideCode) && !/^\s*(?:\/\/|\/\*)/m.test(markup),
        path + ' contains a comment in its template. Delete it.');
    for (const part of [markup, ...code]) assert.doesNotMatch(part, sinks, path + ' writes markup or code from a value');

    const imported = importsOf(code);

    for (const element of elements) {
        const { tag } = element;
        const name = pascal(tag);
        const classes = classesOf(element);
        const type = element.props.find(prop => prop.type === ATTRIBUTE && prop.name === 'type')?.value?.content;

        checkProps(element, path, imported);
        assert.ok(tag !== 'script' && tag !== 'style', path + ' has a ' + tag + ' element in its template');
        assert.ok(inKit || !rawControl.test(tag), path + ' writes <' + tag + '> itself. Use the component of the kit.');

        if (!windowComponent.test(path)) {
            assert.notEqual(tag, 'dialog', path + ': use the NativeDialog of the kit');
            assert.ok(!has(element, 'aria-modal') && !element.props.some(prop => (prop.type === ATTRIBUTE
                ? prop.name === 'role' && /^(?:alert)?dialog$/.test(prop.value?.content ?? '')
                : prop.name === 'bind' && prop.arg?.content === 'role' && /dialog/.test(prop.exp?.content ?? ''))),
            path + ': open a window with the NativeDialog or SideSheet of the kit');
            if (classes.includes('fixed') && classes.some(entry => entry === 'inset-0' || entry === 'inset-y-0')) {
                assert.ok(classes.includes('pointer-events-none') || classes.includes('wc-side-menu'),
                    path + ': an overlay over the screen belongs to a window component');
            }
        }

        if (type === 'checkbox') assert.match(path, /ui\/kit\/Checkbox(?:Switch)?\.vue$/, path + ': use the checkbox of the kit');
        if (type === 'radio') {
            assert.ok(classes.includes('sr-only') || classes.includes('wc-radio'), path + ': a radio button is sr-only or wc-radio');
        }
        if (tag === 'select' || tag === 'datalist') assert.match(path, /ui\/kit\/Select\.vue$/, path + ': use the Select of the kit');

        if (name === 'Select') assert.ok(has(element, 'glyph') || has(element, 'glyphs'), path + ' has a dropdown without pictures');
        // The dropdown's own row gets its picture from the script.
        if (/^Dropdown(?:Item|Link|Button)$/.test(name) && !path.endsWith('ui/kit/Select.vue')) {
            assert.ok(has(element, 'icon') || below(element).some(isPicture), path + ' has a menu entry without a picture');
        }
        if (name === 'Dropdown') {
            const trigger = element.children.find(child => child.tag === 'template'
                && child.props.some(prop => prop.type === DIRECTIVE && prop.name === 'slot' && prop.arg?.content === 'trigger'));
            if (trigger) assert.ok(below(trigger).some(child => has(child, 'aria-expanded')), path + ' has a trigger without aria-expanded');
        }
    }
}

test('Vue components keep the rules of the views and take no markup or names from data', () => {
    const files = readdirSync('resources/js', { recursive: true }).map(name => name.replaceAll('\\', '/'));
    assert.ok(files.some(name => name.endsWith('.vue')));
    for (const name of files) {
        const path = 'resources/js/' + name;
        if (name.endsWith('.vue')) checkComponent(readFileSync(path, 'utf8'), path);
        else if (/^(?:app-)?ui\/.*\.ts$/.test(name)) {
            assert.doesNotMatch(readFileSync(path, 'utf8'), sinks, path + ' writes markup or code from a value');
        }
    }
});
