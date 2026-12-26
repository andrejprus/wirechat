#!/usr/bin/env python3
"""Merge fragments/*-findings.json into findings.json and generate 36, 38 and 39.

Run from anywhere: python3 -I docs/audit/phase-01/evidence/merge_findings.py
"""
import json, pathlib, collections

ROOT = pathlib.Path(__file__).resolve().parent.parent

# kept id -> ids that describe the same defect (judged by reading the findings)
DUPLICATES = {
    "WC-ARCH-013": ["WC-COMPAT-002"],
    "WC-COMPAT-004": ["WC-ARCH-011", "WC-DOC-001"],
    "WC-QUEUE-001": ["WC-LW-010", "WC-DB-005"],
    "WC-LW-003": ["WC-RT-002"],
    "WC-LW-015": ["WC-RT-005"],
    "WC-LW-013": ["WC-RT-007"],
    "WC-ARCH-007": ["WC-CACHE-002"],
    "WC-DB-011": ["WC-QUEUE-005"],
    "WC-DB-004": ["WC-QUEUE-004"],
    "WC-ACL-003": ["WC-LW-017"],
    "WC-VITE-002": ["WC-JS-008"],
    "WC-DB-007": ["WC-LW-011"],
    "WC-DB-002": ["WC-LW-012"],
}
# P1/P2 findings were rechecked at a later commit: metrics/head-recheck.json.
RECHECK = json.loads((ROOT / "metrics" / "head-recheck.json").read_text())
HEAD_STATUS = {k: f"{v['status']} at {RECHECK['head']}: {v['evidence']}"
               for k, v in RECHECK["results"].items() if v["status"] != "present"}
PRIORITY = ["P0", "P1", "P2", "P3", "P4"]

raw = {}
for f in sorted((ROOT / "fragments").glob("*-findings.json")):
    for item in json.loads(f.read_text()):
        assert item["id"] not in raw, "duplicate id " + item["id"]
        raw[item["id"]] = item

for keep, drops in DUPLICATES.items():
    main = raw[keep]
    main["also_reported_as"] = drops
    for drop in drops:
        other = raw.pop(drop)
        for key in ("files", "evidence", "regression_tests", "acceptance_criteria"):
            have = main.setdefault(key, [])
            have += [v for v in (other.get(key) or []) if v not in have]
        if PRIORITY.index(other["priority"]) < PRIORITY.index(main["priority"]):
            main["priority"] = other["priority"]

for key, status in HEAD_STATUS.items():
    if key in raw:
        raw[key]["head_status"] = status
items = sorted(raw.values(), key=lambda x: (PRIORITY.index(x["priority"]), x["id"]))
(ROOT / "findings.json").write_text(json.dumps(items, indent=2, ensure_ascii=False) + "\n")
count = collections.Counter(x["priority"] for x in items)


def cell(text):
    return str(text).replace("|", "\\|").replace("\n", " ")


def where(item):
    f = item["files"][0] if item.get("files") else None
    if not f:
        return ""
    return f"`{f['path']}{':' + str(f['lines']) if f.get('lines') else ''}`"


def mark(item):
    return {"fixed": " **(fixed at HEAD)**", "changed": " **(changed at HEAD)**", "not_checked": " (not rechecked)"}.get(str(item.get("head_status", "")).split(" ")[0], "")


# 36 technical debt register
out = ["# Technical debt register", "",
       "Generated from [findings.json](findings.json) by `evidence/merge_findings.py`. "
       "Full fields (evidence, reproduction, acceptance criteria, tests) are in the JSON.", "",
       "Counts: " + ", ".join(f"{p} {count[p]}" for p in PRIORITY) + f"; {len(items)} unique, "
       f"{sum(len(v) for v in DUPLICATES.values())} duplicates merged.", "",
       f"All findings describe the baseline. P1 and P2 were rechecked at {RECHECK['head']}; everything not listed here is still present (WC-CONC-001 was reproduced there too):", ""]
out += [f"- {k}: {v}" for k, v in HEAD_STATUS.items()] + [""]
for p in PRIORITY:
    group = [x for x in items if x["priority"] == p]
    if not group:
        out += [f"## {p}", "", "None confirmed.", ""]
        continue
    out += [f"## {p}", "", "| ID | Title | Confidence | Effort | Phase | Location | Also reported as |", "|---|---|---|---|---|---|---|"]
    out += [f"| {x['id']} | {cell(x['title'])}{mark(x)} | {x['confidence']} | {x.get('effort') or ''} "
            f"| {x.get('suggested_phase') or ''} | {where(x)} | {', '.join(x.get('also_reported_as', []))} |" for x in group]
    out.append("")
(ROOT / "36-technical-debt.md").write_text("\n".join(out).rstrip("\n") + "\n")

# 38 risk register
out = ["# Risk register", "",
       "Every P1, plus P2 findings that risk data, delivery or host compatibility. "
       "Likelihood is a judgement, not a measurement.", "",
       "| Finding | Priority | Risk if left | Compatibility risk of fixing |", "|---|---|---|---|"]
risky = {"DB", "STORAGE", "RT", "QUEUE", "CONC", "UPG", "COMPAT", "ARCH", "ACL", "LW"}
for x in items:
    if x["priority"] in ("P0", "P1") or (x["priority"] == "P2" and x["id"].split("-")[1] in risky):
        out.append(f"| {x['id']} | {x['priority']} | {cell(x.get('user_impact') or x['title'])} "
                   f"| {cell(x.get('compatibility_impact') or 'not assessed')} |")
out += ["", "## Process risks seen during the audit", "",
        "- The working tree and `HEAD` were changed by other sessions while the audit ran. "
        "All line numbers refer to the baseline commit; re-check a finding against `HEAD` before fixing it.",
        "- Some audit files were staged or committed by those sessions in intermediate states.",
        "- No CI: nothing re-runs the checks on a commit (WC-CI-001).", ""]
(ROOT / "38-risk-register.md").write_text("\n".join(out).rstrip("\n") + "\n")

# 39 roadmap
NAMES = """Full Repository Audit & Technical Baseline|PHP 8.6 Modernization & Best Practices|Laravel 13 Package Architecture|Composer Dependencies & Package Compatibility|SOLID, Clean Architecture & Refactoring|Eloquent ORM & Database Performance|Database Migrations, Indexes & Query Optimization|Livewire 4 Architecture & Best Practices|Livewire Hydration & State Optimization|Livewire Islands & Partial Rendering|Infinite Scroll & Message Virtualization|Chat Component Refactoring|Conversation Model Refactoring|Real-time Messaging Architecture|Laravel Reverb, Echo & WebSocket|Redis, Cache & Distributed State|Queues, Jobs & Background Processing|Transactions, Concurrency & Idempotency|Message Delivery & Synchronization|Search Engine & Full-Text Search|File Uploads, Attachments & Media|Authorization, Policies & Data Isolation|Tailwind CSS 4|Alpine.js|Blade Components|Vite & Asset Optimization|JavaScript Performance & Memory Management|UI/UX & Unified Design System|Mobile-First & Responsive Design|Accessibility & Keyboard Navigation|Localization, Internationalization & RTL|Pest & Automated Testing|Browser & End-to-End Testing|Performance & Load Testing|PHPStan, Larastan & Code Quality|GitHub Actions & CI/CD|Production Deployment & Scalability|Logging, Monitoring & Observability|Package Documentation & Developer Experience|Final Repository Audit & Production Readiness""".split("|")

# phase -> (objective, depends on, constraints, benchmarks, risk)
PLAN = {
    2: ("Use PHP 8.6 features only where they make code clearer or safer.", [32, 35], "No public signature changes.", "none", "Low"),
    3: ("Fix panel, guard and provider behaviour.", [32], "Panel methods are public API: additive changes only.", "none", "Medium"),
    4: ("Make the documented install deliver this code.", [], "Package name and namespace decide how hosts upgrade; owner decision.", "clean-host install", "Medium"),
    5: ("Split oversized classes along the boundaries in 06 and 37.", [32, 36, 12], "Livewire action names and events stay.", "query and byte budgets", "High"),
    6: ("Make message visibility queries cheap and independent of history size.", [32, 7], "Global scope behaviour is relied on by hosts.", "history profiles in 29", "High"),
    7: ("Add the indexes the planner needs; decide on key types.", [32], "Additive migrations only; never rewrite shipped ones.", "EXPLAIN QUERY PLAN, history profiles", "Medium"),
    8: ("Make the loaded window and list correct and cheap per request.", [32], "Component aliases and events stay.", "query counts per request", "Medium"),
    9: ("Reduce state and response size.", [8], "none", "snapshot and response bytes", "Medium"),
    10: ("Isolate message history and list rows so one event does not re-render everything.", [9, 11], "Published views keep working.", "response bytes per incoming message", "Medium"),
    11: ("Bound the chat window and chat list.", [32, 33, 8], "Scroll behaviour, jump-to-message and unread separator stay.", "1000-message and 1000-conversation sweeps", "High"),
    12: ("Extract send, history and announce responsibilities from Chat.", [32, 8, 11], "Public actions and events stay.", "query budgets", "High"),
    13: ("Split Conversation and define an explicit viewer scope.", [6], "Public model methods are extension points.", "query budgets", "High"),
    14: ("One correct delivery path for every message event.", [32], "Event names, channels and payload keys stay.", "payload bytes", "Medium"),
    15: ("Fit payloads into server limits and fix subscriptions.", [14], "Event payload keys are consumed by hosts.", "payload bytes for Cyrillic and emoji", "Medium"),
    16: ("Scope static and singleton caches to the request.", [32], "none", "none", "Low"),
    17: ("Batch fan-out, bound expiry work, register commands.", [32], "Job class names and queue names stay or are aliased.", "queries per recipient", "Medium"),
    18: ("Make group, delete and file operations atomic.", [32, 7], "Events still dispatch after commit.", "none", "High"),
    19: ("Keep every open window consistent after send, delete and reconnect.", [32, 33, 14], "none", "none", "Medium"),
    20: ("Bound and correct search on every supported engine.", [32, 36], "searchUsersUsing() and searchable attributes stay.", "search profiles", "Medium"),
    21: ("Keep files and records consistent; safer default visibility.", [32, 18], "Changing default visibility affects existing URLs.", "upload memory", "Medium"),
    22: ("Apply the intended access rules on every entry point.", [32], "Hosts may rely on current middleware behaviour.", "none", "Medium"),
    23: ("Fix token and dark-mode defects.", [], "Host theming variables stay.", "CSS size", "Low"),
    24: ("Fix Alpine lifecycle errors and listener cleanup.", [33], "Browser event names stay.", "listener counts", "Medium"),
    25: ("Reduce rendered markup and layout coupling.", [33], "Published view overrides.", "HTML bytes per message", "Medium"),
    26: ("Version published assets and remove dead files.", [], "Asset paths stay.", "asset sizes", "Low"),
    27: ("Reduce per-message listeners, observers and nodes.", [11, 24], "none", "listeners and nodes per message", "Medium"),
    28: ("Keep one design system across states.", [33], "Colour changes stay small (owner allows contrast fixes).", "none", "Low"),
    29: ("Fix narrow-screen overflow and touch targets.", [33], "none", "none", "Low"),
    30: ("Keyboard focus, announcements, landmarks, reduced motion.", [33], "none", "axe scans", "Low"),
    31: ("RTL and locale-aware dates.", [], "Translation keys and namespaces stay.", "none", "Low"),
    32: ("Close the regression gaps before refactoring.", [36], "Do not weaken existing assertions.", "none", "Low"),
    33: ("Automated browser coverage of scroll, reconnect, widget and multi-tab.", [32], "none", "none", "Low"),
    34: ("Byte and query budgets as tests; run larger profiles on an idle machine.", [32], "none", "profiles in 29 including XL", "Low"),
    35: ("Raise analysis strictness gradually.", [36], "No new baseline or wider exclusions.", "none", "Low"),
    36: ("Run tests, analysis, format check and build on every push, with an engine matrix.", [], "Matches the local scripts.", "none", "Low"),
    37: ("Document workers, schedule, limits and storage for production (SQLite).", [17, 21], "SQLite stays supported.", "concurrent writers", "Medium"),
    38: ("Log delivery, queue and storage failures with context.", [], "No mandatory dependency; never log message bodies.", "none", "Low"),
    39: ("A working install and upgrade guide; current API lists.", [4], "none", "none", "Low"),
    40: ("Re-audit and compare with this baseline.", list(range(2, 40)), "none", "all of 29", "Low"),
}

# Wave 1 is targeted fixes by finding id, ahead of the phase that reworks the area.
P1_WAVE0 = ["WC-COMPAT-001"]
P1_WAVE1 = ["WC-ARCH-013", "WC-RT-001", "WC-LW-001", "WC-LW-003", "WC-ARCH-001",
            "WC-DB-001", "WC-DB-002", "WC-QUEUE-001"]
P1_LATER = {"WC-LW-008": "needs browser tests and a window design first: phase 11"}

WAVES = [
    ("Wave 0: safety net", [36, 32, 4], "CI, the missing regression tests, an honest install path."),
    ("Wave 2: data, rendering, browser tests", [7, 6, 33, 8, 11, 9, 24, 27], "Bound the window before optimising inside it."),
    ("Wave 3: consistency", [17, 3, 14, 15, 19, 16, 18, 21, 22, 20], ""),
    ("Wave 4: structure", [13, 12, 5, 35, 2, 10], "Only after behaviour is pinned."),
    ("Wave 5: frontend and product", [23, 25, 26, 28, 29, 30, 31], "Can run beside waves 3 and 4."),
    ("Wave 6: operations and close", [34, 37, 38, 39, 40], ""),
]
order = [n for _, phases, _ in WAVES for n in phases]
assert sorted(order) == list(range(2, 41)), "every phase exactly once"
for n in order:
    late = [d for d in PLAN[n][1] if order.index(d) > order.index(n)]
    assert not late, f"phase {n} runs before {late}"
p1 = {x["id"] for x in items if x["priority"] in ("P0", "P1")}
assert p1 == set(P1_WAVE0) | set(P1_WAVE1) | set(P1_LATER), p1 ^ (set(P1_WAVE0) | set(P1_WAVE1) | set(P1_LATER))

out = ["# Modernization roadmap", "",
       "Phase numbers follow the brief. Execution order differs where dependencies require it. "
       "Nothing here has been implemented. Effort is a T-shirt count of the linked findings, not hours.", "",
       "## Recommended execution order", ""]
for index, (title, phases, note) in enumerate(WAVES):
    out.append(f"- **{title}**: phases {', '.join(f'{n:02d}' for n in phases)}. {note}".rstrip())
    if index == 0:
        out.append(f"- **Wave 1: confirmed P1 defects**, small fixes each with a test: {', '.join(P1_WAVE1)}. "
                   "WC-DB-001 was addressed after the baseline: verify only.")
out += [f"- P1 handled later: {k}, {v}." for k, v in P1_LATER.items()]
out += ["", "Sequential: 32 before 05/06/11/12/13; 07 before 06; 08 → 11 → 09/10/27; 12 before 05.",
        "Safe in parallel: 23, 25, 26, 31, 38, 39 with anything that does not touch the same views.", "",
        "## Proposed dependencies (plan, not existing code)", "", "```mermaid", "flowchart LR",
        "  P36[36 CI] --> P32[32 Tests]", "  P32 --> P07[07 Indexes] --> P06[06 ORM] --> P13[13 Conversation]",
        "  P32 --> P08[08 Livewire] --> P11[11 Virtualization] --> P12[12 Chat] --> P05[05 Refactoring]",
        "  P11 --> P10[10 Islands]", "  P11 --> P27[27 JS perf]", "  P32 --> P17[17 Queues] --> P37[37 Deploy]",
        "  P32 --> P14[14 Realtime] --> P15[15 Reverb]", "  P14 --> P19[19 Delivery]",
        "  P07 --> P18[18 Transactions] --> P21[21 Files]", "```", "",
        "01 is this audit."]
for n in range(2, 41):
    objective, deps, constraints, bench, risk = PLAN[n]
    linked = [x for x in items if str(x.get("suggested_phase") or "").zfill(2) == f"{n:02d}"]
    files = sorted({f["path"] for x in linked for f in x.get("files", [])})
    efforts = collections.Counter(x.get("effort") for x in linked if x.get("effort"))
    changes = [f"{x['id']}: {x['recommendation']}" for x in linked if x["priority"] in ("P0", "P1", "P2")]
    tests = [t for x in linked for t in (x.get("regression_tests") or [])]
    accept = [a for x in linked if x["priority"] in ("P1", "P2") for a in (x.get("acceptance_criteria") or [])]

    def few(values, limit):
        text = "; ".join(cell(v).rstrip(".") for v in values[:limit])
        return text + (f"; +{len(values) - limit} more in findings.json" if len(values) > limit else "")

    out += ["", f"## {n:02d}. {NAMES[n - 1]}", "",
            f"- **Objective:** {objective}",
            f"- **Findings:** {', '.join(x['id'] + ' (' + x['priority'] + ')' for x in linked) or 'none; optional work only'}",
            f"- **Files:** {few(['`' + p + '`' for p in files], 8) or 'to be scoped'}",
            f"- **Depends on / prerequisites:** {', '.join(f'{d:02d}' for d in deps) if n != 40 else '02-39'}"
            if deps else "- **Depends on / prerequisites:** none",
            f"- **Changes:** {few(changes, 4) or ('low-priority items listed above' if linked else 'none required by evidence')}",
            f"- **Compatibility constraints:** {constraints}",
            f"- **Deliverables:** code for the linked findings, tests, CHANGELOG entry" if linked else
            "- **Deliverables:** a short assessment; change only with a measured reason",
            f"- **Tests:** {few(tests, 4) or 'existing suite stays green'}",
            f"- **Benchmarks:** {bench}",
            f"- **Acceptance:** {few(accept, 3) or 'linked findings closed with a test; suite, PHPStan and Pint pass'}",
            f"- **Risk:** {risk}. **Effort:** {', '.join(f'{k}×{v}' for k, v in sorted(efforts.items())) or 'not estimated'}"]
(ROOT / "39-modernization-roadmap.md").write_text("\n".join(out).rstrip("\n") + "\n")

print(len(items), dict(count), "unphased:",
      [x["id"] for x in items if not 2 <= int(x.get("suggested_phase") or 0) <= 40])
