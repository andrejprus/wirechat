# 43. Browser rendering performance

Baseline `b7e36f4`. Status: **VERIFIED_WITH_LIMITATIONS**. Raw summary: [metrics/browser.json](metrics/browser.json). Reproduce: `evidence/H-setup.sh`, `evidence/H-browser.mjs`, `evidence/H-report.py`.

Headless Chromium 1280x800, `artisan serve`, file SQLite, Reverb on loopback, sync queue; reactions, message actions and emoji picker enabled. 5 runs per size, 1-minute load average about 13-47: **times are noisy, bytes, elements, listeners and heap are stable.**

## Measured (medians; times in ms with min-max)

| Loaded messages | 10 | 100 | 250 | 1000 |
|---|---|---|---|---|
| DOM elements | 694 | 3,640 | 8,531 | 32,862 |
| Event listeners | 772 | 4,879 | 11,673 | 45,467 |
| JS heap | 6.6 MB | 20.6 MB | 35.0 MB | 145.9 MB |
| `$refresh` response | 0.25 MB | 2.0 MB | 5.0 MB | 19.6 MB |
| `$refresh` round trip | 80 (66-154) | 673 (369-1374) | 947 (775-4736) | 5,826 (3942-9676) |
| Longest main-thread task in `$refresh` | 0 | 153 (145-165) | 400 (382-433) | 2,448 (1817-2700) |
| Scroll to load 10 older | 183 (150-443) | 859 (704-1073) | 1,615 (1050-3320) | 10,403 (6455-14239) |
| Incoming message visible | 256 (148-437) | 988 (701-1322) | 2,044 (1032-3531) | 5,785 (4571-10756) |

- First open with 10 messages: first contentful paint 296 ms, chat visible 493 ms, layout shift 0.
- Scrolling from 10 to 1,000 messages by real scrolling: load-older calls total a median 418 s and about 992 MB uncompressed.
- One incoming message caused 3 Livewire update requests at 10-250 messages (consistent with WC-LW-013; the sending components were not identified).
- About 19.5 KB of response per loaded message here, against 12.3 KB in [29](29-performance-baseline.md), where reactions, actions and the picker are off.

## Meaning

No new finding. These are the browser costs of WC-LW-008 (unbounded window), WC-JS-003 (listeners per message) and WC-PERF-002 (markup per message).

## Limitations

Load-older and incoming times include the harness's per-frame DOM polling. `vendor/` and `node_modules/` came from the working repository. Desktop viewport and one browser engine only; no network throttling.
