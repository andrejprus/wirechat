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
| `avatar` | `src`, `group`, `story`, `disappearing` | A changed URL replaces only the image. A missing, loading or failed image displays the person or group icon |
| `member-chip` | `member`, `removeHoverClass` | Calls `toggleMember()`; put `wire:key` on the tag |
| `selection-mark` | `selected` | Icon only |

## Dialog chrome and overlays

| Component | Props | Notes |
|---|---|---|
| `settings-header` | `title`, `titleId`, `home` | Close dismisses the window. Nested pages also offer Back. `dusk` goes to the heading |
| `settings-link` | `label`, `description`, `icon`, `keywords` | Searchable section or individual setting with a trailing arrow |
| `settings-icon` | `name` | A decorative icon for the settings controls |
| `appearance-script` | none | Applies the device preference to a full-page layout before first paint |
| `member-history-header` | `title`, `titleId`, `searchLabel` | Past and banned members |
| `section` | `title`, `description`, `titleClass`, `descriptionClass` | |
| `dropdown`, `dropdown-button`, `dropdown-item`, `dropdown-link` | `align`, `width` on `dropdown`; `icon` on `dropdown-item` | |
| `popover`, `tooltip`, `toast`, `divider`, `loading-spin`, `tabs.*` | see the file | |

## Media and messages

`wirechat.chat` opens at the latest 10 messages by default. Both full-page
and widget views keep a moving window of up to `max(50, 2 * chunk + 1)`
rows. A custom page size still leaves room for a jump target and a page on
each side. Use `canLoadOlder` and `canLoadNewer` for the two edges. Both can
be true after scrolling. The day groups in `loadedMessages` represent only
the current window. A reply can refer to a visible message outside it.

If you published `livewire/chat/partials/body.blade.php`, merge the scroll
handling changes for both directions. Keep `data-message-id` and the stable
row keys so the first visible message stays in place when rows leave the
opposite edge. See the [history measurements](history-scroll/README.md).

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

The optional `focusSetting` prop on `actions.open-chats-drawer` selects a row by
`data-wc-setting` after opening a nested page. A disabled switch leaves focus
on its row. The shared dialog waits for a hidden page to acquire a layout box
before choosing a focus target. Changing the page, closing it or removing the
component cancels the pending observer. The [settings guide](SETTINGS.md)
describes search, embedding and the application override.

## Partials and their composers

The variables of these views are prepared in `app/View/Composers`:
`chat.partials.{body, message, image, file, group-invite, header, footer}` and
`chats.partials.{header, list}`. A published copy keeps receiving them.
