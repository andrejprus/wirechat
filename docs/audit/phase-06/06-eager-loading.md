# 06 · Explicit loading and framework experiments

The selected graph is decided at the operation boundary. Direct dialogs need participants with actions. Groups need a cover and the latest sender. History needs one parent level, attachments and accounts. Only reaction-enabled panels add reaction authors. A custom relation graph delegates to Laravel. A renderless download can omit the display graph. There is no global eager loading switch.

### Fifty participants in a separate experiment

| Strategy | Types or path | SQL | Models | Peak KiB | Snapshot B |
| --- | --- | --- | --- | --- | --- |
| morph lazy | 1 | 51 | 100 | 313 | — |
| morph lazy | 2 | 51 | 100 | 314 | — |
| morph explicit | 1 | 2 | 100 | 318 | — |
| morph explicit | 2 | 3 | 100 | 324 | — |
| morph automatic | 1 | 2 | 100 | 355 | — |
| morph automatic | 2 | 3 | 100 | 360 | — |

| Strategy | Types or path | SQL | Models | Peak KiB | Snapshot B |
| --- | --- | --- | --- | --- | --- |
| Livewire lazy open | 2 | 52 | 101 | 510 | 742 |
| Livewire explicit open | 2 | 4 | 101 | 467 | 746 |
| Livewire automatic open | 2 | 4 | 101 | 506 | 747 |
| Livewire lazy refresh | 2 | 51 | 100 | 495 | 742 |
| Livewire explicit refresh | 2 | 3 | 100 | 456 | 746 |
| Livewire automatic refresh | 2 | 3 | 100 | 495 | 747 |

Using `withRelationshipAutoloading()` on the collection matched the explicit query counts in this experiment. It did not improve the query budget. [Laravel describes automatic eager loading as beta](https://laravel.com/docs/13.x/eloquent-relationships#automatic-eager-loading). Explicit paths preserve feature checks, mixed morph handling and predictable behavior after Livewire restores models. No service provider changes.

### Parent hydration

| Strategy | Types or path | SQL | Models | Peak KiB | Snapshot B |
| --- | --- | --- | --- | --- | --- |
| inverse | lazy | 51 | 100 | 329 | — |
| inverse | explicit | 2 | 51 | 242 | — |
| inverse | chaperone | 1 | 50 | 213 | — |

An inverse access loop benefits from `chaperone()` when the complete parent is already loaded. No equivalent per-child parent loop was needed on the measured UI paths. Enabling it in every relation would attach a parent to each child, including cases with limited projections or a different visibility contract. The invitation lobby explicitly associates its complete matching inverse. Message and participant matching is limited to complete, scoped rows in the current request.

See [scaling.json](scaling.json) for model counts, time, peak memory and experimental component sizes. Strict-mode tests cover single models, real collections, missing attributes and refreshed components, including custom messages. These tests restore all three Eloquent flags in a finally block.

[Phase 06 contents](README.md)
