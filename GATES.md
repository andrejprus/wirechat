# Gates: WireChat SQLite local preview

OWNS: **

Scope: install the WireChat repository here, configure its local demo application to use SQLite, and make its preview reachable at https://wirechat.test.

- [x] G0: this ledger passes the Unlazy linter
  CHECK: node '/Users/a/.agents/skills/unlazy/scripts/gate-lint.mjs' GATES.md
  EXPECT: LINT OK
  EVIDENCE: automatic-evidence=v1; definition-sha256=2c981480192e3ac058a81b5e37da8ceb2494f8525b00c171b23c6765e0e0f7da; exit=0; EXPECT=matched; output-sha256=48630b7361dd44ee870917b12c3d19b9d7bdea738aaca16bb04d4cab83b772d2; output-bytes=8; shell=/bin/sh; cwd=/Users/a/Library/Application Support/EnvKit/projects/wirechat; path=63db99f3cb27/62 entries

- [x] G1: WireChat repository is installed in this worktree
  CHECK: node -e 'const fs=require("node:fs"),config=require("./composer.json");const root=config.autoload["psr-4"]["Wirechat\\Wirechat\\"];if(config.name!=="wirechat/wirechat"||root!=="app/"||!fs.existsSync(root+"WirechatServiceProvider.php")||!fs.existsSync(root+"Support/helpers.php"))process.exit(1);console.log("WireChat source installed")'
  EXPECT: WireChat source installed
  EVIDENCE: automatic-evidence=v1; definition-sha256=b487cd868ba7867f86cbbc6dff2c6a738006d31c61a50a555659ae628a9bb7d9; exit=0; EXPECT=matched; output-sha256=dc5f6059e4b113a734e8917320d707b74a136c3cf217f512aab783efc85f2de1; output-bytes=26; shell=/bin/sh; cwd=/Users/a/Library/Application Support/EnvKit/projects/wirechat; path=63db99f3cb27/62 entries

- [x] G2: the demo application connects to SQLite
  CHECK: node scripts/verify-sqlite.mjs
  EXPECT: SQLite connection verified
  EVIDENCE: automatic-evidence=v1; definition-sha256=c316ff521218f18c13473074d0f92dea338b536e98641926989678b77b941ae1; exit=0; EXPECT=matched; output-sha256=71eef26dabbcd4a3fe3c036d841e23706aba41d6c85e4d21abb2c8807462e611; output-bytes=115; shell=/bin/sh; cwd=/Users/a/Library/Application Support/EnvKit/projects/wirechat; path=63db99f3cb27/62 entries

- [x] G3: the chat page is served at https://wirechat.test
  CHECK: sh scripts/verify-preview.sh
  EXPECT: Chat preview verified
  EVIDENCE: automatic-evidence=v1; definition-sha256=29315657e17df3f315c22496b93f53e3f05d6a4466f1db821b61a41233fa3420; exit=0; EXPECT=matched; output-sha256=c686739e699045e4d0bca786c84f694796c71d1c3e9ef6e96492e5b865be49bd; output-bytes=22; shell=/bin/sh; cwd=/Users/a/Library/Application Support/EnvKit/projects/wirechat; path=63db99f3cb27/62 entries
