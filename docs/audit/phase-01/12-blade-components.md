# 12. Blade components and views

Commit `b7e36f4`. Inventory: `evidence/F-blade-inventory.py`.

## Facts

- 57 anonymous components under `resources/views/components`; no class components. Registered twice: `Blade::anonymousComponentPath` and a `Blade::component` alias per file (`src/WirechatServiceProvider.php:347-362`). VERIFIED
- AGENTS.md view rules, checked mechanically over `resources/views`: no `@php`, no `{!! !!}`, no CDN URL. VERIFIED
- `request()->conversation` is read inside a view (`resources/views/livewire/chats/chats.blade.php:4`), against "prepare data in `render()`". It is evaluated at render time, not at compile time. STATIC_ANALYSIS_ONLY
- View data comes from 9 partial composers plus `ComponentViewData` on 8 views (`src/WirechatServiceProvider.php:315-342`). VERIFIED
- Largest views: `chat/partials/footer.blade.php` (702 lines), `chat/partials/body.blade.php` (681), `chat/group/info.blade.php` (316), `chat/drawer.blade.php` (308). Footer and body mix markup with long inline Alpine objects. MEASURED
- The package layout always loads `resources/js/app.js` from the host next to the configurable stylesheet (`resources/views/layouts/app.blade.php:48`). Only the stylesheet path is configurable. STATIC_ANALYSIS_ONLY (WC-BLADE-001)
- No tag or string reference in `resources/views` or `src`: `icons.bell`, `icons.user-group`, `tooltip`, `tabs.tabs`, `tabs.tab`, `tabs.content` (tabs are used by tests). Anonymous components are usable by host applications, so "unused" means unused by the package only (WC-BLADE-002).

## Inventory

"Other references" counts `wirechat::name` strings outside `<x-...>` opening tags (view names, `component`/`icon` values); closing tags are excluded.

| Component | Lines | Props | Tag uses in package (views+src) | Other references | Tests/demo |
|---|---|---|---|---|---|
| `actions.close-modal` | 5 | - | 6 | 0 | 4 |
| `actions.copy` | 86 | value, successMessage, promptMessage | 4 | 0 | 0 |
| `actions.new-chat` | 14 | widget, panel | 1 | 0 | 0 |
| `actions.new-group` | 16 | widget, panel | 2 | 0 | 0 |
| `actions.open-chat-drawer` | 19 | component, conversation, widget, panel | 8 | 0 | 0 |
| `actions.open-chats-drawer` | 16 | component, widget, panel | 4 | 0 | 0 |
| `actions.open-modal` | 20 | component, conversation, widget, panel, arguments | 11 | 0 | 1 |
| `actions.show-chat-info` | 17 | conversation, widget, panel | 2 | 0 | 0 |
| `actions.show-group-info` | 17 | conversation, widget, panel | 2 | 0 | 0 |
| `attachment-bubble` | 37 | previousMessage, message, nextMessage, belongsToAuth, hasSolidColorTone | 1 | 0 | 0 |
| `avatar` | 76 | src, story, group, disappearing | 25 | 0 | 1 |
| `button` | 33 | type, variant, size, outline, fullWidth | 14 | 0 | 0 |
| `checkbox-switch` | 17 | - | 5 | 0 | 0 |
| `divider` | 4 | - | 3 | 0 | 0 |
| `dropdown-button` | 2 | - | 5 | 0 | 0 |
| `dropdown-item` | 8 | icon | 15 | 0 | 0 |
| `dropdown-link` | 2 | - | 1 | 0 | 1 |
| `dropdown` | 28 | align, width, contentClasses | 3 | 0 | 1 |
| `icon` | 18 | icon, default, class, iconAttributes | 5 | 0 | 1 |
| `icons.bell` | 4 | - | 0 | 0 | 0 |
| `icons.check` | 6 | - | 1 | 0 | 0 |
| `icons.chevron-left` | 5 | - | 3 | 0 | 0 |
| `icons.chevron-right` | 4 | - | 2 | 0 | 0 |
| `icons.clipboard-document` | 5 | - | 1 | 0 | 0 |
| `icons.cog-6-tooth` | 7 | - | 0 | 1 | 0 |
| `icons.ellipsis-vertical` | 6 | - | 0 | 1 | 0 |
| `icons.home-01` | 5 | - | 0 | 2 | 0 |
| `icons.infinite` | 5 | - | 2 | 0 | 0 |
| `icons.link` | 6 | - | 5 | 0 | 0 |
| `icons.logout` | 7 | - | 0 | 1 | 1 |
| `icons.message-plus-circle` | 5 | - | 3 | 2 | 0 |
| `icons.messages-plus` | 3 | - | 1 | 0 | 0 |
| `icons.trash` | 7 | - | 0 | 3 | 0 |
| `icons.untitledui-users-plus` | 5 | - | 0 | 1 | 0 |
| `icons.user-add` | 7 | - | 1 | 0 | 0 |
| `icons.user-clock` | 3 | - | 2 | 0 | 0 |
| `icons.user-group` | 7 | - | 0 | 0 | 0 |
| `icons.user` | 3 | - | 0 | 1 | 0 |
| `icons.x` | 6 | - | 4 | 0 | 0 |
| `live` | 120 | config | 11 | 0 | 0 |
| `loading-spin` | 17 | - | 7 | 0 | 0 |
| `member-chip` | 18 | member, removeHoverClass | 3 | 0 | 0 |
| `member-history-header` | 22 | title, titleId, searchLabel | 2 | 0 | 0 |
| `placeholders.chat` | 67 | - | 0 | 1 | 0 |
| `popover` | 73 | - | 1 | 0 | 0 |
| `search-input` | 12 | label | 5 | 0 | 0 |
| `section` | 31 | title, description, titleClass, descriptionClass | 3 | 0 | 0 |
| `selection-mark` | 13 | selected | 2 | 0 | 0 |
| `settings-header` | 14 | title, titleId | 2 | 0 | 0 |
| `switch` | 12 | on | 3 | 0 | 0 |
| `tabs.content` | 18 | active | 0 | 0 | 1 |
| `tabs.tab` | 25 | active, badge | 0 | 0 | 2 |
| `tabs.tabs` | 16 | label | 0 | 0 | 1 |
| `toast` | 108 | - | 1 | 0 | 2 |
| `tooltip` | 113 | position, spacing, content, tooltipVisible, text, arrow | 0 | 0 | 0 |
| `upload-remove` | 16 | upload, iconClass | 3 | 0 | 0 |
| `video` | 71 | source, controls, showToggleSound, mediaWidth, mediaHeight, frameOrientation | 1 | 0 | 0 |

## Strengths

- Repeated markup is already extracted (icons, actions wrappers, dialog headers, member chips).
- Views contain no PHP blocks or unescaped output.
- Icon-only controls checked by axe all have accessible names (document 26).

## Recommendations

- Make the layout's script entry configurable or optional, like `wirechat.stylesheet` (Phase 25).
- Move the inline Alpine objects of `body.blade.php` and `footer.blade.php` into registered `Alpine.data` modules only together with the Phase 24 work; this needs a build or publish path the package does not have today.
- Keep unused components until a major version, or deprecate them explicitly.
