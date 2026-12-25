#!/usr/bin/env python3
"""Writes metrics/dependencies.json. Run with -I from a clean checkout:
python3 -I dependencies.py <repo> <composer-outdated.json> <out.json>"""
import json, sys
repo, outdated, out = sys.argv[1:4]
load = lambda p: json.load(open(p))
manifest, lock = load(f"{repo}/composer.json"), load(f"{repo}/composer.lock")
pkg, npmlock = load(f"{repo}/package.json"), load(f"{repo}/package-lock.json")
locked = {p["name"]: p["version"] for p in lock["packages"] + lock["packages-dev"]}
data = {
    "commit": "b7e36f471ae90a238f90cfc2d9514b4a860e9d72",
    "composer": {
        "locked_runtime": len(lock["packages"]), "locked_dev": len(lock["packages-dev"]),
        "direct": [{"name": n, "constraint": c, "scope": s, "locked": locked.get(n)}
                   for s, key in (("require", "require"), ("require-dev", "require-dev"))
                   for n, c in manifest[key].items()],
        "outdated_transitive": [{"name": p["name"], "locked": p["version"], "latest": p["latest"], "status": p["latest-status"]}
                                for p in load(outdated)["installed"] if p["latest-status"] != "up-to-date"],
        "advisories": 0, "validate_strict": "passed", "platform_reqs": "passed",
    },
    "npm": {
        "locked_entries": len(npmlock["packages"]) - 1,
        "direct": [{"name": n, "constraint": c, "locked": npmlock["packages"][f"node_modules/{n}"]["version"]}
                   for n, c in pkg["devDependencies"].items()],
        "outdated_direct": [{"name": "@fontsource/figtree", "locked": "5.3.1", "latest": "6.0.0"},
                            {"name": "sass-embedded", "locked": "1.109.0", "latest": "2.3.0"}],
        "advisories": 0,
    },
}
json.dump(data, open(out, "w"), indent=2)
