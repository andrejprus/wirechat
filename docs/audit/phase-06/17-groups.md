# 17 · Groups, join reviews and bulk selection

| Workload | Before SQL / models | After SQL / models |
| --- | --- | --- |
| approval banner · 1 | 12 / 6 | 11 / 5 |
| approval banner · 10 | 12 / 6 | 11 / 5 |
| approval banner · 100 | 12 / 6 | 11 / 5 |
| group info with requests · 1 | 9 / 5 | 8 / 5 |
| group info with requests · 10 | 9 / 5 | 8 / 5 |
| group info with requests · 100 | 9 / 5 | 8 / 5 |
| join requests · 1 | 13 / 7 | 10 / 6 |
| join requests · 10 | 12 / 19 | 10 / 14 |
| join requests · 100 | 12 / 19 | 10 / 14 |
| join requests next · 1 | 12 / 8 | 11 / 7 |
| join requests next · 10 | 12 / 35 | 11 / 25 |
| join requests next · 100 | 12 / 35 | 11 / 25 |
| submit new · 1 | 18 / 7 | 18 / 6 |
| submit new · 5 | 70 / 27 | 62 / 22 |
| submit new · 10 | 135 / 52 | 117 / 42 |
| submit add · 1 | 27 / 13 | 27 / 12 |
| submit add · 5 | 87 / 33 | 75 / 28 |
| submit add · 10 | 162 / 58 | 135 / 48 |

Group information avoids a duplicate count at mount. The banner and approval screens share `pendingJoinRequestSummary`. A single count plus maximum numeric key supplies the summary. Custom or incompatible key paths retain the original behavior. The list only requests additional IDs when needed. A sentinel replaces a total where only page availability matters, and built-in ID discovery avoids hydrating discarded join requests. Reauthorization and review locks remain in place.

Creation and AddMembers batch the preflight privacy and contact reads in groups of up to 250. AddMembers also gathers historical membership by morph pair in the selected conversation for the built-in path. It clears the temporary selection state even after exceptions. Final membership, capacity and role checks remain under the existing write transaction. Inserts, restoration, model hooks, invite accounting, after-commit notifications and filesystem handling retain their boundaries.

The ten-member submit workload still has many separate writes and checks. No upsert or blind bulk insert was introduced. A multi-row write would need to preserve the same history, uniqueness, lock order and extension events. The five-selected refresh benchmark is a different operation and stays at 11 statements and 10 models.

[Phase 06 contents](README.md)
