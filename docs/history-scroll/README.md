# Chat history under long scrolling

The [combined virtualization study](study/README.md) measures the additional
cost of Livewire rendering and Chromium on 100,000 and 1,000,000 stored messages.
It compares whole responses, incremental Blade rows and several DOM budgets.
Its experimental controller is isolated from the package defaults described below.

On 26 December 2026, the oldest page of a 10,010-message conversation rendered
all 10,010 messages in the original implementation. The updated component rendered
the first 50 and could page forward. The median extra PHP heap for the last
request fell from 281.10 MiB to 1.79 MiB.

## One request at each depth

Values show **before → after**, with the median of three observations per cell.
The first row measures opening the chat. Each later row measures just the
last `loadOlder()` request at that depth. The totals exclude preceding pages.

| Older pages | Rendered rows | Extra peak PHP heap (MiB) | Blade render (ms) | Server request (ms) | Response (MiB) |
|---:|---:|---:|---:|---:|---:|
| 0 | 10 → 10 | 0.83 → 0.84 | 33.3 → 50.0 | 67.0 → 110.6 | 0.17 → 0.16 |
| 5 | 60 → 50 | 2.19 → 1.84 | 125.4 → 200.7 | 180.5 → 253.4 | 0.71 → 0.60 |
| 10 | 110 → 50 | 3.46 → 1.79 | 343.0 → 294.1 | 476.1 → 323.9 | 1.27 → 0.60 |
| 50 | 510 → 50 | 14.70 → 1.79 | 1370.4 → 186.7 | 2043.9 → 237.1 | 5.77 → 0.60 |
| 100 | 1010 → 50 | 28.52 → 1.79 | 2057.9 → 201.6 | 3768.1 → 237.1 | 11.39 → 0.60 |
| 500 | 5010 → 50 | 140.82 → 1.79 | 13301.8 → 260.1 | 21304.1 → 308.7 | 56.34 → 0.60 |
| 1000 | 10010 → 50 | 281.10 → 1.79 | 30297.2 → 161.0 | 67071.2 → 200.7 | 112.52 → 0.60 |

Raw observations are in [before.ndjson](before.ndjson) and [after.ndjson](after.ndjson).
Each block of seven lines is one run. The shared machine had variable load and
other work on the views continued during testing. The initial and five-page
medians were slower after the change. At 1,000 pages the measured render times
ranged from 21.59 to 44.89 seconds before and 111 to 788 ms after. The row
counts and response sizes are more stable indicators than timing ratios.

## How the window moves

The old query limited each fetch but the merged collection kept growing.
Livewire sent keys back to the server, which restored the models and rendered
the rows again. Reconnecting could also request the entire collection plus
one page. This is repeat work on a growing window. The measurements do not
establish a leak across PHP requests.

The default window now holds five 10-message pages. This leaves four pages
of overlap during normal paging. The limit is `max(50, 2 * chunk + 1)` so
a host with larger pages can still jump to a message with both neighboring
pages. The window drops rows at the opposite edge and rebuilds day groups
and cursors from the retained rows. Reconnect can fetch one page beyond
the limit to advance through missed deliveries. Restoring an oversized ID
list trims the keys before the scoped message query. The database retains
the full history. A larger host page size or a more expensive message
template can increase the per-request cost.

## Measurement method

- Shared main checkout based on `73e2e30` with local work. PHP 8.6.0 with a
  1 GiB limit for the benchmark, Laravel 13.49.0, Livewire 4.4.13 and Testbench
  11.5.1. In-memory SQLite, array cache, faked queue, warmed Blade views.
- A generated group contains 10,010 short text messages from one peer on
  one day with timestamp ties. Page size is 10 on every measured request.
  The probe checks the ordered model IDs and the number of HTML message rows.
- Before the change the setup used `loadLatestWindow()` with the preceding
  row count during warm-up, then restored `chunk` to 10 before dehydration.
  This placed the cursor at the same depth without rendering thousands of
  intermediate responses. The bounded run walked all preceding `loadOlder()`
  calls directly on the component, checking IDs after each step. Only the
  last step went through a timed Livewire update in both runs.
- The Livewire root render hook brackets Blade rendering, including nested
  views. Request time starts at the Testbench call and ends at Laravel's
  `RequestHandled` event before client decoding. The peak is
  `memory_get_peak_usage() - memory_get_usage_at_request_start` after
  garbage collection and a peak reset. It measures incremental PHP heap.
  The response is uncompressed HTML at mount and JSON on update.
- Network transfer, browser memory, painting, attachments, reactions and
  production database latency are outside this timing. A separate Chromium
  check covers scrolling in the full page and narrow widget, with native
  scroll anchoring disabled and a two-pixel tolerance for the first visible row.

## Reproduce the current behavior

From the repository root with the development dependencies installed, write
metrics to a new file. The full probe is opt-in. Without the output variable
it checks only opening and five older pages.

```sh
out=$(mktemp)
for run in 1 2 3; do
    WIRECHAT_SCROLL_OUT="$out" php -d memory_limit=1024M vendor/bin/pest tests/Performance/HistoryScrollTest.php || exit 1
done
cat "$out"
php vendor/bin/pest tests/Feature/Chat/BoundedHistoryTest.php
node scripts/verify-history-scroll.mjs
```

The browser check uses local Playwright Chromium and the isolated loopback
fixture in `scripts/rendering/fixture.mjs`.
