#!/usr/bin/env python3
"""Writes fragments/A-findings.json. python3 -I findings_A.py <out.json>"""
import json, sys
C = "b7e36f471ae90a238f90cfc2d9514b4a860e9d72"
OUT = []

def f(id, title, category, priority, confidence, status, files, current, expected, rec, phase, effort,
      evidence=(), steps=(), root=None, user="", maint="", compat="", accept=(), tests=(), alts=(), cls=None, method=None):
    OUT.append({"id": id, "title": title, "category": category, "priority": priority, "confidence": confidence,
        "verification_status": status, "commit": C, "files": [{"path": p, "lines": l} for p, l in files],
        "class": cls, "method": method, "evidence": list(evidence), "reproduction_steps": list(steps), "root_cause": root,
        "current_behavior": current, "expected_behavior": expected, "user_impact": user, "performance_impact": "",
        "maintenance_impact": maint, "compatibility_impact": compat, "recommendation": rec, "alternatives": list(alts),
        "effort": effort, "dependencies": [], "suggested_phase": phase, "acceptance_criteria": list(accept),
        "regression_tests": list(tests)})

f("WC-COMPAT-001", "composer require wirechat/wirechat installs different code than this tree", "packaging", "P1", "CONFIRMED", "VERIFIED",
  [("composer.json", "2-3"), ("README.md", "17-24")],
  "Packagist serves wirechat/wirechat v0.6.0 from the upstream repository (PHP ^8.2, Laravel 11-13). This tree requires PHP 8.6 / Laravel 13 under the same name, has no tag and no instruction for installing it.",
  "A user of this repository can install its code by following its README.",
  "Choose the fork's identity (own package name, or tagged releases) and document the repositories entry and constraint.", "04", "S",
  evidence=["composer require wirechat/wirechat --dry-run in a clean host locked v0.6.0", "composer show wirechat/wirechat --all", "no git tags"],
  steps=["composer create-project laravel/laravel host", "composer require wirechat/wirechat --dry-run"],
  user="The documented name silently delivers code without the changes of this tree.", compat="Breaking platform floor under an existing package name.",
  accept=["Documented commands install a commit of this repository in a clean host"], tests=["CI job installing the package into a fresh application"])
f("WC-COMPAT-002", "wirechat:delete-expired is not registered, disappearing messages are never removed by the package", "installation", "P2", "CONFIRMED", "VERIFIED",
  [("src/WirechatServiceProvider.php", "85-92"), ("src/Console/Commands/DeleteExpiredMessage.php", "8-22")],
  "The command class exists but is missing from commands([]); nothing schedules DeleteExpiredMessagesJob. Conversation::turnOnDisappearing() is public API.",
  "The command is available (and scheduling documented), or the feature is removed.",
  "Register the command, document the schedule, and test it through Artisan.", "03", "XS",
  evidence=["artisan list in a clean host shows no wirechat:delete-expired", "no reference to the job outside the command in src/"],
  steps=["Install in a clean host", "php artisan list | grep wirechat"],
  user="A host using disappearing messages keeps expired messages unless it dispatches the job itself.", tests=["artisan('wirechat:delete-expired') dispatches the job"])
f("WC-COMPAT-003", "Model factories point to classes that consumers do not get", "autoload", "P3", "CONFIRMED", "VERIFIED",
  [("composer.json", "14-22"), ("src/Models/Conversation.php", "156-159")],
  "Models use HasFactory with Wirechat\\Wirechat\\Database\\Factories\\*, which is autoload-dev and export-ignored; Conversation::factory() fails in a host.",
  "Factories ship with the package, or the models do not advertise them.",
  "Move factories into autoload and the archive, or document that they are internal and drop the override.", "04", "S",
  evidence=['Class "Wirechat\\Wirechat\\Database\\Factories\\ConversationFactory" not found in a clean host'],
  user="Host applications cannot use package factories in their tests.")
f("WC-COMPAT-004", "Distribution archive ships development files, including local machine paths", "packaging", "P3", "CONFIRMED", "VERIFIED",
  [(".gitattributes", "1-30"), ("GATES.md", "")],
  "GATES.md (two absolute developer paths), TASKS.md, AGENTS.md, docs/, composer.lock, phpunit.xml, phpstan.neon, database/.DS_Store, the preview image and two stray factory/seeder files are installed into vendor/.",
  "Only runtime files, licence, changelog and readme are distributed; no developer paths are published.",
  "Add export-ignore entries, remove database/.DS_Store from git, extend PackageBoundaryTest to the archive.", "04", "XS",
  evidence=["git archive HEAD | tar -t (406 files)"], user="Larger install; leaks a local user name in paths.", tests=["Assert the git archive file list"])
f("WC-COMPAT-005", "README has no working installation procedure", "installation-docs", "P2", "CONFIRMED", "VERIFIED",
  [("README.md", "17-24"), ("src/Console/Commands/InstallWirechat.php", "22-72")],
  "No composer require, migrate, user contract/trait and its three methods, login route, host asset build, broadcasting or queue step, nor republishing migrations on update.",
  "A clean Laravel application reaches a working chat by following the README.",
  "Add an install and upgrade section; let wirechat:install print the remaining steps.", "39", "S",
  evidence=["Clean host: 500 without login route, BadMethodCallException without the trait, fatal without the three can* methods"],
  user="First install fails with errors that do not name the missing step.", alts=["Link to fork-specific documentation"])
f("WC-TEST-001", "Database engines other than SQLite are not part of the suite", "compatibility-testing", "P2", "CONFIRMED", "VERIFIED",
  [("tests/TestCase.php", "46-52"), ("phpunit.xml", "22-25"), ("tests/Feature/MySqlConversationSnapshotTest.php", "17-20")],
  "TestCase hardcodes in-memory SQLite (the DB_CONNECTION env in phpunit.xml has no effect); the only MySQL test is skipped unless an env socket is set.",
  "The engine can be chosen by environment and CI runs SQLite, MariaDB/MySQL and PostgreSQL.",
  "Read the connection from env with SQLite as default; reuse the schema per process for server databases.", "33", "M",
  evidence=["probe test reports driver sqlite, :memory:", "a server run needed an edit of TestCase"], maint="Engine-specific regressions go unnoticed.")
f("WC-TEST-002", "The suite never runs with Eloquent strict mode", "test-weakness", "P3", "CONFIRMED", "VERIFIED",
  [("tests/TestCase.php", "79-81")],
  "Model::shouldBeStrict() is guarded by ! app()->runningInConsole(), which is true in tests, so it never runs.",
  "Strict mode is on in tests, or the dead block is removed.",
  "Enable it, then triage the failures.", "33", "S", evidence=["probe: runningInConsole=true, preventsLazyLoading=false"],
  maint="Lazy loading (N+1) and missing attributes are not caught by tests.")
f("WC-TEST-003", "Host-facing paths without tests", "missing-tests", "P2", "HIGH", "STATIC_ANALYSIS_ONLY",
  [("src/Console/Commands/DeleteExpiredMessage.php", ""), ("stubs/add_participant_id_to_messages_table.stub", ""), ("stubs/upgradeMorphColumns.stub", ""), ("tests/JavaScript", "")],
  "No test runs wirechat:delete-expired, the two upgrade stubs against populated tables, a clean-host install, or a browser; client behaviour has only two Node test files.",
  "Upgrade and install paths and core client behaviour have automated checks.",
  "Add upgrade-stub tests with seeded old schema, a host install smoke test, and browser tests for the chat flow.", "32", "L",
  evidence=["grep of tests/ (see 27)"], maint="Data-changing upgrade stubs can break unnoticed.")
f("WC-CI-001", "No continuous integration or dependency automation", "ci", "P2", "CONFIRMED", "VERIFIED",
  [(".github", "")], "No workflows, no dependabot, no release tags; every check is manual.",
  "Tests, style, analysis, JS tests, audits and dist freshness run on every change.",
  "Add a workflow with a PHP, dependency and database matrix.", "36", "M", evidence=["git ls-files has no .github/"])
f("WC-CI-002", "composer install points core.hooksPath at a directory that does not exist", "developer-tooling", "P3", "CONFIRMED", "VERIFIED",
  [("composer.json", "66-71")], "post-install and post-update set core.hooksPath=.githooks; .githooks/ is not in the repository, so a contributor's .git/hooks stop running.",
  "No git configuration change, or the hooks exist.", "Remove both scripts or commit the hooks.", "36", "XS",
  evidence=["ls .githooks: no such directory"], tests=["n/a"])
f("WC-CI-003", "composer test rewrites source files", "developer-tooling", "P3", "CONFIRMED", "STATIC_ANALYSIS_ONLY",
  [("composer.json", "83-87")], "The test script runs pint without --test; README recommends it as a pre-PR check.",
  "A test command does not modify the working tree.", "Use pint --test; add a separate format script.", "36", "XS")
f("WC-CI-004", "JavaScript tests are not wired to any script", "ci", "P3", "CONFIRMED", "VERIFIED",
  [("package.json", "4-6"), ("tests/JavaScript", "")], "23 node:test cases pass with node --test but no npm or composer script runs them.",
  "npm test runs them and CI calls it.", 'Add "test": "node --test tests/JavaScript/*.mjs".', "36", "XS", evidence=["node --test: 23 pass, 0 fail"])
f("WC-VITE-001", "Published asset URLs carry no version", "assets", "P4", "MEDIUM", "STATIC_ANALYSIS_ONLY",
  [("resources/views/livewire/chat/chat.blade.php", "15"), ("resources/views/livewire/chat/partials/footer.blade.php", "86")],
  "asset('vendor/wirechat/...') without a query string or hash for the picker and emoji data.",
  "An upgrade changes the URL.", "Append a version from dist/versions.json or a hash.", "26", "XS",
  user="A cached old picker may stay in use after an upgrade, depending on cache headers.")
f("WC-VITE-002", "Dead placeholder file resources/js/sw.js is tracked", "dead-code", "P4", "CONFIRMED", "VERIFIED",
  [("resources/js/sw.js", "1")], "Contains only 'existing sw.js content'; nothing references it (export-ignored).",
  "No unused files.", "Delete it.", "05", "XS", evidence=["git ls-files; grep"])
json.dump(OUT, open(sys.argv[1], "w"), indent=1)
print(len(OUT))
