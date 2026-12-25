# Front-end modernization: audit and decisions (2026-12-25)

Wirechat is a package, not an application. Its views, component names, events, mount
arguments, panel methods and publishable view names and variables are used by host
applications, so every change here had to keep them.

## Audited

| Area | Finding | Result |
|---|---|---|
| `@wirechatAssets`, `@wirechatStyles` | Output was built while the view was compiled: user, locale, panel and colours were frozen into the cached view and shared between users. The `panel:` argument was never evaluated. | Fixed: both compile to a call that runs per request. |
| `@php` in `resources/views` | 42 blocks. | Removed. A test keeps them out. |
| Repeated markup | Switches, search fields, member chips, selection marks, upload-remove buttons, two kinds of dialog header. | Eight components. |
| `resources/css/app.scss` | `--spacing-*`, `--font-size-base`, `--line-height-base`, `--shadow-none` do not exist in Tailwind 4. | Declarations rewritten or removed; computed styles unchanged. |
| Close and back buttons | Eight buttons used Alpine `$dispatch()`, which `Livewire.on()` ignores. | Fixed, with a test. Found in the browser; the HTML tests had passed. |
| Server cost | Queries and models were already bounded in the earlier pass. | Unchanged, see `PERFORMANCE_REPORT.md`. |

## Decisions

**Package, not application.** No application layer (`App\Actions`, `App\View\Components`)
was introduced into `src/`. The demo in the repository root is not part of the package.

**`wirechat::` components, not `x-ui.`.** The package already registers its components
under `wirechat::`. A second namespace would collide with components of host applications
and would not be published with `wirechat-views`.

**View composers for partials and for component views.** A composer is bound to
the view name, so it also serves a partial that an application has published, whatever
parent includes it. Variable names are the same as before. `$hidesAttachments` is
computed by the composer of the message list; it is not a property the browser can set.
Rows of a loop are prepared in PHP and destructured in `@foreach`, so no value carries
over from one row to the next. A composer replaces a value passed to `@include` under
the same name (breaking for customised published partials, see `CHANGELOG.md`).

Component views first took their new variables from `render()`, which broke subclasses
with their own `render()`. `ComponentViewData` now adds them from a protected
`wirechatViewData()` method; what `render()` passes wins, except `$group` of the group info
view, which the composer always sets (it is also a public property and may be stale).

**Anonymous components stay anonymous.** Their former `@php` blocks became `@class`,
`match` and `Support\MediaFrame`. Class strings stay in Blade, because Tailwind does not
scan `src/View` or `src/Support`.

**SCSS kept.** Moving to SCSS was an explicit earlier requirement. The package file stays
valid plain CSS so that applications can import it from `app.css`.

**Arbitrary values not turned into tokens.** The most repeated ones are
`*-[var(--wc-light-*)]` and `*-[var(--wc-dark-*)]`, the runtime theming variables. New
utility names would change the generated CSS and would require host builds of published
views to know the new theme keys, with no visible gain.

**Islands not adopted.** The message list is the largest payload (about 13 KB per
message). An `@island` there would change how a publishable view is updated and interacts
with `wire:ignore`, Echo listeners and scroll handling. The gain was not measured, so it
is not claimed. It remains a candidate for a separate change with browser tests.

**Not extracted.** The selectable person rows (add members, new group, send invite) differ
in states and classes; merging them would need more switches than it saves. The new-chat
search field has a different shape and stays inline.

## Seen, not changed

- `views/livewire/chat/group/info.blade.php` and `members/list.blade.php` use
  `--wirechat-primary-color`, which nothing defines.
- The components `tabs.*`, `tooltip` and several icons are not used by the package.
  They are publishable and may be used by host applications.
