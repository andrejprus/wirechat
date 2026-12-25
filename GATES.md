# Gates: WireChat SQLite local preview

OWNS: **

Scope: install the WireChat repository here, configure its local demo application to use SQLite, and make its preview reachable at https://wirechat.test.

- [x] G0: this ledger passes the Unlazy linter
  CHECK: node '/Users/a/.agents/skills/unlazy/scripts/gate-lint.mjs' GATES.md
  EXPECT: LINT OK
  EVIDENCE: 2026-12-25, LINT OK

- [x] G1: WireChat repository is installed in this worktree
  CHECK: node -e "const fs=require('node:fs'),cp=require('node:child_process');const url=cp.execFileSync('git',['remote','get-url','origin'],{encoding:'utf8'}).trim();if(!url.includes('github.com/wirechat/wirechat')||!fs.existsSync('composer.json')||!fs.existsSync('src'))process.exit(1);console.log('WireChat source installed')"
  EXPECT: WireChat source installed
  EVIDENCE: 2026-12-25, WireChat source installed

- [x] G2: the demo application connects to SQLite
  CHECK: node scripts/verify-sqlite.mjs
  EXPECT: SQLite connection verified
  EVIDENCE: 2026-12-25, SQLite connection verified: /Users/a/Library/Application Support/EnvKit/projects/wirechat/database/database.sqlite

- [x] G3: the chat page is served at https://wirechat.test
  CHECK: sh scripts/verify-preview.sh
  EXPECT: Chat preview verified
  EVIDENCE: 2026-12-25, Chat preview verified
