#!/usr/bin/env python3
"""Medians of H-browser.mjs output into metrics/browser.json. Usage: python3 H-report.py <results.jsonl>"""
import json
import statistics as st
import sys
from pathlib import Path

audit = Path(__file__).resolve().parent.parent
rows = [json.loads(line) for line in open(sys.argv[1])]
checks = [r for r in rows if r['type'] == 'checkpoint']
steps = [r for r in rows if r['type'] == 'loadOlder']
errors = [r for r in rows if r['type'] == 'errors']


def summary(values):
    values = [v for v in values if v is not None]
    if not values:
        return None
    return {k: round(f(values), 4) for k, f in (('median', st.median), ('min', min), ('max', max))} | {'n': len(values)}


def group(dicts):
    dicts = [d for d in dicts if d]
    return {k: summary([d.get(k) for d in dicts]) for k in dicts[0]} if dicts else None


results = []
for size in sorted({c['size'] for c in checks}):
    at = [c for c in checks if c['size'] == size]
    reach = [sum(s['ms'] for s in steps if s['run'] == c['run'] and s['to'] <= c['state']['messages']) for c in at]
    results.append({
        'loaded_messages_target': size,
        'runs': len(at),
        'load_average_1m': summary([c['load1'] for c in at]),
        'navigation': group([c['navigation'] for c in at]),
        'state': group([c['state'] for c in at]),
        'full_rerender_refresh': group([c['rerender'] for c in at]),
        'scroll_load_older': group([c['loadOlder'] for c in at]),
        'new_incoming_message': group([c['newMessage'] for c in at]),
        'sum_of_load_older_ms_to_get_here': summary(reach) if size > 10 else None,
    })

BINS = ((0, 100), (100, 250), (250, 500), (500, 750), (750, 1000))
curve = []
for low, high in BINS:
    at = [s for s in steps if low <= s['from'] < high]
    if at:
        curve.append({'loaded_before': f'{low}-{high}'} | {k: summary([s.get(k) for s in at]) for k in
                     ('ms', 'serverMs', 'responseBytes', 'scriptMs', 'longestTaskMs')})

out = {
    'status': 'VERIFIED_WITH_LIMITATIONS',
    'commit': 'b7e36f471ae90a238f90cfc2d9514b4a860e9d72',
    'environment': {'browser': 'chromium headless shell (Playwright build 1260), 1280x800', 'server': 'artisan serve, 4 workers, SQLite file, APP_DEBUG=false, QUEUE_CONNECTION=sync, Reverb on loopback', 'machine': 'macOS, shared and heavily loaded'},
    'errors_per_run': {e['run']: e['total'] for e in errors},
    'results': results,
    'load_older_curve': curve,
    'reproduce': ['evidence/H-setup.sh', 'evidence/H-seed.php', 'evidence/H-send.php', 'evidence/H-browser.mjs', 'evidence/H-report.py'],
    'raw': 'evidence/H-results.jsonl',
    'limitations': [
        'Shared machine under heavy load (load_average_1m per size); all times are noisy. A single checkpoint sample can invert between sizes within one run; judge time growth from load_older_curve (many steps per bin) and size growth from bytes, elements, listeners and heap.',
        'Headless shell without GPU, loopback network, no compression: transfer time of large responses on a real network is not included.',
        'artisan serve (PHP built-in server), not nginx/php-fpm; serverMs is time to first byte.',
        'Text messages only (every 10th a reply, 20 per day); no attachments, no reactions added, private chat, full page (widget not measured).',
        'Navigation is measured only for the initial window of 10: larger windows are reachable only by scrolling, so their render time is a full $refresh() round trip with morph.',
        'Load-older and incoming-message values at a checkpoint are one sample per run.',
        'vendor/ and node_modules/ were cloned from the working repository, which may be newer than the audited commit.',
        'Incoming message is sent from a CLI script that broadcasts MessageCreated and dispatches NotifyParticipants, as the chat component does.',
        'Requests, server time and bytes of an incoming message count only update requests finished within 1.5 s after it appeared; at 1000 messages a late third request can be missed (2 counted in most runs, 3 elsewhere).',
        'responseBytes is larger than in the server-side benchmarks (about 19.5 KB against 12.3 KB per loaded message): the difference is in the HTML itself (checked at 100 messages: body 1,998,863 bytes, effects.html 1,924,682, snapshot 2,699). The demo panel enables reactions, message actions and the emoji picker, which the benchmark panel (evidence/bench/BenchSupport.php) does not; the share of each feature was not isolated.',
        'scriptMs is not the whole morph or JavaScript cost (most main-thread time at 1000 messages is not attributed to script, style or layout), and load-older and incoming-message main-thread figures include the harness own per-frame DOM polling. full_rerender_refresh has no polling; use its longestTaskMs for browser cost.',
        'CDP Nodes and listeners include detached nodes and framework listeners; heap read after forced garbage collection.',
    ],
}
(audit / 'metrics' / 'browser.json').write_text(json.dumps(out, indent=2) + '\n')
for r in results:
    print(r['loaded_messages_target'], r['runs'], {k: (v or {}).get('median') for k, v in r['state'].items()})
    for key in ('navigation', 'full_rerender_refresh', 'scroll_load_older', 'new_incoming_message'):
        if r[key]:
            print('  ', key, {k: v['median'] for k, v in r[key].items() if v})
    print('   reach', r['sum_of_load_older_ms_to_get_here'], 'load', r['load_average_1m'])
for c in curve:
    print(c['loaded_before'], {k: (v['median'], v['min'], v['max'], v['n']) for k, v in c.items() if k != 'loaded_before' and v})
print('errors', out['errors_per_run'], 'requests per incoming', {r['loaded_messages_target']: r['new_incoming_message']['requests'] for r in results})
