#!/usr/bin/env python3
"""Check the audit documents against a checkout of the baseline commit.

Usage: python3 -I verify_audit.py /path/to/clone-at-baseline
"""
import json, pathlib, re, sys

ROOT = pathlib.Path(__file__).resolve().parent.parent
BASE = pathlib.Path(sys.argv[1]).resolve()
problems = []

for f in ROOT.rglob("*.json"):
    try:
        json.loads(f.read_text())
    except ValueError as e:
        problems.append(f"bad json {f.relative_to(ROOT)}: {e}")

findings = json.loads((ROOT / "findings.json").read_text())
ids = [x["id"] for x in findings]
if len(ids) != len(set(ids)):
    problems.append("duplicate finding ids")
for x in findings:
    if not x.get("evidence"):
        problems.append(f"{x['id']}: no evidence")
    for f in x.get("files", []):
        target = BASE / f["path"]
        if not target.exists():
            problems.append(f"{x['id']}: missing path {f['path']}")
            continue
        numbers = [int(n) for n in re.findall(r"\d+", str(f.get("lines") or ""))]
        if numbers and target.is_file():
            total = len(target.read_text(errors="replace").splitlines())
            if max(numbers) > total:
                problems.append(f"{x['id']}: {f['path']} has {total} lines, cites {max(numbers)}")
    method, cls = x.get("method"), x.get("class")
    if method:
        sources = "".join((BASE / f["path"]).read_text(errors="replace")
                          for f in x.get("files", []) if (BASE / f["path"]).is_file())
        for name in re.findall(r"[A-Za-z_]\w*", str(method).split("(")[0])[-1:]:
            if not re.search(rf"function\s+{name}\b", sources):
                problems.append(f"{x['id']}: method {name} ({cls}) not in cited files")

for x in findings:
    if x.get("class"):
        short = re.findall(r"[A-Za-z_]\w*", str(x["class"]).split(",")[0])
        if short and not any(BASE.glob(f"**/{short[-1]}.php")) and short[-1] not in {p.stem for p in (BASE / "vendor").rglob("*.php")}:
            problems.append(f"{x['id']}: class {x['class']} not found")

known = set(ids) | {a for x in findings for a in x.get("also_reported_as", [])}
for doc in ROOT.rglob("*.md"):
    for ref in set(re.findall(r"WC-(?!PERF-BENCH)[A-Z0-9]+-\d{3}", doc.read_text(errors="replace"))):
        if ref not in known:
            problems.append(f"{doc.relative_to(ROOT)}: unknown finding {ref}")

for doc in ROOT.rglob("*.md"):
    text = doc.read_text(errors="replace")
    for link in re.findall(r"\]\((?!https?://|#|mailto:)([^)\s]+)\)", text):
        if not (doc.parent / link.split("#")[0]).exists():
            problems.append(f"{doc.relative_to(ROOT)}: broken link {link}")

SECRET = re.compile(r"/Users/[A-Za-z]|base64:[A-Za-z0-9+/]{30,}|[\w.+-]+@(?!example\.)[\w-]+\.(?:com|net|org)\b")
for f in ROOT.rglob("*"):
    if f.is_file() and f.suffix != ".png" and f.name != "verify_audit.py":
        for number, line in enumerate(f.read_text(errors="replace").splitlines(), 1):
            hit = SECRET.search(line)
            if hit:
                problems.append(f"{f.relative_to(ROOT)}:{number}: path, key or address: {hit.group(0)[:12]}...")
                break

missing = [f"{n:02d}" for n in range(41) if not list(ROOT.glob(f"{n:02d}-*.md"))]
if missing:
    problems.append("missing documents: " + ", ".join(missing))
for f in ROOT.rglob("*"):
    if f.is_file() and f.stat().st_size == 0:
        problems.append(f"empty file {f.relative_to(ROOT)}")
    elif f.suffix == ".md" and "@@" in f.read_text() and re.search(r"@@[A-Z]+@@", f.read_text()):
        problems.append(f"unfilled placeholder in {f.relative_to(ROOT)}")

print("\n".join(problems) or "OK")
print(f"{len(problems)} problem(s), {len(findings)} findings checked")
sys.exit(1 if problems else 0)
