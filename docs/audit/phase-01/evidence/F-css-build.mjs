// Usage (from a directory whose parents have node_modules): node F-css-build.mjs HOST_DIR
// HOST_DIR holds vendor/wirechat/wirechat (the distributed files) and a .gitignore with /vendor.
import { createRequire } from 'node:module';
import { mkdirSync, writeFileSync, readFileSync, copyFileSync } from 'node:fs';
import { gzipSync, brotliCompressSync } from 'node:zlib';
import path from 'node:path';

const host = path.resolve(process.argv[2]);
const require = createRequire(path.join(host, 'x.js'));
const postcss = require('postcss');
const tailwind = require('@tailwindcss/postcss');
const pkg = path.join(host, 'vendor/wirechat/wirechat');
mkdirSync(path.join(host, 'resources/css'), { recursive: true });
copyFileSync(path.join(pkg, 'resources/css/app.scss'), path.join(pkg, 'resources/css/app.as.css'));

const size = (buf) => ({ raw: buf.length, gzip: gzipSync(buf, { level: 9 }).length, brotli: brotliCompressSync(buf).length });
async function build(name, imports, minify) {
    const from = path.join(host, `resources/css/${name}.css`);
    const css = imports + "\n@custom-variant dark (&:where(.dark, .dark *));\n";
    writeFileSync(from, css);
    const result = await postcss([tailwind({ base: host, optimize: minify })]).process(css, { from });
    return result.css;
}
const lib = "@import '../../vendor/wirechat/wirechat/resources/css/app.scss';";
const out = {
    package_scss_source: size(readFileSync(path.join(pkg, 'resources/css/app.scss'))),
    host_readme_snippet_min: await build('readme', `@import 'tailwindcss';\n${lib}`, true),
    package_sources_only_min: await build('only', `@import 'tailwindcss' source(none);\n${lib}`, true),
    tailwind_without_wirechat_min: await build('none', "@import 'tailwindcss' source(none);", true),
    via_css_extension_min: await build('ascss', "@import 'tailwindcss' source(none);\n@import '../../vendor/wirechat/wirechat/resources/css/app.as.css';", true),
};
const scss = out.package_sources_only_min;
const report = { identical_scss_vs_css_extension: scss === out.via_css_extension_min };
for (const [k, v] of Object.entries(out)) report[k] = typeof v === 'string' ? size(Buffer.from(v)) : v;
// Classes that occur only in package views or src/Livewire.
report.probe = Object.fromEntries(['.wc-textarea', '\\@3xl\\:grid', '.rounded-\\[1\\.5rem\\]', '.max-h-20', '.wc-scrollbar-theme', '.text-\\[15px\\]']
    .map((c) => [c, { with: scss.includes(c), without: out.tailwind_without_wirechat_min.includes(c) }]));
try { postcss.parse(readFileSync(path.join(pkg, 'resources/css/app.scss'), 'utf8')); report.postcss_plain_parse = 'ok'; } catch (e) { report.postcss_plain_parse = String(e); }
console.log(JSON.stringify(report, null, 2));
