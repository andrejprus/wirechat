# Blade components

All are anonymous components under `wirechat::` (`resources/views/components`) and are
published with `wirechat-views`. Attributes not listed as props are passed to the root
element unless noted.

## Controls

| Component | Props | Notes |
|---|---|---|
| `button` | `type`, `variant` (default, primary, secondary, filled, outline, link, subtle), `size` (sm, base, md, link), `outline`, `fullWidth` | |
| `switch` | `on` | A button with `aria-pressed`; state stays on the server |
| `checkbox-switch` | none | Attributes (`wire:model`, `aria-label`) go to the checkbox |
| `search-input` | `label` | Bound to the Livewire `$search`; the label is also the placeholder |
| `upload-remove` | `upload`, `iconClass` | Calls `removeUpload()` of the composer's Alpine scope |

## People and lists

| Component | Props | Notes |
|---|---|---|
| `avatar` | `src`, `group`, `story`, `disappearing` | |
| `member-chip` | `member`, `removeHoverClass` | Calls `toggleMember()`; put `wire:key` on the tag |
| `selection-mark` | `selected` | Icon only |

## Dialog chrome and overlays

| Component | Props | Notes |
|---|---|---|
| `settings-header` | `title`, `titleId` | Back to the settings list; `dusk` goes to the heading |
| `member-history-header` | `title`, `titleId`, `searchLabel` | Past and banned members |
| `section` | `title`, `description`, `titleClass`, `descriptionClass` | |
| `dropdown`, `dropdown-button`, `dropdown-item`, `dropdown-link` | `align`, `width` on `dropdown`; `icon` on `dropdown-item` | |
| `popover`, `tooltip`, `toast`, `divider`, `loading-spin`, `tabs.*` | see the file | |

## Media and messages

| Component | Props |
|---|---|
| `attachment-bubble` | `message`, `previousMessage`, `nextMessage`, `belongsToAuth`, `hasSolidColorTone` |
| `video` | `source`, `controls`, `showToggleSound`, `mediaWidth`, `mediaHeight`, `frameOrientation` |
| `icon` | `icon`, `default`, `class`, `iconAttributes` |
| `icons.*` | SVG icons |

## Actions

`actions.*` wrap an element so that it opens or closes a modal or drawer, starts a chat or
group, or copies text: `open-modal`, `close-modal`, `open-chat-drawer`,
`open-chats-drawer`, `show-chat-info`, `show-group-info`, `new-chat`, `new-group`, `copy`.

## Partials and their composers

The variables of these views are prepared in `src/View/Composers`:
`chat.partials.{body, message, image, file, group-invite, header, footer}` and
`chats.partials.{header, list}`. A published copy keeps receiving them.
