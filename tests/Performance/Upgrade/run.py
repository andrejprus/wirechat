"""Fresh file-SQLite Laravel hosts. Prints aggregated JSON, never fixture rows."""

import base64
import hashlib
import json
import os
import re
from pathlib import Path
import secrets
import subprocess
import sys
import tempfile

HERE = Path(__file__).resolve().parent
ROOT = HERE.parents[2]
LEGACY = "3d85a450ae0af010e343eac59ffe7d73badde26e"
PACKAGE = sorted(p.stem for p in (ROOT / "database/migrations").glob("*.php"))
APPLICATION = sorted(p.stem for p in (ROOT / "database/app-migrations").glob("*.php"))
REACTIONS = PACKAGE.index("2026_12_25_000001_create_wirechat_message_reactions_table")
REFERENCE = PACKAGE.index("2026_12_25_000003_add_wirechat_lookup_indexes") + 1
ENV = {"PATH": os.environ["PATH"], "HOME": os.environ["HOME"]}
MODES = ("root", "root-upgrade", "current", "v060-populated", "v060-custom", "v060-views",
         "v060-uuid", "v060-empty", "installer", "published",
         "after-000001", "after-000002", "after-000003")


def check(condition, message):
    if not condition:
        raise RuntimeError(message)


def digest(value):
    return hashlib.sha256(json.dumps(value, sort_keys=True).encode()).hexdigest()


def files(directory):
    return {str(p.relative_to(directory)): hashlib.sha256(p.read_bytes()).hexdigest()
            for p in sorted(directory.rglob("*")) if p.is_file()}


def source_digest():
    paths = [ROOT / "config/wirechat.php", ROOT / "app/WirechatServiceProvider.php",
             ROOT / "app/Console/Commands/InstallWirechat.php", ROOT / "composer.json",
             ROOT / "composer.lock", *ROOT.glob("database/*migrations/*.php"),
             *HERE.glob("*.php"), HERE / "run.py"]
    return digest({str(p.relative_to(ROOT)): hashlib.sha256(p.read_bytes()).hexdigest() for p in paths})


def install(directory, legacy):
    """No dev autoload or project install hooks. Use only locally cached dist files."""
    directory.mkdir()
    packages = json.loads((ROOT / "composer.lock").read_text())["packages"]
    requires = {p["name"]: p["version"] for p in packages}
    requires["wirechat/wirechat"] = "v0.6.0" if legacy else "dev-main"
    project = {"name": "fixture/consumer", "require": requires}
    if not legacy:
        project["repositories"] = [{
            "type": "path", "url": str(ROOT),
            "options": {"symlink": True, "versions": {"wirechat/wirechat": "dev-main"}},
        }]
    (directory / "composer.json").write_text(json.dumps(project))
    command = ["composer", "install", "--no-scripts", "--no-plugins", "--no-dev",
               "--prefer-dist", "--no-interaction", "--no-progress", "--quiet"]
    subprocess.run(command, cwd=directory, env={**ENV, "COMPOSER_DISABLE_NETWORK": "1"},
                   check=True, timeout=180)
    vendor = directory / "vendor"
    installed = json.loads((vendor / "composer/installed.json").read_text())["packages"]
    package = next(p for p in installed if p["name"] == "wirechat/wirechat")
    if legacy:
        check(package["dist"]["reference"] == LEGACY and package["version"] == "v0.6.0",
              "Wrong historical package")
    else:
        check((vendor / "wirechat/wirechat").resolve() == ROOT, "Expected current package symlink")
    return vendor


class Host:
    def __init__(self, path, vendor, mode):
        self.path = path
        self.mode = "root" if mode.startswith("root") else mode
        self.ledger = []
        self.prefix = ""
        self.key = "base64:" + base64.b64encode(secrets.token_bytes(32)).decode()
        for sub in ("app", "bootstrap/cache", "config", "database/migrations", "public",
                    "resources/views", "storage/app/public", "storage/framework/views"):
            (path / sub).mkdir(parents=True, exist_ok=True)
        self.db = path / "database/fixture.sqlite"
        self.db.touch(mode=0o600, exist_ok=False)
        self.inode = self.db.stat().st_ino
        self.migrations = path / "database/migrations"
        (path / "artisan").symlink_to(HERE / "artisan.php")
        (path / "composer.json").write_text(json.dumps({"autoload": {"psr-4": {"App\\": "app/"}}}))
        providers = "[]" if mode == "installer" else r"[Wirechat\Wirechat\Tests\Performance\Upgrade\FixturePanel::class]"
        (path / "bootstrap/providers.php").write_text(f"<?php return {providers};\n")
        self.connect(vendor)

    def connect(self, vendor):
        if (self.path / "vendor").is_symlink():
            (self.path / "vendor").unlink()
        (self.path / "vendor").symlink_to(vendor)
        self.vendor = vendor

    def artisan(self, action, *options):
        # No inherited DB URLs, host env file, service credentials or app cache.
        cache = self.path / "bootstrap/cache" / self.vendor.parent.name
        cache.mkdir(exist_ok=True)
        env = {
            **ENV, "APP_ENV": "testing", "APP_KEY": self.key, "APP_URL": "http://localhost",
            "DB_CONNECTION": "sqlite", "DB_DATABASE": str(self.db), "DB_FOREIGN_KEYS": "true",
            "CACHE_STORE": "array", "QUEUE_CONNECTION": "sync", "SESSION_DRIVER": "array",
            "FILESYSTEM_DISK": "local", "BROADCAST_CONNECTION": "log", "LOG_CHANNEL": "stderr",
            "FIXTURE_MODE": self.mode, "FIXTURE_PREFIX": self.prefix,
            "FIXTURE_INODE": str(self.inode), "FIXTURE_LEDGER": json.dumps(self.ledger),
            **{f"APP_{name}_CACHE": str(cache / (name.lower() + ".php"))
               for name in ("CONFIG", "PACKAGES", "SERVICES", "ROUTES", "EVENTS")},
        }
        result = subprocess.run(["php", "artisan", action, *options], cwd=self.path, env=env,
                                text=True, capture_output=True, timeout=120)
        if result.returncode:
            raise RuntimeError(f"{self.path.name} {action} failed\n{result.stdout[:950]}\n{result.stderr[:1200]}")
        return json.loads(result.stdout) if action.startswith("probe:") else result.stdout

    def publish(self, target="migrations"):
        self.artisan("vendor:publish", f"--tag=wirechat-{target}")

    def migrate(self, names, partial=False):
        paths = []
        if partial:
            for name in names:
                sub = "app-migrations" if name in APPLICATION else "migrations"
                paths.append(f"--path=database/{sub}/{name}.php")
        self.artisan("migrate", *paths)
        self.ledger += sorted(set(names) - set(self.ledger))
        summary = self.artisan("probe:catalog")
        self.prefix = summary["prefix"]
        check(summary["foreign_keys"] == 1 and not summary["foreign_key_violations"]
              and summary["integrity"] == "ok", "SQLite integrity failure")
        return summary

    def rollback(self, count):
        check(0 < count <= len(PACKAGE) - REACTIONS, "Rollback outside fixture scope")
        self.artisan("migrate:rollback", f"--step={count}")
        self.ledger = self.ledger[:-count]
        result = self.artisan("probe:catalog")
        check(not result["foreign_key_violations"] and result["integrity"] == "ok", "Rollback integrity failure")
        return result


def compare(start, end):
    """Check all columns and keys in every old table, including consumer extensions."""
    for name, old in start["tables"].items():
        new = end["tables"][name]
        for field in old.keys() - {"indexes"}:
            check(old[field] == new[field], f"{name} changed {field}")
        check(all(new["indexes"].get(key) == value for key, value in old["indexes"].items()),
              f"Missing or changed {name} lookup")
    return {field: digest({t: data[field] for t, data in start["tables"].items()})
            for field in ("keys", "data", "ddl")}


def summarize(catalog):
    tables = catalog["tables"]
    return {
        "ledger": len(catalog["ledger"]), "tables": len(tables),
        **{field: sum(t[field] for t in tables.values()) for field in ("columns", "primary", "unique", "references")},
        "indexes": sum(len(t["indexes"]) for t in tables.values()),
        "foreign_key_violations": catalog["foreign_key_violations"], "integrity": catalog["integrity"],
        "shape": digest({name: {k: v for k, v in t.items() if k not in ("rows", "keys", "data")}
                         for name, t in tables.items()}),
    }


def exercise(base, current, previous, mode):
    print(mode, file=sys.stderr)
    legacy = mode.startswith("v060")
    root = mode.startswith("root")
    host = Host(base / mode, ROOT / "vendor" if root else previous if legacy else current, mode)
    result = {}
    if mode == "installer":
        host.artisan("wirechat:install")
        check((host.path / "app/Providers/Wirechat/ChatsPanelProvider.php").exists(), "Missing default panel")
    elif not root:
        host.publish()
    if legacy:
        host.publish("config")
    if mode == "v060-views":
        host.publish("views")
    if mode in ("v060-custom", "v060-uuid"):
        config = host.path / "config/wirechat.php"
        if mode == "v060-uuid":
            config.write_text(config.read_text().replace("'uses_uuid_for_conversations' => false",
                                                         "'uses_uuid_for_conversations' => true"))
        else:
            config.write_text(re.sub(r"'table_prefix' => '[^']+'", "'table_prefix' => 'tenant_'", config.read_text()))
            host.prefix = "tenant_"
            custom_file = host.migrations / (PACKAGE[0] + ".php")
            with custom_file.open("a") as out:
                out.write("\n// Consumer-owned installation note.\n")

    initial = PACKAGE[:REACTIONS] if legacy else PACKAGE
    if not root:
        prior = files(host.migrations)
        check(list(prior) == [name + ".php" for name in initial], "Wrong published migration set")
        config = files(host.path / "config")
        views = files(host.path / "resources/views")

    cutoff = {"after-000001": REACTIONS + 1, "after-000002": REACTIONS + 2,
              "after-000003": REFERENCE, "root-upgrade": REFERENCE}.get(mode)
    app = APPLICATION if root else []
    start = host.migrate(initial[:cutoff] + app, partial=bool(cutoff))
    check(start["host_tables"] == (["admins", "migrations", "password_reset_tokens", "users"]
                                   if root else ["migrations"]), "Application tables leaked into package")
    populated = mode not in ("v060-empty", "published", "installer", "root")
    if populated:
        result["seed"] = host.artisan("probe:seed")
        if not legacy:
            check(host.artisan("probe:reaction")["reaction_round_trip"], "Reaction not stored")
        if mode == "v060-custom":
            host.artisan("probe:customize")
        start = host.artisan("probe:catalog")
        result["original_rows"] = {name: table["rows"] for name, table in start["tables"].items()}
        before = host.artisan("probe:read")
        result["logical_before"] = before

    result["before"] = summarize(start)
    result["host_tables"] = start["host_tables"]
    if legacy:
        host.connect(current)
    if not root:
        host.publish()
        installed = files(host.migrations)
        check(list(installed) == [name + ".php" for name in PACKAGE], "Publication lost a migration filename")
        check(all(installed[k] == v for k, v in prior.items()), "A prior migration was overwritten")
        if legacy:
            host.publish()
        check(files(host.migrations) == installed and files(host.path / "config") == config
              and files(host.path / "resources/views") == views, "Publishing overwrote a host file")
        result["preserved_files"] = {"migrations": len(prior), "config": len(config), "views": len(views)}
        if mode == "v060-custom":
            result["preserved_files"]["custom_migration"] = custom_file.name

    previous_ledger = set(host.ledger)
    final = host.migrate(PACKAGE + app)
    result["applied"] = [r["migration"] for r in final["ledger"] if r["migration"] not in previous_ledger]
    result["after"] = summarize(final)
    result["prefix"] = final["prefix"]
    result["conversation_key_type"] = final["conversation_key_type"]
    result["versions"] = {k: final[k] for k in ("sqlite", "php", "laravel")}
    result["preserved"] = compare(start, final)
    check(final == (host.migrate(PACKAGE + app) if result["applied"] else start),
          "Repeat migrate changed the schema, rows or ledger")
    host.artisan("migrate:status")
    if populated:
        after = host.artisan("probe:read")
        result["logical_after"] = after
        check(after == before and after["attachment_accessible"], f"{mode} changed logical reads: {before} / {after}")
    if mode == "v060-custom":
        indexes = final["tables"]["messages"]["indexes"]
        check(indexes["host_reference"] == ["host_ref"]
              and [name for name, cols in indexes.items() if cols == ["participant_id"]] == ["host_authors"],
              "Equivalent host lookup duplicated or dropped")
        result["host_indexes"] = ["host_authors", "host_reference"]
    if legacy and populated:
        check(host.artisan("probe:reaction")["reaction_round_trip"], "Reaction model fallback failed")
        final = host.artisan("probe:catalog")
    if not root and len(PACKAGE) > REFERENCE:
        undo = host.rollback(len(PACKAGE) - REFERENCE)
        check(all(final["tables"][t]["data"] == u["data"] for t, u in undo["tables"].items())
              and undo["tables"].keys() == final["tables"].keys(), "Phase 07 rollback changed rows")
        if mode == "v060-custom":
            compare(start, undo)
        result["rollback"] = summarize(undo)
        applied = host.migrate(PACKAGE)
        compare(final, applied)
        check(summarize(applied) == summarize(final), "Phase 07 did not reapply exactly")
    if mode == "v060-custom":
        # Revert both older lookup migrations as well, keeping the host's equivalent index.
        undo = host.rollback(len(PACKAGE) - REACTIONS - 1)
        compare(start, undo)
        result["host_indexes_after_rollback"] = sorted(set(undo["tables"]["messages"]["indexes"])
                                                      & set(result["host_indexes"]))
        compare(final, host.migrate(PACKAGE))
    if mode == "v060-populated":
        host.connect(previous)
        check(host.artisan("probe:read") == before, "Old code cannot read the upgraded schema")
        host.connect(current)
        result["old_code_on_upgraded_schema"] = True
        undo = host.rollback(len(PACKAGE) - REACTIONS)
        check("message_reactions" not in undo["tables"], "Expected reaction table removal")
        compare(start, undo)
        restored = host.migrate(PACKAGE)
        compare(start, restored)
        result["feature_rollback"] = {"reaction_rows_before": final["tables"]["message_reactions"]["rows"],
                                      "reaction_rows_reinstalled": restored["tables"]["message_reactions"]["rows"]}
    result["smoke"] = host.artisan("probe:smoke")
    result["post_write"] = summarize(host.artisan("probe:catalog"))
    return result


def main():
    with tempfile.TemporaryDirectory(prefix="wirechat-upgrade-") as directory:
        base = Path(directory).resolve()
        previous = install(base / "dependency-previous", True)
        current = install(base / "dependency-current", False)
        fingerprint = source_digest()
        results = {mode: exercise(base, current, previous, mode) for mode in MODES}
        check(fingerprint == source_digest(), "Migration or harness changed during verification")
        print(json.dumps({"legacy_reference": LEGACY, "package": PACKAGE, "source_sha256": fingerprint,
                          "application": APPLICATION, "cases": results}, indent=2))


if __name__ == "__main__":
    main()
