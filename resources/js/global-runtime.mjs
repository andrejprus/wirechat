// The application's own Vue screens run on the Vue of the page, which the package's runtime left in
// window.Wirechat (ui/boot.ts). In the application's build "vue", "vue-router" and "#wirechat/ui" are
// modules that read it from there, so that no page gets a second Vue or router, or a second memory and
// screen registry.
import { readFileSync } from 'node:fs';
import { fileURLToPath } from 'node:url';
import { parseAst } from 'vite';

const vueModule = '\0wirechat:vue';
const routerModule = '\0wirechat:router';
const uiModule = '\0wirechat:ui';
const own = fileURLToPath(new URL('./app-ui/', import.meta.url));
const runtime = fileURLToPath(new URL('./ui/', import.meta.url));
const boot = fileURLToPath(new URL('./ui/boot.ts', import.meta.url));

async function namesOf(library) {
    // Node adds what stands for the CommonJS module to the names of Vue.
    return Object.keys(await import(library)).filter(name => !['default', '__esModule'].includes(name) && /^[A-Za-z_$][\w$]*$/.test(name));
}

// What the runtime offers is written once, as the "ui" object of boot.ts.
function uiNames() {
    const objects = parseAst(readFileSync(boot, 'utf8'), { lang: 'ts' }).body
        .filter(statement => statement.type === 'VariableDeclaration')
        .flatMap(statement => statement.declarations)
        .flatMap(declaration => declaration.init?.type === 'ObjectExpression' ? declaration.init.properties : []);
    const ui = objects.find(property => property.key?.name === 'ui' && property.value.type === 'ObjectExpression');
    const names = ui?.value.properties.map(property => property.key?.name);
    if (!names?.length || names.includes(undefined)) throw new Error(`The names of "ui" cannot be read in ${boot}`);

    return names;
}

const reading = (names, object) => `export const { ${names.join(', ')} } = ${object};\n`;

export function globalRuntime() {
    return {
        name: 'wirechat-global-runtime',
        enforce: 'pre',
        async resolveId(source, importer, options) {
            if (source === 'vue') return vueModule;
            if (source === 'vue-router') return routerModule;
            if (source === '#wirechat/ui') return uiModule;
            if (!importer?.startsWith(own)) return null;
            const deep = /^(?:(vue|vue-router)|@vue)\//.exec(source);
            if (deep) this.error(`${importer} imports ${source}: import from "${deep[1] ?? 'vue'}"`);
            const resolved = await this.resolve(source, importer, { ...options, skipSelf: true });
            if (resolved?.id.startsWith(runtime)) this.error(`${importer} imports ${source}: import from "#wirechat/ui"`);

            return resolved;
        },
        async load(id) {
            if (id === vueModule) return reading(await namesOf('vue'), 'window.Wirechat.vue');
            if (id === routerModule) return reading(await namesOf('vue-router'), 'window.Wirechat.router');
            if (id !== uiModule) return null;
            this.addWatchFile(boot);

            return reading(uiNames(), 'window.Wirechat.ui') + 'export const register = window.Wirechat.register;\n';
        },
        generateBundle(options, bundle) {
            const chunks = Object.values(bundle).filter(file => file.type === 'chunk');
            const copied = chunks.flatMap(chunk => chunk.moduleIds).find(id => /\/node_modules\/(?:vue|vue-router|@vue)\//.test(id));
            if (copied) this.error(`The application's build holds a second Vue or router: ${copied}`);

            // Every other entry is also loaded by pages without the runtime, where reading it throws.
            for (const entry of chunks.filter(chunk => chunk.isEntry && !chunk.facadeModuleId?.startsWith(own))) {
                const reached = new Set([entry]);
                for (const chunk of reached) {
                    if ([vueModule, routerModule, uiModule].some(id => chunk.moduleIds.includes(id))) {
                        this.error(`${entry.facadeModuleId ?? entry.fileName} reaches the Vue runtime of the page`);
                    }
                    for (const file of [...chunk.imports, ...chunk.dynamicImports]) {
                        if (bundle[file]?.type === 'chunk') reached.add(bundle[file]);
                    }
                }
            }
        },
    };
}
