# 29 · Performance comparison for all 44 operations

The left and right numbers are the comparable before and after runs. Each uses the median of five iterations following warm-up and a separate diagnostic pass. Rows are counted only in that diagnostic pass. All counts matched the measured passes. [comparison.json](comparison.json) includes absolute and relative changes, functional checks and notes for every metric. Percentages are null for zero or absent denominators.

A [later integration run](integrated-checkout.json) across the same workflows recorded 414 statements, 1,190 models and 1,341 returned rows. The difference of 38 statements comes from 19 fewer in each dataset. Five chat operations saved two each and the 40-message refresh saved nine. Member opening and search moved in opposite directions and offset each other. These figures include other work on the same checkout as explained in [Livewire restoration](23-livewire-database-access.md). File hashes identify the working versions at the start of the run. The shared checkout was mutable and the timing series should be interpreted separately.

Two subsequent passes on the combined checkout agreed on **410 statements, 1,190 models and 1,337 rows**. Opening a group and loading an older page each used 13 statements at this stage, down by one per fixture since the 414-statement run. The first pass overlapped another edit to Chat.php. The repeat recorded the same hashes for nine relevant files at start and end. See `follow_up` in [integrated-checkout.json](integrated-checkout.json) for both sets of iterations. The comparison tables below keep the original pair on the matching schema.

## Queries, hydration and returned rows

| Dataset | Scenario | SQL | Models | SELECT rows |
| --- | --- | --- | --- | --- |
| small | chat list: open | 11 → 10 | 36 → 24 | 37 → 30 |
| small | chat list: refresh | 10 → 9 | 31 → 24 | 32 → 25 |
| small | chat list: search | 15 → 13 | 21 → 15 | 34 → 30 |
| small | chat list: load more | 10 → 9 | 31 → 24 | 32 → 25 |
| small | private chat: open | 15 → 9 | 20 → 16 | 25 → 19 |
| small | private chat: refresh | 14 → 12 | 18 → 17 | 20 → 20 |
| small | group chat: open | 19 → 14 | 37 → 33 | 42 → 36 |
| small | group chat: refresh | 17 → 13 | 37 → 31 | 38 → 32 |
| small | group chat: send message | 23 → 17 | 39 → 32 | 42 → 35 |
| small | group chat: load older | 28 → 16 | 69 → 45 | 73 → 48 |
| small | group chat, 40 messages: refresh | 24 → 20 | 87 → 70 | 88 → 71 |
| small | group chat: download attachment | 16 → 9 | 36 → 14 | 38 → 16 |
| small | group info: open | 6 → 6 | 4 → 4 | 5 → 5 |
| small | members: open | 6 → 6 | 23 → 23 | 24 → 24 |
| small | members: refresh | 5 → 5 | 22 → 22 | 23 → 23 |
| small | members: search | 8 → 8 | 4 → 4 | 16 → 16 |
| small | members: load more | 5 → 5 | 22 → 22 | 23 → 23 |
| small | past members: open | 10 → 9 | 14 → 14 | 16 → 15 |
| small | past members: refresh | 10 → 10 | 15 → 15 | 16 → 16 |
| small | add members, 5 selected: refresh | 11 → 11 | 10 → 10 | 11 → 11 |
| small | invite dialog (lobby): open | 12 → 8 | 18 → 15 | 19 → 16 |
| small | invite page: GET | 9 → 9 | 14 → 14 | 15 → 15 |
| large | chat list: open | 8 → 8 | 53 → 42 | 54 → 54 |
| large | chat list: refresh | 7 → 7 | 42 → 42 | 43 → 43 |
| large | chat list: search | 12 → 11 | 53 → 42 | 66 → 65 |
| large | chat list: load more | 11 → 10 | 121 → 91 | 122 → 103 |
| large | private chat: open | 15 → 9 | 20 → 16 | 25 → 19 |
| large | private chat: refresh | 14 → 12 | 18 → 17 | 20 → 20 |
| large | group chat: open | 19 → 14 | 37 → 33 | 42 → 36 |
| large | group chat: refresh | 17 → 13 | 37 → 31 | 38 → 32 |
| large | group chat: send message | 23 → 17 | 39 → 32 | 42 → 35 |
| large | group chat: load older | 28 → 16 | 69 → 45 | 73 → 48 |
| large | group chat, 40 messages: refresh | 24 → 20 | 87 → 70 | 88 → 71 |
| large | group chat: download attachment | 16 → 9 | 36 → 14 | 38 → 16 |
| large | group info: open | 6 → 6 | 4 → 4 | 5 → 5 |
| large | members: open | 6 → 6 | 25 → 24 | 26 → 25 |
| large | members: refresh | 5 → 5 | 22 → 22 | 23 → 23 |
| large | members: search | 8 → 8 | 24 → 23 | 36 → 35 |
| large | members: load more | 7 → 6 | 44 → 43 | 45 → 44 |
| large | past members: open | 10 → 9 | 35 → 36 | 37 → 37 |
| large | past members: refresh | 10 → 10 | 36 → 36 | 37 → 37 |
| large | add members, 5 selected: refresh | 11 → 11 | 10 → 10 | 11 → 11 |
| large | invite dialog (lobby): open | 12 → 8 | 18 → 15 | 19 → 16 |
| large | invite page: GET | 9 → 9 | 14 → 14 | 15 → 15 |

## Time and incremental PHP peak

| Dataset | Scenario | SQL ms | Request ms | Peak KiB |
| --- | --- | --- | --- | --- |
| small | chat list: open | 2.32 → 1 | 47.126 → 18.591 | 875 → 857 |
| small | chat list: refresh | 1.88 → 1.02 | 48.679 → 21.789 | 871 → 853 |
| small | chat list: search | 2.47 → 1.46 | 27.339 → 19.341 | 836 → 828 |
| small | chat list: load more | 1.55 → 0.72 | 34.399 → 14.602 | 875 → 858 |
| small | private chat: open | 1.79 → 0.51 | 44.989 → 20.336 | 966 → 870 |
| small | private chat: refresh | 0.58 → 0.3 | 26.315 → 15.675 | 810 → 808 |
| small | group chat: open | 1.52 → 0.7 | 37.776 → 23.643 | 1038 → 942 |
| small | group chat: refresh | 0.52 → 0.37 | 22.834 → 18.846 | 889 → 869 |
| small | group chat: send message | 1.43 → 1.02 | 54.089 → 37.357 | 1008 → 977 |
| small | group chat: load older | 1.22 → 1.1 | 40.283 → 40.94 | 1314 → 1183 |
| small | group chat, 40 messages: refresh | 0.99 → 0.67 | 68.822 → 52.564 | 1983 → 1924 |
| small | group chat: download attachment | 0.82 → 0.46 | 9.822 → 6.03 | 7518 → 7446 |
| small | group info: open | 0.18 → 0.14 | 6.058 → 4.68 | 543 → 543 |
| small | members: open | 0.31 → 0.22 | 12.143 → 9.381 | 599 → 599 |
| small | members: refresh | 0.32 → 0.17 | 16.017 → 9.593 | 597 → 597 |
| small | members: search | 0.59 → 0.32 | 9.058 → 4.711 | 539 → 539 |
| small | members: load more | 0.27 → 0.16 | 13.377 → 8.97 | 602 → 602 |
| small | past members: open | 0.47 → 0.32 | 9.514 → 6.847 | 325 → 325 |
| small | past members: refresh | 0.45 → 0.26 | 9.612 → 5.818 | 324 → 324 |
| small | add members, 5 selected: refresh | 0.27 → 0.26 | 6.509 → 6.156 | 493 → 493 |
| small | invite dialog (lobby): open | 0.57 → 0.22 | 10.954 → 4.489 | 359 → 349 |
| small | invite page: GET | 0.5 → 0.2 | 8.492 → 3.496 | 319 → 320 |
| large | chat list: open | 1.96 → 1.96 | 40.218 → 37.853 | 915 → 915 |
| large | chat list: refresh | 2.12 → 0.92 | 49.217 → 21.917 | 911 → 911 |
| large | chat list: search | 3.08 → 3.71 | 41.582 → 50.459 | 917 → 916 |
| large | chat list: load more | 2.17 → 3.05 | 47.812 → 74.496 | 1125 → 1077 |
| large | private chat: open | 0.97 → 1.34 | 23.966 → 63.386 | 966 → 870 |
| large | private chat: refresh | 0.59 → 0.75 | 23.205 → 29.659 | 810 → 808 |
| large | group chat: open | 1.65 → 1.93 | 40.729 → 46.46 | 1038 → 942 |
| large | group chat: refresh | 0.66 → 0.53 | 24.83 → 29.095 | 889 → 869 |
| large | group chat: send message | 1.59 → 0.78 | 51.156 → 24.814 | 1008 → 977 |
| large | group chat: load older | 1.25 → 0.77 | 42.184 → 36.876 | 1314 → 1183 |
| large | group chat, 40 messages: refresh | 0.98 → 0.64 | 84.757 → 54.759 | 1990 → 1931 |
| large | group chat: download attachment | 1.16 → 0.33 | 13.214 → 4.576 | 7518 → 7446 |
| large | group info: open | 0.37 → 0.21 | 9.011 → 5.342 | 543 → 543 |
| large | members: open | 0.42 → 0.32 | 12.685 → 10.133 | 599 → 599 |
| large | members: refresh | 0.21 → 0.15 | 12.273 → 8.257 | 597 → 597 |
| large | members: search | 0.55 → 0.48 | 10.29 → 9.115 | 603 → 603 |
| large | members: load more | 0.52 → 0.35 | 19.88 → 14.967 | 674 → 674 |
| large | past members: open | 0.7 → 0.37 | 15.068 → 9.297 | 408 → 408 |
| large | past members: refresh | 0.54 → 0.25 | 16.631 → 7.999 | 408 → 408 |
| large | add members, 5 selected: refresh | 0.32 → 0.37 | 7.406 → 9.223 | 493 → 493 |
| large | invite dialog (lobby): open | 0.34 → 0.3 | 5.149 → 4.673 | 359 → 349 |
| large | invite page: GET | 0.31 → 0.3 | 3.938 → 4.074 | 319 → 320 |

## Response and Livewire state

| Dataset | Scenario | Response bytes | Snapshot bytes |
| --- | --- | --- | --- |
| small | chat list: open | 56345 → 59852 | 950 → 950 |
| small | chat list: refresh | 42427 → 42443 | 950 → 950 |
| small | chat list: search | 32395 → 32411 | 952 → 952 |
| small | chat list: load more | 42431 → 42447 | 950 → 950 |
| small | private chat: open | 176396 → 176396 | 1985 → 1985 |
| small | private chat: refresh | 155354 → 155354 | 1985 → 1985 |
| small | group chat: open | 198969 → 198969 | 1900 → 1900 |
| small | group chat: refresh | 179003 → 179003 | 1900 → 1900 |
| small | group chat: send message | 189730 → 189730 | 2081 → 2081 |
| small | group chat: load older | 301600 → 301600 | 2221 → 2221 |
| small | group chat, 40 messages: refresh | 548682 → 548682 | 3026 → 3026 |
| small | group chat: download attachment | 3708 → 3708 | 1900 → 1900 |
| small | group info: open | 21625 → 21625 | 911 → 911 |
| small | members: open | 78842 → 78842 | 996 → 996 |
| small | members: refresh | 80600 → 80600 | 996 → 996 |
| small | members: search | 15158 → 15158 | 975 → 975 |
| small | members: load more | 80604 → 80604 | 996 → 996 |
| small | past members: open | 12062 → 12062 | 924 → 924 |
| small | past members: refresh | 12129 → 12129 | 924 → 924 |
| small | add members, 5 selected: refresh | 31317 → 31317 | 2281 → 2281 |
| small | invite dialog (lobby): open | 16925 → 16925 | 926 → 926 |
| small | invite page: GET | 28251 → 28511 | — → — |
| large | chat list: open | 80355 → 83862 | 970 → 970 |
| large | chat list: refresh | 67454 → 67470 | 970 → 970 |
| large | chat list: search | 67462 → 67478 | 976 → 976 |
| large | chat list: load more | 117485 → 117501 | 1000 → 1000 |
| large | private chat: open | 176396 → 176396 | 1985 → 1985 |
| large | private chat: refresh | 155354 → 155354 | 1985 → 1985 |
| large | group chat: open | 199033 → 199033 | 1916 → 1916 |
| large | group chat: refresh | 179065 → 179065 | 1916 → 1916 |
| large | group chat: send message | 189791 → 189791 | 2096 → 2096 |
| large | group chat: load older | 301716 → 301716 | 2247 → 2247 |
| large | group chat, 40 messages: refresh | 550467 → 550467 | 3072 → 3072 |
| large | group chat: download attachment | 3725 → 3725 | 1916 → 1916 |
| large | group info: open | 21637 → 21637 | 914 → 914 |
| large | members: open | 79357 → 79357 | 1007 → 1007 |
| large | members: refresh | 81137 → 81137 | 1007 → 1007 |
| large | members: search | 82991 → 82991 | 1013 → 1013 |
| large | members: load more | 155981 → 155981 | 1047 → 1047 |
| large | past members: open | 27297 → 27297 | 956 → 956 |
| large | past members: refresh | 27993 → 27993 | 956 → 956 |
| large | add members, 5 selected: refresh | 31352 → 31352 | 2295 → 2295 |
| large | invite dialog (lobby): open | 16941 → 16941 | 928 → 928 |
| large | invite page: GET | 28253 → 28513 | — → — |

Opening measurements count rendered HTML. Updates count the JSON response body. The invite page is a whole HTTP response and has no separate component snapshot here. In each fixture the chat-list opening grew by 3,507 bytes, the three list updates by 16 bytes each, and the invite landing page by 260 bytes. The local settings and account layout changed concurrently. A separate intermediate render at the same SQL and model counts produced the earlier sizes. No reduction in transfer size is claimed. The small list's load-more action has no second page. The large fixture exercises real continuation.

## Timing variability

| Dataset | Scenario with higher median | Before ms | After ms | Repeat A ms | Repeat B ms |
| --- | --- | --- | --- | --- | --- |
| small | group chat: load older | 40.283 | 40.94 | 30.071 | 36.942 |
| large | chat list: search | 41.582 | 50.459 | 19.688 | 19.88 |
| large | chat list: load more | 47.812 | 74.496 | 29.455 | 29.58 |
| large | private chat: open | 23.966 | 63.386 | 20.744 | 20.077 |
| large | private chat: refresh | 23.205 | 29.659 | 15.747 | 15.845 |
| large | group chat: open | 40.729 | 46.46 | 22.95 | 23.867 |
| large | group chat: refresh | 24.83 | 29.095 | 18.445 | 18.535 |
| large | add members, 5 selected: refresh | 7.406 | 9.223 | 5.087 | 5.088 |
| large | invite page: GET | 3.938 | 4.074 | 4.092 | 3.548 |

All nine slower main medians are shown. Six of 44 operations also had higher SQL time. [Repeated observations](repeat-measurements.json) retain a baseline replication, two after replications and a final check after the boolean read change. All repeats agree on SQL, model and SELECT row counts for their respective code versions. Host load varied substantially, including during unrelated test runs. The late verification is retained as a workload check, outside the two main columns. The primary evidence is amount of work and observed query plans. These timings do not establish an end-to-end speedup under production traffic. Per-iteration medians, minima and maxima are in [before](benchmarks-before.json) and [after](benchmarks-after.json).

[Phase 06 contents](README.md)
