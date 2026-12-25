# What a host has to know

## Content Security Policy: the CSP-safe build is not supported

Do not set `livewire.csp_safe` to `true`. Livewire then ships a build of Alpine that parses expressions itself and understands far less JavaScript than the package's views use: Alpine objects with methods written in `x-data` and `@script` blocks (arrow functions, default parameters, template literals), and statements in `x-init`. `@script` blocks go through Alpine's evaluator; `@assets` scripts are ordinary `<script>` tags that the browser runs itself.

Checked on 2026-12-25 by turning it on in the application and opening a chat: the console filled with several hundred "CSP Parser Error" and "Undefined variable" messages, and the chat drawer, the chat list drawer, attachments, menus and the list entries did not get their behaviour.

A policy of your own with Livewire's normal build has to allow `'unsafe-eval'` (Alpine evaluates expressions) and inline code: the package has inline `<script>` blocks in its layout and views and `onclick` attributes (`components/actions/close-modal.blade.php`, `copy.blade.php`). A policy with nonces only was not tested; `onclick` attributes cannot carry a nonce.

## Upload size: four limits, the smallest wins

A file is sent one per request.

| Limit | Default | Where |
|---|---|---|
| Panel | 12288 KB each | `mediaMaxUploadSize()`, `fileMaxUploadSize()` |
| Livewire temporary upload | `max:12288` (KB) | `livewire.temporary_file_upload.rules` |
| PHP | 2M / 8M in a stock `php.ini` | `upload_max_filesize`, `post_max_size` |
| Web server | 1 MB in a stock nginx | `client_max_body_size` |

Raising the panel limit alone changes nothing above 12288 KB: Livewire refuses the file before Wirechat sees it. To allow 50 MB, set all four, for example `'rules' => ['required', 'file', 'max:51200']` in `config/livewire.php`. An upload also has to finish within `livewire.temporary_file_upload.max_upload_time` (5 minutes), and uploads are throttled to 60 a minute. A group photo is limited to 12024 KB by the group info dialog.

## Compress the Livewire responses

Livewire answers with `application/json`, and these answers are large (the whole chat, often more than 100 KB). nginx compresses only `text/html` unless told otherwise:

```nginx
gzip on;
gzip_types application/json text/css application/javascript image/svg+xml;
```

On the local site, HTML arrives compressed and the update JSON does not. The server's configuration is not part of this repository.
