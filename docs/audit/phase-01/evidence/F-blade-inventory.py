#!/usr/bin/env python3
"""Usage: F-blade-inventory.py REPO_ROOT  -> markdown table of anonymous Blade components."""
import os, re, sys, glob
root = sys.argv[1]
base = os.path.join(root, 'resources/views/components')
def read(p): return open(p, encoding='utf-8').read()
sources = [p for d in ('resources/views', 'src', 'app', 'resources/demo', 'tests') for p in glob.glob(os.path.join(root, d, '**/*.php'), recursive=True)]
texts = {p: read(p) for p in sources}
print('| Component | Lines | Props | Tag uses in package (views+src) | Other references | Tests/demo |')
print('|---|---|---|---|---|---|')
for path in sorted(glob.glob(base + '/**/*.blade.php', recursive=True)):
    name = os.path.relpath(path, base)[:-len('.blade.php')].replace(os.sep, '.')
    body = read(path)
    m = re.search(r'@props\(\[(.*?)\]\)', body, re.S)
    props = []
    if m:
        for entry in re.findall(r"^\s*'([\w-]+)'|[\[,]\s*'([\w-]+)'\s*(?==>|,|$)", '[' + m.group(1), re.M):
            p = entry[0] or entry[1]
            if p and p not in props: props.append(p)
    tag = re.compile(r'<x-wirechat::' + re.escape(name) + r'(?![\w.\-])')
    ref = re.compile(r"""wirechat::(?:components\.)?""" + re.escape(name) + r"""(?![\w.\-])""")
    tags = other = ext = 0
    for p, t in texts.items():
        rel = os.path.relpath(p, root)
        t2 = re.sub(r'</x-[\w.:\-]+\s*>', '', t)
        n = len(tag.findall(t2)); o = max(len(ref.findall(t2)) - n, 0)
        if rel.startswith(('resources/views', 'src')):
            if p != path: tags += n; other += o
        else: ext += n + o
    print(f"| `{name}` | {body.count(chr(10))+1} | {', '.join(props) or '-'} | {tags} | {other} | {ext} |")
