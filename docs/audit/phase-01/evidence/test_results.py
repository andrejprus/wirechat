#!/usr/bin/env python3
"""JUnit XML -> per-run totals and per-file counts.
python3 -I test_results.py out.json name=junit.xml [name=junit.xml ...]"""
import json, re, sys
import xml.etree.ElementTree as ET

def file_of(case):
    raw = case.get("file") or ""
    if "/tests/" in raw:
        return "tests/" + raw.split("::")[0].split("/tests/", 1)[1]
    if raw.startswith("tests/"):
        return raw.split("::")[0]
    cls = (case.get("class") or "").replace(".", "\\")
    return cls.replace("Wirechat\\Wirechat\\Tests", "tests").replace("Tests\\", "tests\\").replace("\\", "/") + ".php"

runs = {}
for arg in sys.argv[2:]:
    name, path = arg.split("=", 1)
    files, total = {}, dict(tests=0, passed=0, failed=0, errored=0, skipped=0, assertions=0)
    failures = []
    for c in ET.parse(path).iter("testcase"):
        f = file_of(c)
        state = next((s for tag, s in (("error", "errored"), ("failure", "failed"), ("skipped", "skipped")) if c.find(tag) is not None), "passed")
        total["tests"] += 1
        total[state] += 1
        total["assertions"] += int(c.get("assertions") or 0)
        row = files.setdefault(f, dict(tests=0, passed=0, failed=0, errored=0, skipped=0))
        row["tests"] += 1
        row[state] += 1
        if state in ("errored", "failed"):
            node = c.find("error") if state == "errored" else c.find("failure")
            text = re.sub(r"(/private)?/(tmp|Users)/\S*?/(src|tests|vendor|database)/", r"\3/", node.text or "")
            failures.append({"file": f, "test": c.get("name"), "detail": " ".join(text.split())[:300]})
    runs[name] = {"totals": total, "failures": failures, "files": dict(sorted(files.items()))}
json.dump({"commit": "b7e36f471ae90a238f90cfc2d9514b4a860e9d72", "coverage_percent": None, "runs": runs}, open(sys.argv[1], "w"), indent=1)
