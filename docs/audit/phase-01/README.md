# Phase 01 audit index

Baseline `b7e36f4`. Start with [00-executive-summary.md](00-executive-summary.md). No section was NOT APPLICABLE: every subsystem in the brief exists (message search inside a conversation does not; see 24).

## Documents

- [00-executive-summary.md](00-executive-summary.md) — Executive summary — Phase 01 audit
- [01-repository-inventory.md](01-repository-inventory.md) — 01 — Repository inventory
- [02-environment-baseline.md](02-environment-baseline.md) — 02. Environment baseline
- [03-dependency-audit.md](03-dependency-audit.md) — 03. Dependency audit (Composer and npm)
- [04-package-architecture.md](04-package-architecture.md) — 04 — Package architecture
- [05-laravel-architecture.md](05-laravel-architecture.md) — 05 — Panel system
- [06-php-code-quality.md](06-php-code-quality.md) — 06 — PHP code quality and responsibility maps
- [07-eloquent-models.md](07-eloquent-models.md) — 07. Eloquent models
- [08-database-schema.md](08-database-schema.md) — 08. Database schema
- [09-database-performance.md](09-database-performance.md) — 09. Database performance
- [10-livewire-architecture.md](10-livewire-architecture.md) — Livewire architecture (baseline b7e36f4)
- [11-livewire-performance.md](11-livewire-performance.md) — Livewire performance: static analysis (baseline b7e36f4)
- [12-blade-components.md](12-blade-components.md) — 12. Blade components and views
- [13-alpine-javascript.md](13-alpine-javascript.md) — 13. Alpine.js and JavaScript
- [14-tailwind-css.md](14-tailwind-css.md) — 14. Tailwind CSS and stylesheets
- [15-vite-assets.md](15-vite-assets.md) — 15. Vite and assets
- [16-realtime-broadcasting.md](16-realtime-broadcasting.md) — 16. Realtime and broadcasting
- [17-message-lifecycle.md](17-message-lifecycle.md) — Message lifecycle (baseline b7e36f4)
- [18-conversation-lifecycle.md](18-conversation-lifecycle.md) — Conversation lifecycle (baseline b7e36f4)
- [19-participants-and-groups.md](19-participants-and-groups.md) — Participants and groups (baseline b7e36f4)
- [20-attachments-and-storage.md](20-attachments-and-storage.md) — 20. Attachments and storage
- [21-access-control-design.md](21-access-control-design.md) — 21. Access-control design
- [22-cache-and-redis.md](22-cache-and-redis.md) — 22. Caches, memoization and Redis
- [23-queues-and-jobs.md](23-queues-and-jobs.md) — 23. Queues and jobs
- [24-search-architecture.md](24-search-architecture.md) — 24. Search architecture
- [25-localization.md](25-localization.md) — 25. Localization
- [26-ui-ux-accessibility.md](26-ui-ux-accessibility.md) — 26. UI, UX and accessibility
- [27-testing-baseline.md](27-testing-baseline.md) — 27. Testing baseline
- [28-static-analysis.md](28-static-analysis.md) — 28. Static analysis
- [29-performance-baseline.md](29-performance-baseline.md) — 29. Performance baseline
- [30-scalability.md](30-scalability.md) — 30. Scalability
- [31-package-compatibility.md](31-package-compatibility.md) — 31. Package compatibility and installation
- [32-public-api-inventory.md](32-public-api-inventory.md) — 32 — Public API inventory
- [33-documentation-review.md](33-documentation-review.md) — 33. Documentation review
- [34-ci-cd-and-deployment.md](34-ci-cd-and-deployment.md) — 34. CI/CD and deployment
- [35-observability.md](35-observability.md) — 35. Observability
- [36-technical-debt.md](36-technical-debt.md) — Technical debt register
- [37-refactoring-opportunities.md](37-refactoring-opportunities.md) — Refactoring opportunities (proposals only)
- [38-risk-register.md](38-risk-register.md) — Risk register
- [39-modernization-roadmap.md](39-modernization-roadmap.md) — Modernization roadmap
- [40-final-verification.md](40-final-verification.md) — Final verification
- [41-concurrency-sqlite.md](41-concurrency-sqlite.md) — Concurrent writers on SQLite
- [42-upgrade-path.md](42-upgrade-path.md) — Upgrade from 0.6.0
- [43-browser-performance.md](43-browser-performance.md) — Browser rendering

## Data

- [findings.json](findings.json) (merged; per-area originals in `fragments/`), [progress.json](progress.json)
- `inventories/`: [files](inventories/files.json), [public API](inventories/public-api.json), [components](inventories/components.json), [models](inventories/models.json)
- `metrics/`: [baseline](metrics/baseline.json), [tests](metrics/test-results.json), [dependencies](metrics/dependencies.json), [database](metrics/database.json)
- `diagrams/`: [architecture](diagrams/architecture.md), [database](diagrams/database.md), [Livewire](diagrams/livewire.md); further diagrams are inside 15-19, 23, 31 and 39
- `evidence/`: scripts, probes and short logs
