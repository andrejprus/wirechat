#!/usr/bin/env python3
"""Usage: F-hardcoded-strings.py REPO_ROOT  -> literal text in package Blade views that bypasses __()."""
import re, sys, glob, os
root = sys.argv[1]
for path in sorted(glob.glob(root + '/resources/views/**/*.blade.php', recursive=True)):
    s = open(path, encoding='utf-8').read()
    def blank(m): return re.sub(r'[^\n]', ' ', m.group(0))
    attrs = [(m.start(), m.group(0)) for m in re.finditer(r'(?<![:\w-])(?:placeholder|title|aria-label|alt|label)="[^"{}$]*[A-Za-z]{2,}[^"{}$]*"', s)]
    for pat in (r'\{\{--.*?--\}\}', r'<!--.*?-->', r'<(script|style|svg)\b.*?</\1>', r'@(script|assets)\b.*?@end\1', r'\{!!.*?!!\}', r'\{\{.*?\}\}',
                r'@[a-zA-Z]+\s*\((?:[^()]|\((?:[^()]|\((?:[^()]|\([^()]*\))*\))*\))*\)', r'@[a-zA-Z]+', r'<(?:"[^"]*"|\'[^\']*\'|[^\'">])*>'):
        s = re.sub(pat, blank, s, flags=re.S)
    rel = os.path.relpath(path, root)
    for pos, a in attrs:
        src = open(path, encoding='utf-8').read()
        print(f"{rel}:{src[:pos].count(chr(10))+1}: attr {a}")
    for n, line in enumerate(s.split('\n'), 1):
        t = line.strip()
        if re.search(r'[A-Za-z]{3,}', t) and not re.search(r'[$\[\]{}=;]|->|=>', t):
            print(f"{rel}:{n}: text {t}")
