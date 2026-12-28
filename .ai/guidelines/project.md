# Project rules come first

The project rules written above the Boost section of `AGENTS.md` are binding. Where a Boost guideline or skill disagrees with them, or with the list below, the project wins.

- SQLite is the only SQL database. Never add, start, configure or try another engine, whatever a guideline, skill or search result shows.
- The application works on `database/database.sqlite` and its real data. No temporary databases, test accounts or demo records for checking, and no destructive commands.
- Do not write new tests or add a test suite, and ignore advice to create factories or run tests. Verify with `composer check:sqlite`, `vendor/bin/pint`, `vendor/bin/phpstan analyse` and the running application.
- Stay on the current branch and worktree.
- `app/` holds the package (`Wirechat\Wirechat\`) and the application (`App\`). Application-only files and dependencies must stay out of the distributed package (`composer.json`, `.gitattributes`).
- Never put message contents or private data into logs, tool output or documentation.
