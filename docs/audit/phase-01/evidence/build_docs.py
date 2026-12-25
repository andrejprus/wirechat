"""Audit evidence (Phase 01): turn the measured JSON files into inventories,
metrics and Markdown tables.

    python3 -I build_docs.py <AUDIT_OUT> <phase-01 dir>

Reads schema-int.json, schema-uuid.json, models.json, workflows.json,
growth.json, scale.json, probes.json, index-choice.json. No bindings are written.
"""
import collections
import json
import pathlib
import re
import sys

src, dst = map(pathlib.Path, sys.argv[1:3])
load = lambda n: json.loads((src / n).read_text())
SHA = 'b7e36f471ae90a238f90cfc2d9514b4a860e9d72'

# ---- models inventory (framework traits dropped) ----
models = load('models.json')
keep = {'HasFactory', 'SoftDeletes', 'Actionable', 'Actor', 'HasDynamicIds', 'HasTypedColumns'}
for m in models.values():
    m['traits'] = [t for t in m['traits'] if t in keep]
    m.pop('config_override_key', None)
(dst / 'inventories/models.json').write_text(json.dumps({'commit': SHA, 'generated_by': 'evidence/ModelInventoryTest.php', 'models': models}, indent=2) + '\n')

# ---- metrics ----
wf = load('workflows.json')
for w in wf['workflows'].values():
    w.pop('shapes', None)
used = collections.defaultdict(list)
for sql, plan in wf['plans'].items():
    for line in plan:
        m = re.search(r'USING (?:COVERING )?INDEX (\S+)', line)
        if m:
            used[m.group(1)].append(sql)
schema = load('schema-int.json')
index_inventory = []
for table, t in schema['tables'].items():
    for i in t['indexes']:
        index_inventory.append({'table': table, **i, 'plan_lines_in_measured_workflows': len(used.get(i['name'], []))})
(dst / 'metrics/database.json').write_text(json.dumps({
    'commit': SHA, 'sqlite': schema['sqlite'], 'timing_note': 'loaded machine, timings are noisy; query counts are exact',
    'workflows': wf['workflows'], 'growth': load('growth.json'), 'scale': load('scale.json'),
    'index_choice': load('index-choice.json'), 'probes': load('probes.json'), 'indexes': index_inventory,
    'query_plans': wf['plans'],
}, indent=1) + '\n')

# ---- schema tables ----
uuid = load('schema-uuid.json')['tables']
out = []
soft = {'wirechat_messages'}
for table, t in schema['tables'].items():
    out.append(f"### {table}\n")
    out.append('| column | type (int keys) | type (UUID mode) | null | default | key |')
    out.append('|---|---|---|---|---|---|')
    ut = {c['name']: c['type'] for c in uuid[table]['columns']}
    fks = {f['column']: f for f in t['foreign_keys']}
    for c in t['columns']:
        key = 'PK' if c['pk'] else ''
        if c['name'] in fks:
            f = fks[c['name']]
            key = f"FK {f['references']} on delete {f['on_delete']}"
        other = ut[c['name']] if ut[c['name']] != c['type'] else '='
        out.append(f"| {c['name']} | {c['type']} | {other} | {'yes' if c['nullable'] else 'no'} | {c['default'] or ''} | {key} |")
    out.append('\nIndexes: ' + '; '.join(f"`{i['name']}` ({', '.join(i['columns'])}){' UNIQUE' if i['unique'] else ''}" for i in t['indexes']))
    has_deleted = any(c['name'] == 'deleted_at' for c in t['columns'])
    note = 'Eloquent SoftDeletes' if table in soft else ('`deleted_at` column exists but the model does not use SoftDeletes' if has_deleted else 'none')
    out.append(f"\nSoft deletes: {note}.\n")
(src / 'schema-tables.md').write_text('\n'.join(out))

# ---- index table ----
rows = ['| table | index | columns | unique | plan lines using it* |', '|---|---|---|---|---|']
for i in index_inventory:
    rows.append(f"| {i['table'].removeprefix('wirechat_')} | `{i['name']}` | {', '.join(i['columns'])} | {'yes' if i['unique'] else ''} | {i['plan_lines_in_measured_workflows']} |")
(src / 'index-table.md').write_text('\n'.join(rows))

# ---- workflow table ----
rows = ['| workflow | queries | distinct shapes | row writes (outside tx) | transactions | models hydrated | most repeated shape |', '|---|---|---|---|---|---|---|']
for n, w in wf['workflows'].items():
    top = max(w['repeated'], key=lambda r: r['count'], default=None)
    label = ''
    if top and top['count'] > 2:
        s = top['sql']
        verb = s.split()[0]
        tab = re.search(r'(?:from|into|update) "(\w+)"', s)
        label = f"{top['count']}x {verb} {tab.group(1).removeprefix('wirechat_') if tab else ''}"
    rows.append(f"| {n} | {w['queries']} | {w['distinct_shapes']} | {w['writes']} ({w['writes_outside_tx']}) | {w['transactions_begun']} | {w['models']} | {label} |")
(src / 'workflow-table.md').write_text('\n'.join(rows))

# ---- growth table ----
g = load('growth.json')
rows = ['| scenario (N = records) | N=1 | N=10 | N=50 | N=100 | N=500 |', '|---|---|---|---|---|---|']
for n, v in g.items():
    cells = [f"{v[k]['queries']} / {v[k]['models']}" if k in v else 'null' for k in ('1', '10', '50', '100', '500')]
    rows.append(f"| {n} | " + ' | '.join(cells) + ' |')
(src / 'growth-table.md').write_text('\n'.join(rows))

# ---- scale table ----
s = load('scale.json')
rows = ['| data | variant | chat list open, SQL ms | chat open, SQL ms | total unread, SQL ms |', '|---|---|---|---|---|']
for k, v in s.items():
    for variant, ops in v.items():
        if variant == 'participant_delete_ms':
            continue
        rows.append(f"| {k} | {variant} | {ops['chat list open']['sql_ms']} | {ops['chat open']['sql_ms']} | {ops['total unread']['sql_ms']} |")
(src / 'scale-table.md').write_text('\n'.join(rows))
