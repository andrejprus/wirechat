# Wirechat settings

## Reference and scope

The [official Telegram clients](https://telegram.org/apps) share a settings hierarchy, with different navigation for desktop and web. The [desktop main section](https://github.com/telegramdesktop/tdesktop/blob/dev/Telegram/SourceFiles/settings/sections/settings_main.cpp) starts with the account, provides account actions and shows the current language. [Desktop search](https://github.com/telegramdesktop/tdesktop/blob/dev/Telegram/SourceFiles/settings/settings_search.cpp) indexes individual controls and their section. [Telegram Web A](https://github.com/Ajaxy/telegram-tt/blob/master/src/components/left/settings/SettingsMain.tsx) groups icon rows with short descriptions below the profile. Its [screen controller](https://github.com/Ajaxy/telegram-tt/blob/master/src/components/left/settings/Settings.tsx) keeps navigation inside settings.

Wirechat already has a chat-list drawer with a history stack, notification and privacy screens, an application language dropdown and logout. The old layout separated identity and email, used long text rows with no category symbols and pinned application forms below the package content. Short windows could leave little space for the actual settings.

Use the account-first ordering, direct search and reversible navigation. Retain the package's own controls and theme. Omit services such as payments, device management and telephone numbers that have no corresponding Wirechat feature.

## Implementation plan

1. Reuse the chat-list navigation stack. Center the full-page settings window with a dim backdrop. Fill small screens and keep embedded settings inside their widget. Preserve the message requests drawer.
2. Place the signed-in profile and a localized search above icon rows. Route a matching switch to its actual page. Preserve the query and keyboard focus on return.
3. Group the five notification controls and two privacy controls by purpose. Retain the existing Livewire operations, permission checks, immediate persistence and disabled states.
4. Let the surrounding application supply the account name editor, email, appearance choice, language selector and logout. Keep the 26 native language names and flags in the existing dropdown. Store the light, dark or system choice on this device only.
5. Exercise navigation, access checks, saving, keyboard focus, language and theme persistence. Inspect the built desktop, narrow and widget interfaces in light and dark modes.

## Profile photo plan

[Telegram Desktop](https://github.com/telegramdesktop/tdesktop/blob/dev/Telegram/SourceFiles/settings/sections/settings_information.cpp#L274-L316) puts an upload action beside the picture and shows the chosen image locally as the upload begins. [Telegram Web A](https://github.com/Ajaxy/telegram-tt/blob/master/src/components/left/settings/SettingsEditProfile.tsx#L209-L281) keeps the chosen photo in the profile form until Save. Its [avatar editor](https://github.com/Ajaxy/telegram-tt/blob/master/src/components/ui/AvatarEditor.tsx#L25-L46) uses a circular frame for personal photos.

Wirechat uses the visible camera action and the Web A save behavior. One Save button lets the user review a new name and picture together and cancel both with Back. The frame stays in the form so even a short widget has a single place to confirm the change.

1. Put a circular frame above the name. Let the user reposition a local image by dragging or using the arrow keys, zoom and undo changes until Save.
2. Send only the square crop when the form is submitted. Verify ownership and image contents on the server. Keep each saved version in private application storage and retire obsolete files after the account change commits.
3. Keep the application editor separate from the package. Check fresh and older application schemas, rejected files, failure recovery, mobile and widget layouts, keyboard use and translated controls.

## Visual decisions

Use Figtree or the host font. The scale is 20 px for the profile, 18 px for the title, 15 px for a row and 13 px for secondary information. Text aligns to the start of the row and its inset divider. Keep the account centered with initials when a photo is unavailable. Use the panel accent for focus and actions. Use white (#ffffff), light zinc (#f4f4f5), graphite (#18181b), dark zinc (#27272a) and muted zinc (#52525b) for structure and text. Small colored symbols distinguish categories. The control or current value occupies the trailing edge.

```text
Settings                                  Close
 Search settings
                 Avatar / Edit
                    Name
                  Subtitle
 General
 [Bell]  Notifications                         ›
 [Lock]  Security & privacy                    ›
 [Mode]  Appearance                     System ›
 [Globe] Language                       English ⌄
 [Exit]  Log out
```

A two-column preferences form would leave little room in a chat widget. A single stack keeps the same positions and back action in every mode. A compact, grouped list also leaves more room for translations than a grid of cards.

## Using the window

Open the menu above the chat list and choose **Settings**. The panel provider enables the entry with `->settings()`. The list and the conversation stay mounted underneath. Closing the window keeps the current draft. In a short widget the profile sits beside the initials or photo to leave more room for controls.

- Search is local to the window. It matches translated sections and controls without sending the query to the server. Enter opens the first matching setting. Search for **Sound** or **Read receipts** to focus that specific control. A disabled switch takes focus on the surrounding row.
- Back and Escape return one screen at a time. Back restores the query and the control used to enter the section. Escape in a nonempty search clears it first. Close or a click on the desktop backdrop dismisses the entire window. The chat list regains focus, or the conversation's back link does if the list disappeared during a resize.
- The notification master switch preserves the four individual preferences while disabled. Privacy controls govern group additions and the sharing of last-read times. Changes use the existing server-side operations.
- The local application shows the signed-in email under the name. The pencil opens the profile editor. Saving trims repeated whitespace and requires a name of at most 255 characters. The email stays read-only. The language dropdown lists 26 native names with flags and submits the selected locale code. Logging out uses the existing POST route.
- **Appearance** offers System, Light and Dark. The choice applies to chat and authentication pages in the same browser origin and follows changes from other tabs. System also follows the operating system. If storage is blocked, the choice lasts for the current page. The embedded widget follows its host.

## Profile photos

Open the pencil next to the avatar, or search for **Photo** in the application. Choose a JPEG, PNG or WebP up to 8 MB and 40 megapixels. Drag the circular preview with a pointer or a finger. The arrow keys move the image, and Shift increases the step. The zoom slider ranges from 100% to 400%.

**Undo** restores the previously saved picture. **Remove photo** previews the initials. **Save** commits the name and photo together. A name validation error returns focus to the field and keeps the crop. Back, Escape or closing the editor discards unsaved work.

If a different tab has saved a new name or photo, the older editor rejects the entire change, including a pending removal. Go back and open the pencil again to load the latest version.

### Application setup

Fresh application installs already include a nullable `users.avatar_url`. From the repository root, an existing checkout can apply the specific repair with

```sh
php artisan migrate --path=database/app-migrations/2026_12_26_000001_add_missing_avatar_url_to_users_table.php
```

The repair only adds the column if the users table exists and the column is missing. Its rollback intentionally leaves the column in place to preserve pre-existing data. The application leaves unrecognized legacy values alone. Name editing still works before the repair or when GD with JPEG support is unavailable.

### Data and access

- The original stays on the device. The editor blanks the corners outside the circle before sending a 512 × 512 JPEG on Save. PHP checks the format, dimensions and 512 KiB limit on the decoded file and uses GD to re-encode the pixels.
- The server checks the verified account, panel access and profile version. Files live under `profile-photos/{owner}/` on the private `local` disk. The database holds a relative path with a random version. The authenticated photo route serves the current version to verified application users who have the URL. Keep the disk private.
- A replacement or removal retires the previous file after commit. A rollback removes the new file. The same cleanup runs on Eloquent account deletion. Failed cleanup is reported. Superseded URLs stop resolving even when physical cleanup fails.
- Returning to settings refreshes the profile. Another open chat list picks up the current avatar on its next Livewire update or reload. A changed URL replaces the image in place. The list shows a fallback icon until the new picture loads. The editor sends no separate broadcast.

## Integration and upgrades

The package index uses `wirechat_name`, `wirechat_avatar_url` and `wirechat_subtitle` for the current participant. Its composer supplies fallback initials and search targets even if a subclass returns the package view from its own `render()`. The package does not assume an email column, a user table or an account-editing route.

The application override in `app/views/overrides/livewire/chats/settings/index.blade.php` includes the shared view with optional profile, preferences and footer content. The registered `app.settings.profile` Livewire component updates the verified account's name and photo. Changing locale uses the existing session and cookie. The preference key `wirechat.appearance` lives in local storage. Neither preference needs a migration.

The settings pages check authentication, access to the panel and `hasSettings()` on mount and on subsequent Livewire requests. Subclasses overriding `hydrate()` should call `parent::hydrate()`. The message requests drawer keeps its list-scoped presentation. When a panel disables broadcasting, the conversation, list and request drawer omit their Echo subscriptions. This affects client subscriptions only.

If you maintain published templates, merge the changes to the chat-list drawer, the shared `livewire/modals/partials/dialog.blade.php`, settings screens, avatar, their Blade components, the chat page wrappers and layout. Keep the dialog's focus handling together with the drawer. It waits until the next section is visible before finding a saved control. Merge the new `chats.settings` translations into published catalogs. Rebuild the Tailwind entry after updating the package styles. Widgets do not need the appearance script. Custom full-page layouts can include `<x-wirechat::appearance-script />` in the head to apply the choice before first paint.

## Verification

Run the package and application regressions from the repository root.

```sh
php vendor/bin/pest tests/Feature/SettingsWindowTest.php tests/Application/SettingsTest.php tests/Application/ProfilePhotoTest.php
php vendor/bin/pest tests/Feature/Security/LimitsTest.php
node --test tests/JavaScript/dialog-focus.test.mjs
npm run build
node scripts/verify-settings.mjs --all-locales
node scripts/verify-settings.mjs --browser=webkit --all-locales
node scripts/verify-settings.mjs --browser=firefox --all-locales
```

The browser check requires PHP GD with JPEG support, local Playwright and the selected browser binary. The verified environment used Node.js 26.14.0 and Playwright 1.65.2. Chromium is the default. Use `--browser=webkit` or `--browser=firefox` to switch engines.

Each run uses a freshly seeded SQLite database and private storage on loopback, builds the assets with broadcasting disabled and removes its temporary directory on exit. The fixture waits up to one minute if another Vite build owns the project lock. Set `WIRECHAT_SETTINGS_SCREENSHOTS` to a separate output directory per browser to keep the visual results.

Use `--photos-only` for the two-account photo checks. The default flow also exercises keyboard navigation, disabled controls, persistence, the open conversation during resize, a small phone, logout and a 344 × 525 widget in English and Russian. Adding `--all-locales` tests the overview, appearance and photo editor at 320 px in every language.

### Verified on 2026-12-26

The three focused Pest files passed 47 cases with 483 assertions, including an account change while settings were open. The 20 security limit cases passed with 44 assertions, including the check for a single escaped avatar URL.

The browser check compares the saved JPEG with the preview and verifies the blank corners. It then compares the actual JPEG responses loaded by two signed-in accounts byte for byte. It holds the replacement response until the peer sees the fallback, releases the download and checks the new photo. It also checks that a stale removal fails and that the reopened editor displays the replacement. Removing it in the current editor restores the fallback in the other user's open chat list at the next refresh.

Chromium, WebKit and Firefox covered English and Russian interactions, all 26 language selections, a 1280 × 820 desktop, 390 × 844 and 320 × 480 phone layouts and a 344 × 525 widget. At 320 × 280 the name, validation message and Save button remained visible together. Chromium exercised touch dragging. The other engines used the arrow keys on the small screen.

The browser checks delayed both directions of navigation to verify focus on the profile field and the previous search result. Resizing with a draft open kept settings accessible and returned focus to the conversation after closing. The checks used emulated viewports and generated accounts. See the [project register](../TASKS.md#profile-photo-results-2026-12-26) for the full suite and the pre-existing skip.
