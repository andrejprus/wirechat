# 20. Attachments and storage

Baseline `b7e36f4`.

## Facts

### Upload pipeline (`src/Livewire/Chat/Chat.php`)
1. Livewire temporary upload (global endpoint, before Wirechat validation).
2. `sendMessage()` (`:423`): membership, posting rights, panel attachment toggles.
3. `sendNewMessage()`: `files`/`media` = `array|max:maxUploads`, each `max:<KB>|mimes:<list>`.
4. `persistSend()` (`:603`): stored as `attachments/<random40>.<guessed extension>` **before** the transaction; one message + attachment row per file in one transaction; files are removed if it (or a surrounding transaction) fails (`tests/Feature/Chat/AttachmentSendTest.php:62,139,201`).

Group photos use two other paths: `Group\Info::updatedPhoto` (`Info.php:226`, verifies the write, deletes the new file on failure) and `createGroup()` (`InteractsWithWirechat.php:460`, no verification).

### Effective upload limits (the smallest wins)

| Layer | Default | Evidence | Status |
|---|---|---|---|
| Panel file / media | 12288 KB each | `Panel/Concerns/HasAttachments.php` | STATIC_ANALYSIS_ONLY |
| Panel count | 10, applied to `files` and `media` separately | same; `Chat.php` rules | STATIC_ANALYSIS_ONLY |
| Group photo | `max:12024` KB, png/jpg/jpeg/webp | `New/Group.php:47`, `Group/Info.php:234` | STATIC_ANALYSIS_ONLY |
| Livewire temporary upload | `max:12288`, `throttle:60,1`, 5 minutes | vendor `FileUploadConfiguration` | STATIC_ANALYSIS_ONLY |
| PHP | CLI on the audit machine 64M / 64M; web SAPI not measured | `php -r` | NOT_TESTED for web |
| Web server | not part of the repository (stock nginx: 1 MB) | `docs/livewire/HOSTING.md` | NOT_TESTED |

`HOSTING.md` matches the package and Livewire defaults at this SHA.

### Disks and URLs
- Config `wirechat.storage`: disk `public`, visibility `public`, `protect_attachments` false, directory `attachments` (`config/wirechat.php`).
- Public disk: permanent `disk->url()`; whoever has the URL can read the file.
- `visibility=private`: `temporaryUrl()` for 5 minutes (`Attachment.php:228`).
- `protect_attachments=true`: message attachments link to `/wirechat/attachments/{id}`; group covers stay direct (`Attachment.php:193`).
- The `url` column stores the disk URL at upload time; the accessor ignores it.

### Download responses (`Http/Controllers/AttachmentController.php`)
- 401 guest; 404 for missing, forbidden or hidden (pending request) files.
- Inline only for PDF and non-SVG image/video/audio; otherwise `attachment`. `nosniff`, `Cache-Control: private, max-age=300`.
- Local files use `response()->file()` (range requests); other disks are streamed through PHP.
- Visibility follows the message scope: 200 for a member, 404 after "delete for me" and after leaving (VERIFIED, probe).
- The Livewire `download()` / `downloadMessageAttachment()` actions return the file through the Livewire response (the framework buffers and base64-encodes the whole file, `SupportFileDownloads`; not measured).

### Thumbnails (`src/Support/Thumbnails.php`)
Off unless the panel has `imageThumbnails()` and Intervention Image with WebP support exists. Sizes 256 and 960; JPEG/PNG/WebP, no animation, at most 30 MB and 24 MP, memory check; made on first request inside that request, written to `.part` and renamed, kept beside the source, removed with it. No lock against parallel generation. Tests: `tests/Feature/ImageThumbnailsTest.php`.

### Cleanup and DB-file consistency

| Event | Behaviour | Status |
|---|---|---|
| Message deleted (soft or force) | `attachment->delete()` removes file and thumbnails (`Message.php:200-206`) | STATIC_ANALYSIS_ONLY |
| Conversation deleted | attachments deleted one by one, files removed immediately | STATIC_ANALYSIS_ONLY |
| Conversation deletion rolled back | **row remains, file is gone** | VERIFIED (WC-STORAGE-001) |
| `createGroup` rolled back | file remains without a row | VERIFIED (WC-STORAGE-002) |
| `createGroup` with a plain `UploadedFile`, disk refuses the write (`throw => false`) | cover row with `file_path = "0"`, empty `file_name` | VERIFIED (WC-STORAGE-003) |
| Same from the new-group dialog (Livewire temporary file) | `storeAs()` returns the path regardless: a normal-looking row without a file | STATIC_ANALYSIS_ONLY (vendor `TemporaryUploadedFile::storeAs`) |
| `Storage::delete()` returns false on row deletion | ignored, silent orphan | STATIC_ANALYSIS_ONLY |
| Disk setting changed | old files are looked up on the new disk and left behind | STATIC_ANALYSIS_ONLY |
| Livewire temporary files | removed after 24 h by the next upload; not on S3 (needs a lifecycle rule) | STATIC_ANALYSIS_ONLY (vendor) |
| Orphan sweep | none in the package (`src/Console/Commands`) | STATIC_ANALYSIS_ONLY |

```mermaid
stateDiagram-v2
  [*] --> Temporary: Livewire upload
  Temporary --> Stored: persistSend() put()
  Stored --> Removed: transaction fails / deleteFailedAttachments()
  Stored --> Linked: Message + attachment() committed
  Linked --> Thumbnailed: Thumbnails::make()
  Linked --> Removed: Attachment::deleted
  Thumbnailed --> Removed: Thumbnails::delete()
```

## Strengths
- Random names, extension guessed from content, validation by MIME.
- Careful cleanup on failed sends, including savepoints.
- One authorization method for route, thumbnails and Livewire downloads; uniform 404.

## Recommendations (not implemented)
- Phase 21: delete files after commit; check the write result in `createGroup`; add an orphan-report command.
- Phase 21/39: state clearly in the install docs that the default configuration serves attachments from public URLs.
