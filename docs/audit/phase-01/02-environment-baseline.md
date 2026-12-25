# 02. Environment baseline

Baseline: `b7e36f471ae90a238f90cfc2d9514b4a860e9d72`. All status labels as in the audit rules.

## Facts (VERIFIED, one developer machine)

| Item | Present | Declared requirement | Verdict |
| --- | --- | --- | --- |
| OS | macOS 27.3, arm64, 10 CPUs, 16 GB | none | - |
| PHP | 8.6.0 NTS (static build); 8.5.12 also installed | `^8.6` (`composer.json`) | satisfied |
| Composer | 2.11.3 | none | - |
| Node / npm | 26.14.0 / 12.2.3 | no `engines`, no `.nvmrc` | not pinned |
| git | 2.54.0 | none | - |
| SQLite | 3.45.2 linked into PHP (CLI `sqlite3` is 3.54.0) | none declared | test engine |
| MariaDB | 11.8.9 binary | none declared | see 27 |
| PostgreSQL | 17.2 binary (not on `PATH`) | none declared | see 27 |
| MySQL | no server binary | none declared | NOT_TESTED |
| Redis | 7.4.1 binary | not required | NOT_TESTED |
| Browsers | Chrome, Safari | none declared | NOT_TESTED by this agent |
| Image / media tools | GD loaded, Imagick absent, ffmpeg and ffprobe present | GD or Imagick only for `imageThumbnails()` | satisfied |

PHP extensions loaded: ctype, curl, dom, exif, fileinfo, filter, gd, hash, iconv, intl, json, libxml, mbstring, mysqli, mysqlnd, openssl, pcntl, pdo_mysql, pdo_pgsql, pdo_sqlite, pgsql, posix, redis, session, simplexml, sockets, sodium, sqlite3, tokenizer, xml, xmlwriter, zip, zlib, Zend OPcache. No xdebug, no pcov, so coverage is not measurable (value: null).

CLI ini (the CLI SAPI only; web SAPI limits were not measured): `memory_limit=256M`, `upload_max_filesize=64M`, `post_max_size=64M`, `max_file_uploads=20`, `opcache.enable=1`, `opcache.enable_cli=0`, `opcache.jit=disable`, `zend.assertions=1`.

`composer check-platform-reqs` passes (VERIFIED). `ext-ctype` and `ext-mbstring` are reported as provided by Symfony polyfills in the dev tree.

## Limitations

- Load average was 30-70 for the whole run (other sessions on the same machine). Every duration in these documents is noisy.
- One platform only. No Linux, Windows, FPM, Octane or container run.
- During the run, files with old modification times disappeared from `vendor/` trees in the temporary work area (directories stayed; a parallel test run failed with "class not found"). Cause not identified; an age-based temporary-file cleanup is the likely one (LOW confidence). It is an artefact of the audit environment, not of the package. See 27.

## Strengths

- Platform requirements are few and all satisfied by a stock PHP build; nothing needs Redis, a CDN or an external service.

## Recommendations

- Declare the supported database engines and versions in `README.md`; today none are stated.
- Pin Node for maintainers (`engines` in `package.json`).
