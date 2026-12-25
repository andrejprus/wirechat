# Modernization progress

Commits from `git log e51abd5..`, preceded by the Livewire 4 commit `9fcf1f0`.
This file was written before the commit that adds it.

| Commit | Change |
|---|---|
| `9fcf1f0` | refactor: move Livewire components to Livewire 4 idioms |
| `d914691` | fix(security): enforce chat rules on the server |
| `5906d21` | refactor!: move the demo application from workbench/ to the repository root |
| `a2c8c21` | fix(security): ask the group policy for invites and join requests; gate group deletion |
| `1c96793` | test(perf): add a repeatable request measurement script and its baseline |
| `dd13ab8` | perf: stop queries and model loads from growing with loaded days and members |
| `f8bb48a` | perf: add an additive migration with indexes the queries use |
| `6612284` | docs: add the performance report |
| `379c38b` | fix(security): ask the group policy before offering the invite link to new members |
| `7d8025a` | docs: correct the index and authorization notes |
| `076312d` | fix(ui): repair sliders, listeners, keyboard send and message grouping |
| `6865fd5` | fix(a11y): make the chat operable by keyboard and name its controls |
| `78ef3eb` | fix(i18n): translate the strings that were written into views and components |
| `f4b9054` | fix: resolve @wirechatAssets and @wirechatStyles when the page is rendered |
| `ce5025c` | refactor(views): prepare the variables of the partials in view composers |
| `101c2ef` | refactor(views): pass view data from render() instead of @php blocks |
| `1243ceb` | refactor(views): remove the last @php blocks from the components |
| `c8b5776` | refactor(views): extract the repeated markup into components |
| `022ceff` | fix(css): replace declarations built on variables that do not exist |
| `0031913` | fix(ui): close modals and chat-list drawers from their buttons again |

## State of this pass (from `f4b9054`)

- [x] Directives resolved per request
- [x] No `@php` in `resources/views`
- [x] Repeated markup extracted
- [x] Dead CSS variables removed
- [x] Documentation and re-measurement
- [x] Browser check; it found the dead close buttons fixed in the last commit
- [ ] Islands: not adopted, see the plan
