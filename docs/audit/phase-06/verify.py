"""Check the recorded Phase 06 evidence from the checkout with Python 3.9+."""

from collections import Counter
import hashlib
import json
from pathlib import Path
import re
from statistics import median

HERE = Path(__file__).resolve().parent
PROJECT = HERE.parents[2]
assert __debug__, "Run without -O so assertions are active"
data = {p.stem: json.loads(p.read_text(encoding="utf-8")) for p in HERE.glob("*.json")}
assert all(data.values())
reports = sorted(HERE.glob("[0-9][0-9]-*.md"))
assert [p.name[:2] for p in reports] == [f"{i:02}" for i in range(35)]
guide = (HERE / "README.md").read_text(encoding="utf-8")
for p in reports:
    doc = p.read_text(encoding="utf-8")
    assert len(doc.strip()) > 260 and p.name in guide, p
ru = HERE / "REPORT.ru.md"
assert ru.name in guide
sections = re.split(r"^## (\d+)\. [^\n]+$", ru.read_text(encoding="utf-8"), flags=re.M)
assert sections[1::2] == [str(i) for i in range(1, 37)]
for p in [*reports, HERE / "README.md", ru]:
    for href in re.findall(r"\]\(([^#)]+)", p.read_text(encoding="utf-8")):
        if not href.startswith("https://"):
            assert (p.parent / href).exists(), (p, href)
for batch in data["changes"]["batches"]:
    for name in batch["files"]:
        assert (PROJECT / name).is_file(), name
    for name in batch["evidence"]:
        assert (HERE / name).is_file(), name
assert data["changes"]["initial_commit"] == data["progress"]["base"]
assert len(data["models"]) == 13 and len(data["relationships"]) == 47
tables = {}
for name, meta in data["models"].items():
    assert (PROJECT / meta["file"]).is_file() and meta["key"] in meta["columns"]
    tables[meta["table"]] = meta
    assert len(meta["relations"]) == sum(r["model"] == name for r in data["relationships"])
for r in data["relationships"]:
    assert r["model"] in data["models"] and (PROJECT / r["source"].split(":")[0]).is_file()
    if r["foreign_table"] in tables:
        for key in ["foreign_key", "morph_type", "related_pivot_key"]:
            if r[key]:
                assert r[key] in tables[r["foreign_table"]]["columns"], r
indexes = data["indexes"]
for table, items in indexes.items():
    for item in items:
        assert set(item["columns"]) <= set(tables[table]["columns"])
assert sum(not i["primary"] for t, ix in indexes.items() if t.startswith("wirechat_") for i in ix) == 41

plans = data["execution-plans"]
fps = data["query-fingerprints"]
for key, fp in fps.items():
    assert hashlib.sha256(fp["sql"].encode()).hexdigest()[:16] == key
    assert "'" not in fp["sql"] and not re.search(r"\b\d+\b", fp["sql"])
    assert set(fp["tables"]) <= tables.keys()
for rec in data["index-recommendations"]:
    table = rec["table"]
    assert {col.split()[0] for col in rec["columns"]} <= set(tables[table]["columns"])
    assert set(rec["existing_overlap"]) <= {i["name"] for i in indexes[table]}
    if "fingerprint" in rec["evidence"]:
        assert table in fps[rec["evidence"]["fingerprint"]]["tables"]
        assert set(rec["evidence"]["plans"]) <= plans["sqlite_profiles"].keys()
    elif "feature" in rec["evidence"]:
        assert rec["evidence"]["feature"] in data["feature-plans"]
assert sum(bool(i["disposable_trial"]) for i in data["index-recommendations"]) == 4


def validate_sample(metrics, samples, ranges=None):
    assert len(samples) == 5
    for key in samples[0]:
        values = [sample[key] for sample in samples]
        if all(v is None for v in values):
            assert metrics[key] is None and key == "snapshot"
        else:
            assert min(values) >= 0 and metrics[key] == median(values)
        if ranges:
            limits = (None, None) if values[0] is None else (min(values), max(values))
            assert ranges[key] == {"min": limits[0], "max": limits[1]}
        if key in {"queries", "models"}:
            assert len(set(values)) == 1


cases = {(r["dataset"], r["scenario"]): r for r in data["comparison"]}
assert len(cases) == len(data["comparison"]) == 44


def report_values(size, name, columns):
    values = cases[size, name]["metrics"]
    pairs = [f"{values[k]['before']} → {values[k]['after']}" for k in columns]
    return " / ".join(pairs).replace(".", ",")


# The Russian tables follow the original benchmark order and include the slower cases.
labels = []
for section, columns in [(23, ["queries"]), (24, ["models"]), (25, ["ms", "sql_ms"]), (26, ["peak_kb"])]:
    rows = [line.split(" | ") for line in sections[2 * section].splitlines() if line.startswith("| ")][2:]
    current = [row[0] for row in rows]
    assert len(set(current)) == len(rows) == 22 and (not labels or labels == current)
    labels = current
    for index, name in enumerate(data["benchmarks-before"]["small"]["results"]):
        row = rows[index]
        expected = [report_values(size, name, columns) for size in ["small", "large"]]
        assert [row[1], row[2].removesuffix(" |")] == expected, (section, name)

for stage in ("before", "after"):
    runs = data["benchmarks-" + stage]
    traces = data["queries-" + stage]
    assert traces["connection"] == "testbench" and traces["driver"] == "sqlite"
    occurrences, repeats, workflows = Counter(), Counter(), Counter()
    assert set(runs) == {"small", "large"}
    for size, dataset in runs.items():
        assert dataset["size"] == data["benchmarks-before"][size]["size"]
        assert len(dataset["results"]) == 22
        for label, m in dataset["results"].items():
            validate_sample(m, m["iterations"], m["ranges"])
            sql = traces["datasets"][size][label]
            hyd = data["hydration-" + stage][size][label]
            stmts = sql["statements"]
            assert len(stmts) == sql["queries"] == m["queries"]
            assert sum(s["rows"] or 0 for s in stmts) == sql["rows"] == m["rows"]
            assert sum(s["models"] for s in stmts) == hyd["models"] == m["models"]
            assert sum(h["count"] for h in hyd["by_class"].values()) == hyd["models"]
            assert sum(h["repeated"] for h in hyd["by_class"].values()) == hyd["repeated"]
            assert sum(bool(s["repeat_of"]) for s in stmts) == sql["exact_repeats"]
            assert Counter(s["phase"] for s in stmts) == sql["phases"]
            assert round(sum(s["ms"] for s in stmts), 3) == sql["sql_ms"]
            for n, s in enumerate(stmts, 1):
                key = s["shape"]
                occurrences[key] += 1
                workflows[key, size + "/" + label] += 1
                assert s["seq"] == n and s["site"] in traces["source_map"]
                assert sum(h["by_query"].get(str(n), 0) for h in hyd["by_class"].values()) == s["models"]
                if s["repeat_of"]:
                    repeats[key] += 1
                    assert 0 < s["repeat_of"] < n and stmts[s["repeat_of"] - 1]["shape"] == key
                if s["plan"]:
                    assert s["plan"] in fps[key][stage]["plans"] and s["plan"] in plans["sqlite_profiles"]
            for key, step in cases[size, label]["metrics"].items():
                assert step[stage] == m[key]
                a, b = step["after"], step["before"]
                delta = None if a is None or b is None else round(a - b, 4)
                assert delta == step["delta"]
                assert step["percent"] == (None if not b or delta is None else round(delta * 100 / b, 2))
    for key, fp in fps.items():
        if stage in fp:
            assert occurrences[key] == fp[stage]["executions"]
            assert repeats[key] == fp[stage]["same_bindings"]
            for flow, count in fp[stage]["workflows"].items():
                assert workflows[key, flow] == count

for run, samples in data["repeat-measurements"].items():
    original = data["benchmarks-" + run.split("-")[-1]]
    for size, name in cases:
        row = samples[size][name]
        validate_sample(row["metrics"], row["iterations"])
        for key in ["queries", "models", "rows"]:
            assert row["metrics"][key] == original[size]["results"][name][key]
test = (PROJECT / "tests/Feature/Database/QueryBudgetTest.php").read_text(encoding="utf-8")
bounds = re.findall(r"'([^']+)' => \[(\d+), (\d+)\]", test)
assert len(bounds) == len(data["budget-observations"]["workflows"]) == 48
for name, sql, models in bounds:
    pair = [int(sql), int(models)]
    assert data["query-budgets"][name] == dict(max_queries=pair[0], max_models=pair[1])
    assert data["budget-observations"]["workflows"][name] == [pair, pair]
assert "expectsDatabaseQueryCount(1)" in test and "toBe(50)" in test
for mode in ["count", "exists"]:
    assert data["query-budgets"]["unread " + mode] == dict(exact_queries=1, exact_models=50)
for section in ["read_write_workflows", "package_prefix_only"]:
    matrix = data["compatibility-matrix"][section]
    assert len(matrix) == 8
    for name in plans["engines"]:
        assert matrix[name]["result"] == "passed" and matrix[name]["assertions"] > 0
        assert matrix[name]["connection_prefix"] == ("host_" if section == "read_write_workflows" else "")
        assert matrix[name]["package_prefix"] == "chat_"
        assert plans["engines"][name]
for series, group in data["scaling"]["before"].items():
    assert set(group) <= set(data["scaling"]["after"][series]), series
assert "100000" in data["scaling"]["after"]["messages"]
assert data["scaling"]["after"]["invite links"]["100"]["queries"] == 17
unread = reports[13].read_text(encoding="utf-8")
for distribution in ("none", "one", "half", "all"):
    values = [data["scaling"][stage]["exists " + distribution]["100000"]["sql_ms"] for stage in ("before", "after")]
    for mode in ("count", "exists"):
        samples = data["scaling"]["after"][f"paired {distribution} {mode}"]
        assert len(samples) == 7
        assert all((run["queries"], run["models"]) == (2, 0) for run in samples.values())
        values.append(median(run["sql_ms"] for run in samples.values()))
    assert f"| {distribution} | " + " | ".join(map(str, values)) + " |" in unread


def check_redaction(obj):
    if isinstance(obj, dict):
        for k, v in obj.items():
            assert k not in {"raw_sql", "raw_bindings", "binding_hash", "token_value", "contents"}
            if k == "password":
                assert v == "hashed"  # Laravel model cast
            if k == "bindings":
                assert isinstance(v, int)
            check_redaction(v)
    elif isinstance(obj, list):
        for value in obj:
            check_redaction(value)
    elif isinstance(obj, str):
        assert not re.search(r"\S+@\S+\.\w+|/Users/|/private/tmp/|Bearer [\w.-]+", obj), "Review redaction"
        assert not re.search(r"\b[\da-f]{8}-(?:[\da-f]{4}-){3}[\da-f]{12}\b", obj, re.I)


check_redaction(data)
print(f"Phase 06 evidence verified: {len(cases)} workflows, {len(fps)} SQL shapes, 50 budgets")
