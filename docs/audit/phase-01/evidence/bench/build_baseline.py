"""Builds metrics/baseline.json from evidence/bench/results. Unmeasured values are null.
Run from anywhere: python3 docs/audit/phase-01/evidence/bench/build_baseline.py"""
import json
import math
from pathlib import Path

here = Path(__file__).resolve().parent
results = here / 'results'


def lines(name):
    return [json.loads(line) for line in (results / name).read_text().splitlines() if line]


sweep = {row.pop('cell'): row for row in lines('sweep.jsonl')}
older = [{k: v for k, v in row.items() if k != 'cell'} for row in lines('loadolder.jsonl')]
profiles = {}
for row in lines('profiles.jsonl'):
    if row['cell'].startswith('profile-WIDE'):
        continue  # WIDE is covered by the controlled list_query measurement
    if row['cell'].endswith('-dataset'):
        profiles[row['profile']] = {'status': 'MEASURED', 'dataset': {k: v for k, v in row.items() if k not in ('cell', 'profile')}, 'operations': {}}
    elif 'op' in row:
        profiles[row['profile']]['operations'].setdefault(row['variant'], {})[row['op']] = {k: v for k, v in row.items() if k not in ('cell', 'profile', 'variant', 'op')}
profiles['XL'] = {'status': 'NOT_TESTED', 'dataset': {'conversations': 100000, 'messages': 10000000}, 'operations': None}

slopes = {}
for component in ('chat', 'chats'):
    low, high = sweep[component + '-100']['refresh'], sweep[component + '-1000']['refresh']
    slopes[component] = {key: round(math.log(high[key] / low[key]) / math.log(10), 2) for key in (
        'queries', 'models', 'snapshot_bytes', 'request_bytes', 'response_bytes', 'response_gzip_bytes', 'server_html_elements', 'peak_memory_bytes')}

baseline = {
    'commit': 'b7e36f471ae90a238f90cfc2d9514b4a860e9d72',
    'status': 'VERIFIED_WITH_LIMITATIONS',
    'environment': {'php': '8.6.0', 'laravel': '13.49.0', 'livewire': '4.4.13', 'sqlite': '3.45.2', 'cpu': 'Apple M5', 'logical_cpus': 10,
                    'memory_bytes': 17179869184, 'load_average_1m_range': [35, 135], 'app_debug': True},
    'window_sweep': sweep,
    'loglog_slope_100_to_1000_refresh': slopes,
    'load_older': older,
    'profiles': profiles,
    'chat_list_id_query': [{k: v for k, v in row.items() if k != 'cell'} for row in lines('listquery.jsonl')],
    'html_per_message': lines('html.jsonl')[0]['bytes_per_message'],
    'not_measured': {key: None for key in (
        'browser_render_ms', 'browser_dom_elements', 'browser_heap_bytes', 'network_latency_ms', 'http_server_response_ms', 'php_process_rss_bytes',
        'concurrent_requests_per_second', 'concurrent_writer_throughput', 'mysql', 'postgresql', 'reverb_throughput', 'queue_worker_throughput')},
}
target = here.parent.parent / 'metrics' / 'baseline.json'
target.write_text(json.dumps(baseline, indent=1) + '\n')
print(target.name, target.stat().st_size, 'bytes')
