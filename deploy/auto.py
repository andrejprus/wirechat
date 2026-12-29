#!/usr/bin/python3
"""Deploys by itself. A git post-commit hook starts this, detached, after every commit:

    deploy/auto.py            with AFTER commits or more since the last deploy: check them and deploy
    deploy/auto.py --status   what it would do now, and why; runs no check, writes and deploys nothing

The last deploy and the address of the site come from the newest DONE line of deploy.log; before there
is one, nothing is ever deployed. A deploy is ./deploy.command, so everything on the hosting is deleted
and uploaded again from this Mac. Before it, HEAD must be on main with nothing half done, the folder
must be the commit, and composer check:sqlite, pint --test, PHPStan and npm run check:views must pass.
Exactly the commit that passed is sent, also when another was made meanwhile.

A site that a failed deploy left down comes first: it is deployed again, with the same commit, without
waiting for new commits or a tidy folder. Each deploy is written down in auto.json before it starts, so
that the next run finds one that a reboot or a kill cut off.

Files in .deploy/, which Git does not see and deploy.py leaves alone:

    auto.pause    made by hand: nothing is done while it is there
    auto.failed   written when deploys went wrong, with the reason: nothing is done until it is removed
    auto.log      what this script did
    auto.json     the last deploy seen, the one that is running, how many have failed in a row since
    auto.lock     one runner at a time

Standard library only, for /usr/bin/python3 -I. Asks nothing, and never reads .env or deploy.command.
"""
from __future__ import annotations

import contextlib
import fcntl
import functools
import importlib.util
import json
import os
import pwd
import re
import signal
import socket
import subprocess
import sys
import tempfile
import time
import traceback
from pathlib import Path
from types import SimpleNamespace
from urllib.parse import urlsplit

sys.dont_write_bytecode = True  # deploy.py is loaded from here: no __pycache__ in the folder

ROOT = Path(__file__).resolve().parent.parent
WORK = ROOT / '.deploy'
LOG = ROOT / 'deploy.log'
PAUSE = WORK / 'auto.pause'
FAILED = WORK / 'auto.failed'
JOURNAL = WORK / 'auto.log'
STATE = WORK / 'auto.json'
LOCK = WORK / 'auto.lock'
DEPLOY_LOCK = WORK / 'lock'  # deploy.py's own, held by every deploy and --check

AFTER = 5            # commits since the last deploy that set off the next one
PATIENCE = 30        # times it waits a minute for the folder to be committed or another deploy to end
MINUTE = 60
ATTEMPTS = 3         # deploys of a site that a failed deploy left down
FAILURES = 3         # failed deploys in a row after which it stops
CHECK_TIMEOUT = 1800
DEPLOY_TIMEOUT = 3 * 3600
JOURNAL_SIZE = 1 << 20

BRANCH = 'refs/heads/main'
HALF_DONE = ('rebase-merge', 'rebase-apply', 'MERGE_HEAD', 'CHERRY_PICK_HEAD', 'REVERT_HEAD', 'BISECT_LOG')
STOPPED = 'Wirechat: automatic deploys stopped'
NOT_MADE = 'Wirechat: automatic deploy not made'

# What deploy.py says at the end of a deploy that worked, as it prints it and as deploy.log holds it.
DONE = re.compile(r'^(?:[\d-]+ [\d:]+ )?[ \t]*DONE: (https://[a-z0-9.-]+) is updated,[^\n]*?'
                  r'\bcommit ([0-9a-f]{7,40})\.', re.M)
# The lines of a deploy that are kept: deploy.py has taken the logins out of them.
TOLD = ('ERROR:', 'WARNING:', 'DONE:', 'Interrupted', 'The site on the hosting is down')


# --- what is kept and told -----------------------------------------------------------------

def clean(text: str) -> str:
    """Nothing that reads like a login gets into the files written here."""
    text = re.sub(r'(\w+://)[^/\s:@]+:[^/\s@]+@', r'\1***@', text)
    text = re.sub(r'(?i)\b([\w-]*(?:password|passwd|secret|token|_key|_user)[\w-]*)([ \t]*[=:][ \t]*)\S+',
                  r'\1\2***', text)
    return re.sub(r'[\w.+-]+@[\w-]+(?:\.[\w-]+)*\.[A-Za-z]{2,}\b', '***', text)


def write(path: Path, text: str, append: bool = False) -> None:
    descriptor = os.open(path, os.O_WRONLY | os.O_CREAT | (os.O_APPEND if append else os.O_TRUNC), 0o600)
    with os.fdopen(descriptor, 'w', encoding='utf-8', errors='replace') as file:
        file.write(text)


def log(text: str) -> None:
    with contextlib.suppress(OSError):
        if JOURNAL.is_file() and JOURNAL.stat().st_size > JOURNAL_SIZE:
            JOURNAL.write_bytes(JOURNAL.read_bytes()[-JOURNAL_SIZE // 4:])
        stamp = time.strftime('%Y-%m-%d %H:%M:%S ')
        write(JOURNAL, ''.join(f'{stamp}{line}\n' for line in clean(text).splitlines()), append=True)


def notify(message: str, title: str) -> None:
    script = 'display notification (item 1 of argv) with title (item 2 of argv)'
    with contextlib.suppress(OSError, subprocess.SubprocessError):
        subprocess.run(['/usr/bin/osascript', '-e', 'on run argv', '-e', script, '-e', 'end run', message, title],
                       stdin=subprocess.DEVNULL, stdout=subprocess.DEVNULL, stderr=subprocess.DEVNULL, timeout=30)


def read_state() -> dict:
    try:
        state = json.loads(STATE.read_text(encoding='utf-8'))
    except (OSError, ValueError):
        return {}
    return state if isinstance(state, dict) else {}


def write_state(**values) -> None:
    new = STATE.with_name('auto.json.new')
    write(new, json.dumps({**read_state(), **values}))
    os.replace(new, STATE)


def pending():
    """The deploy that was started and is not accounted for: its commit, the DONE line that was the
    last one then, and which try of a down site it was."""
    deploying = read_state().get('deploying')
    return deploying if isinstance(deploying, dict) else None


def failures(line: str) -> int:
    """Failed deploys in a row. A deploy that worked, also one by hand, has a new DONE line."""
    state = read_state()
    return state.get('failures', 0) if state.get('since') == line else 0


def last_done(remember: bool = False):
    """(site, commit, line) of the last deploy that worked, or None before the first. deploy.py cuts
    deploy.log down when it grows, so the line seen last is kept as well."""
    text = ''
    with contextlib.suppress(OSError):
        text = LOG.read_text(encoding='utf-8', errors='replace')
    lines = [match[0] for match in DONE.finditer(text)]
    line = lines[-1] if lines else read_state().get('done', '')
    if remember and lines and line != read_state().get('done'):
        write_state(done=line)
    match = DONE.search(line)
    return (match[1], match[2], line) if match else None


def stopped() -> str:
    if FAILED.exists():
        return 'automatic deploys are stopped: read .deploy/auto.failed, fix the cause and remove it'
    if PAUSE.exists():
        return 'paused by .deploy/auto.pause'
    return ''


def stop(reason: str, told: list) -> None:
    """Writes .deploy/auto.failed, which ends all automatic runs until someone removes it. Told in a
    notification also when the file cannot be written."""
    done = last_done()
    commit = 'unknown'
    with contextlib.suppress(OSError, subprocess.SubprocessError):
        commit = head()[:8]
    text = '\n'.join([
        f'Automatic deploys stopped on {time.strftime("%Y-%m-%d %H:%M")}: {reason}.',
        f'Site: {done[0] if done else "unknown"}',
        f'Commit in the folder: {commit}. Last deploy that worked: {done[1] if done else "unknown"}.',
        '',
        'What the last deploy said:',
        *told,
        '',
        'Read deploy.log, fix the cause (the deploy code included), commit the fix and remove this file.',
    ])
    try:
        write(FAILED, clean(text) + '\n')
    except OSError:
        reason += '; .deploy/auto.failed could not be written'
    else:
        # Removing the file gives three new tries.
        with contextlib.suppress(OSError):
            write_state(deploying=None, **({'failures': 0, 'since': done[2]} if done else {}))
    log(f'Stopped: {reason}.')
    notify(reason, STOPPED)


# --- Git, deploy.py and other programs ------------------------------------------------------

def clean_environment() -> None:
    """The same surroundings whoever committed: a hook may run in a bare shell, or in one that carries
    GIT_INDEX_FILE, DEPLOY_ or APP_ settings of its own."""
    account = pwd.getpwuid(os.getuid())
    home = os.environ.get('HOME') or account.pw_dir
    nodes = sorted(Path(home, 'Library', 'Application Support', 'envkit').glob('services/nodejs/*/bin'),
                   key=lambda path: [int(number) for number in re.findall(r'\d+', path.parent.name)], reverse=True)
    path = [*map(str, nodes[:1]), f'{home}/brew/bin', '/opt/homebrew/bin', '/usr/local/bin',
            '/usr/bin', '/bin', '/usr/sbin', '/sbin']
    os.environ.clear()
    os.environ.update(HOME=home, USER=account.pw_name, LOGNAME=account.pw_name, LANG='en_US.UTF-8',
                      PATH=os.pathsep.join(path), TMPDIR=f'{WORK}/tmp/', npm_config_update_notifier='false')


def git(*arguments: str) -> str:
    done = subprocess.run(['/usr/bin/git', '--no-optional-locks', *arguments], cwd=str(ROOT), check=True,
                          stdin=subprocess.DEVNULL, stdout=subprocess.PIPE, stderr=subprocess.PIPE, timeout=120)
    return done.stdout.decode('utf-8', 'replace')


def head() -> str:
    return git('rev-parse', 'HEAD').strip()


def commits_since(commit: str):
    try:
        return int(git('rev-list', '--count', f'{commit}..HEAD'))
    except (subprocess.CalledProcessError, ValueError):
        return None


@functools.lru_cache(maxsize=None)
def deploy_py():
    """deploy.py, for what both need: the programs, the files a deploy sends and writes itself and how a
    page is asked."""
    spec = importlib.util.spec_from_file_location('wirechat_deploy', ROOT / 'deploy' / 'deploy.py')
    module = importlib.util.module_from_spec(spec)
    spec.loader.exec_module(module)
    return module


def unsettled() -> str:
    """Why HEAD is nothing to send: only main, with no merge or rebase half done."""
    try:
        branch = git('symbolic-ref', '-q', 'HEAD').strip()
    except subprocess.CalledProcessError:
        branch = ''
    if branch != BRANCH:
        return 'HEAD is not on the main branch'
    folder = Path(git('rev-parse', '--absolute-git-dir').strip())
    if any((folder / name).exists() for name in HALF_DONE):
        return 'a merge, rebase or the like is not finished'
    return ''


def modified() -> list:
    """What makes the folder another than the commit: tracked files that differ from it, but for those
    a deploy writes itself, and files Git does not know yet where the server's code lies, as the checks
    see them and they are not sent."""
    script = deploy_py()
    entries = iter(git('status', '--porcelain=v1', '-z', '--untracked-files=all').split('\0'))
    changed = []
    for entry in entries:
        if not entry:
            continue
        kind, path = entry[:2], entry[3:]
        if 'R' in kind or 'C' in kind:
            next(entries, None)  # the name it had before
        if kind != '??' or script.shipped(path):
            changed.append(path)
    return [path for path in changed if path not in script.BUILT_BY_DEPLOY]


def captured(command: list, env: dict, timeout: int) -> tuple:
    """(exit code, output) of a program that gets no input. The output goes through a file without a
    name: a daemon that a build leaves behind cannot hold this up."""
    with tempfile.TemporaryFile(dir=WORK / 'tmp') as output:
        try:
            process = subprocess.Popen([str(part) for part in command], cwd=str(ROOT), env=env,
                                       stdin=subprocess.DEVNULL, stdout=output, stderr=subprocess.STDOUT,
                                       start_new_session=True)
        except OSError as error:
            return 127, f'{type(error).__name__}: {command[0]}'
        try:
            code = process.wait(timeout=timeout)
        except subprocess.TimeoutExpired:
            code = 124
            # SIGTERM first: deploy.py then ends in order.
            for number in (signal.SIGTERM, signal.SIGKILL):
                with contextlib.suppress(OSError):
                    os.killpg(process.pid, number)
                with contextlib.suppress(subprocess.TimeoutExpired):
                    process.wait(timeout=300)
                    break
        output.seek(0)
        return code, output.read().decode('utf-8', 'replace')


def checks() -> bool:
    script = deploy_py()
    try:
        script.find_tools()
    except script.Stop as problem:
        log(f'The checks cannot run. {problem}')
        return False
    php, node = script.TOOLS['php'], script.TOOLS['node']
    commands = (
        ('composer check:sqlite', [*script.composer_command(), 'check:sqlite']),
        ('pint --test', [php, 'vendor/bin/pint', '--test']),
        ('phpstan', [php, 'vendor/bin/phpstan', 'analyse', '--memory-limit=2G', '--no-progress']),
        ('npm run check:views', [node, Path(node).parent / 'npm', 'run', 'check:views']),
    )
    for name, command in commands:
        code, output = captured(command, script.child_env(), CHECK_TIMEOUT)
        if code:
            log('\n'.join([f'Failed: {name} (exit code {code})', *output.splitlines()[-40:]]))
            return False
    return True


def run_deploy(before: str, commit: str) -> SimpleNamespace:
    """Runs ./deploy.command, which sends this commit and no other (WC_AUTO_COMMIT, see deploy.py). It
    worked only if it said DONE, or deploy.log has a new DONE line."""
    code, output = captured([ROOT / 'deploy.command'], {**os.environ, 'WC_AUTO_COMMIT': commit}, DEPLOY_TIMEOUT)
    told = [line for line in output.splitlines() if line.startswith(TOLD)]
    refused = 'a deploy is already running' in output
    ok = not refused and bool(DONE.search(output) or (last_done() or ('', '', before))[2] != before)
    return SimpleNamespace(ok=ok, refused=refused, code=code, told=told,
                           exposed=any('files of the application answer' in said for said in told))


def online(site: str) -> bool:
    """Whether this Mac reaches the site's server, or that of the repository: without a network every
    deploy fails, and the site only looks down."""
    for host in (urlsplit(site).hostname, 'github.com'):
        with contextlib.suppress(OSError):
            socket.create_connection((host, 443), timeout=15).close()
            return True
    return False


def site_up(site: str) -> bool:
    """Whether /login answers 200, asked for half a minute before the site is believed down."""
    for attempt in range(4):
        with contextlib.suppress(Exception):
            if deploy_py().fetch(f'{site}/login', timeout=30).status == 200:
                return True
        if attempt < 3:
            time.sleep(10)
    return False


# --- the run -------------------------------------------------------------------------------

def attend() -> str:
    """One round: from the commits as they are until there is nothing left to do. Returns the HEAD it
    looked at last, so that a later one gets a round of its own."""
    patience = PATIENCE
    commit = head()
    checked = ''     # the commit that passed the checks
    target = ''      # the commit that is sent, and sent again while the site is down
    attempts = 0     # deploys that failed and left the site down
    told: list = []  # what the last of them said

    def leave(why: str) -> None:
        """Nothing more can be done now. That is never left unsaid, least of all with the site down."""
        if attempts:
            stop(f'the site is down and {why}', told)
            return
        said = why[0].upper() + why[1:]
        log(f'{said}: waiting for the next commit.')
        notify(f'{said}.', NOT_MADE)

    def wait(why: str) -> bool:
        nonlocal patience
        if not patience:
            leave(f'gave up after waiting {PATIENCE} times: {why}')
            return False
        if patience == PATIENCE:
            log(f'Waiting: {why}.')
        patience -= 1
        time.sleep(MINUTE)
        return True

    def mark(line: str, tries: int) -> None:
        """Before a deploy: whatever ends this runner, the next one knows of it. No mark, no deploy."""
        write_state(deploying={'commit': target, 'since': line, 'tries': tries})

    while True:
        reason = stopped()
        if reason:
            log(f'Nothing done: {reason}.' + (' The site is down.' if attempts else ''))
            return commit
        done = last_done(remember=True)
        if not done:
            log('Nothing done: deploy.log has no deploy that worked yet. Run deploy.command once by hand.')
            return commit
        site, last, line = done
        commit = head()

        unfinished = pending()
        if unfinished and unfinished.get('since') != line:
            # A deploy has worked since, by hand perhaps.
            write_state(deploying=None)
            unfinished, attempts = None, 0
        if unfinished and not attempts:
            # A runner ended while its deploy ran: a reboot, a kill. The deploy itself may live on.
            waiting = 'its deploy is still running' if held(DEPLOY_LOCK) else \
                '' if online(site) else 'this Mac has no network'
            if waiting:
                if wait(waiting):
                    continue
                return commit
            in_a_row = failures(line) + 1
            write_state(failures=in_a_row, since=line)
            told = [f'The runner ended in the middle of a deploy of {str(unfinished.get("commit"))[:8]}.']
            log(told[0])
            if site_up(site):
                if in_a_row >= FAILURES:
                    stop(f'{in_a_row} deploys failed in a row', told)
                    return commit
                write_state(deploying=None)
                continue
            attempts, target = unfinished.get('tries', 1), unfinished.get('commit', commit)
            if attempts >= ATTEMPTS:
                stop(f'the site does not answer /login with 200 after {attempts} deploys', told)
                return commit
            log('The site does not answer /login with 200: deploying it again.')
            continue

        if attempts:
            # The site is down: no number of commits and no check holds this back, as what passed before is
            # sent again. Only deploy.py, which runs as it lies in the folder, has to be committed.
            changed = [name for name in modified() if name == 'deploy/deploy.py']
        else:
            count = commits_since(last)
            if count is None:
                reason = f'commit {last} of the last deploy is not in this repository'
                log(f'Nothing done: {reason}.')
                notify(f'Nothing is deployed: {reason}.', NOT_MADE)
                return commit
            if count < AFTER:
                log(f'{count} of {AFTER} commits since the last deploy ({last}): nothing to do.')
                return commit
            reason = unsettled()
            if reason:
                if wait(reason):
                    continue
                return commit
            target = commit
            changed = modified()
        if changed:
            if wait('files differ from the commit: ' + ', '.join(changed[:8])):
                continue
            return commit
        if not attempts and commit != checked:
            log(f'{count} commits since {last}: checking {commit[:8]}.')
            passed = checks()
            if head() != commit or modified():
                # What was checked is not what lies in the folder now.
                if not patience:
                    leave('the folder kept changing under the checks')
                    return commit
                patience -= 1
                continue
            if not passed:
                leave(f'a check failed for {commit[:8]}')
                return commit
            checked = commit
        if stopped():
            continue
        if not online(site):
            if wait('this Mac has no network'):
                continue
            return commit
        if attempts and site_up(site):
            # Back by itself or by hand: nothing is wiped for it now.
            write_state(deploying=None)
            attempts = 0
            if failures(line) >= FAILURES:
                stop(f'{failures(line)} deploys failed in a row', told)
                return commit
            log('The site answers again.')
            if head() == target:
                return commit
            continue
        latest = last_done()
        if latest and latest[2] != line:
            continue  # a deploy by hand ended while this one was being made ready

        mark(line, attempts + 1)
        log(f'Deploying {target[:8]}.')
        result = run_deploy(line, target)
        if result.told:
            log('\n'.join(result.told))
        if result.refused:
            if attempts:
                mark(line, attempts)
            else:
                write_state(deploying=None)
            if wait('another deploy, or deploy.command --check, is running'):
                continue
            return commit
        if result.ok:
            log('Deployed.')
            write_state(deploying=None)
            patience, attempts = PATIENCE, 0
            done = last_done(remember=True)
            if not done or done[2] == line:
                stop('a deploy worked but deploy.log does not show it, so every commit would deploy again',
                     result.told)
                return commit
            continue

        in_a_row = failures(line) + 1
        write_state(failures=in_a_row, since=line)
        attempts += 1
        told = [said for said in result.told if not said.startswith('WARNING:')] \
            or [f'deploy.command ended with exit code {result.code} and no DONE line.']
        log(f'The deploy failed ({in_a_row} in a row).')
        if result.exposed:
            stop('files of the application answer the public', told)
            return commit
        if not site_up(site):
            if attempts < ATTEMPTS:
                log('The site does not answer /login with 200: deploying again in a minute.')
                time.sleep(MINUTE)
                continue
            stop(f'the site does not answer /login with 200 after {attempts} deploys', told)
            return commit
        write_state(deploying=None)
        attempts = 0
        if in_a_row >= FAILURES:
            stop(f'{in_a_row} deploys failed in a row', told)
            return commit
        if head() == target:
            log('The site answers: waiting for the next commit.')
            return commit


def broke_off(error: Exception) -> None:
    log(traceback.format_exc())
    name = type(error).__name__
    if pending() and not FAILED.exists():
        stop(f'the runner broke off during a deploy ({name}): look whether the site answers', [])
    else:
        notify(f'The runner broke off ({name}): see .deploy/auto.log.', NOT_MADE)


def held(path: Path) -> bool:
    """Whether a runner holds its lock. Asked without writing anything."""
    try:
        with open(path) as file:
            fcntl.flock(file, fcntl.LOCK_EX | fcntl.LOCK_NB)
    except BlockingIOError:
        return True
    except OSError:
        return False
    return False


def status() -> None:
    done = last_done()
    if done:
        print(f'Last deploy that worked: commit {done[1]} to {done[0]}.')
    unfinished = pending()
    if unfinished and done and unfinished.get('since') == done[2]:
        print(f'A deploy of {str(unfinished.get("commit"))[:8]} is not accounted for: it is running, or its '
              'runner ended in the middle of it and the next one looks whether the site answers.')
    count = commits_since(done[1]) if done else None
    if FAILED.exists():
        print('Would do nothing: automatic deploys are stopped. .deploy/auto.failed says:')
        print(FAILED.read_text(encoding='utf-8', errors='replace').rstrip())
    elif PAUSE.exists():
        print('Would do nothing: paused by .deploy/auto.pause.')
    elif not done:
        print('Would do nothing: deploy.log has no deploy that worked yet. Run deploy.command once by hand.')
    elif count is None:
        print('Would do nothing: the commit of the last deploy is not in this repository.')
    elif count < AFTER:
        print(f'Would do nothing: {count} of {AFTER} commits since then.')
    else:
        reason = unsettled()
        changed = modified()
        if changed and not reason:
            reason = f'files differ from the commit: {", ".join(changed)}'
        if reason:
            print(f'Would wait: {count} commits since then, but {reason}. It looks again every minute and gives up '
                  f'after {PATIENCE}.')
        else:
            print(f'Would check {head()[:8]} and deploy it: {count} commits since then. A deploy or --check '
                  'that is running would be waited for.')
    if done and failures(done[2]):
        print(f'Deploys failed in a row since: {failures(done[2])} of {FAILURES}.')
    if held(LOCK):
        print('A runner is at work now: see .deploy/auto.log.')


def main(arguments: list) -> int:
    if arguments not in ([], ['--status']):
        print('Run it without arguments or with --status.')
        return 2
    clean_environment()
    if arguments:
        status()
        return 0
    # Away from the terminal and the process group of the commit.
    with contextlib.suppress(OSError):
        os.setsid()
    WORK.mkdir(mode=0o700, exist_ok=True)
    (WORK / 'tmp').mkdir(exist_ok=True)
    try:
        while True:
            with open(LOCK, 'a') as lock:
                try:
                    fcntl.flock(lock, fcntl.LOCK_EX | fcntl.LOCK_NB)
                except BlockingIOError:
                    return 0  # the runner at work looks at HEAD again before it ends
                seen = attend()
            # A commit made meanwhile found the lock taken: it is looked at now.
            if head() == seen:
                return 0
    except Exception as error:
        broke_off(error)
        return 1


if __name__ == '__main__':
    sys.exit(main(sys.argv[1:]))
