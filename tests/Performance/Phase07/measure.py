"""Generate independent synthetic SQLite workloads. Output directory must be new."""
import argparse
import json
from pathlib import Path
import subprocess
import sys

HERE = Path(__file__).resolve().parent
parser = argparse.ArgumentParser()
parser.add_argument("directory", type=Path)
parser.add_argument("--repeats", type=int, default=3, choices=(1, 3))
args = parser.parse_args()
args.directory.mkdir(exist_ok=False, parents=True)


def run(script, size, destination):
    print(script, size, destination.name, file=sys.stderr, flush=True)
    command = ["php", "-d", "memory_limit=768M", "-d", "display_errors=stderr", HERE / f"{script}.php"]
    if size is not None:
        command.append(str(size))
    measured = subprocess.run(command, cwd=HERE.parents[2], check=True, stdout=subprocess.PIPE, timeout=900)
    data = json.loads(measured.stdout)
    if data["integrity"] != "ok":
        raise RuntimeError(f"Integrity failure on {script} {size}")
    filename = f"{script}-{size}" if size is not None else script
    (destination / f"{filename}.json").write_bytes(measured.stdout)


for iteration in range(1, args.repeats + 1):
    destination = args.directory / str(iteration)
    destination.mkdir()
    for size in (100, 1000, 10000):
        for script in ("groups", "candidates"):
            run(script, size, destination)
    for script in ("requests", "replies"):
        run(script, None, destination)
    for size in ("XS", "SMALL", "MEDIUM", "LARGE", "XL", 100, 10000, 200000, "XXL"):
        run("scale", size, destination)
