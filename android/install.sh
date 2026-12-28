#!/usr/bin/env bash
# Installs the APK on the phone connected by cable and lifts the battery limits
# for this app. On Samsung it also adds the app to the list of apps that are
# never put to sleep, which only the screens of Device care can change.
set -euo pipefail
cd "$(dirname "$0")"
. ./environment.sh
app=io.wirechat.mobile

exempt() {
    adb -d shell dumpsys deviceidle whitelist "+$app"
}

adb -d install -r apk/Wirechat.apk
sdk=$(adb -d shell getprop ro.build.version.sdk | tr -d '\r')
adb -d shell cmd appops set "$app" RUN_IN_BACKGROUND allow
if ((sdk >= 28)); then
    adb -d shell cmd appops set "$app" RUN_ANY_IN_BACKGROUND allow
fi

extra=()
status=0
if [[ "$(adb -d shell getprop ro.product.manufacturer | tr -d '\r' | tr '[:upper:]' '[:lower:]')" == samsung ]]; then
    # Device care does not offer an app that Android already exempts, so the
    # exemption is lifted while the list is changed and set again afterwards.
    trap exempt EXIT
    adb -d shell dumpsys deviceidle whitelist "-$app"
    if node - <<'JS'
// Every tap is preceded by a check of the screen. Dumps stay in memory.
const { execFileSync } = require('node:child_process')
const adb = (...args) => execFileSync('adb', ['-d', ...args], { encoding: 'utf8', maxBuffer: 1 << 24 })
const care = 'com.samsung.android.lool'
const id = name => `${care}:id/${name}`
const pause = ms => Atomics.wait(new Int32Array(new SharedArrayBuffer(4)), 0, 0, ms)
const label = 'Wirechat'
const rows = {
    management: ['App power management', 'Управление питанием приложений'],
    never: ["Apps that won't be put to sleep", 'Приложения без спящего режима'],
}

function screen() {
    const window = adb('shell', 'dumpsys', 'window')
    if (!/mDreamingLockscreen=false/.test(window)) throw Error('unlock the phone first')
    if (!new RegExp(`mCurrentFocus=.* ${care}/`).test(window)) return []
    const xml = adb('exec-out', 'uiautomator', 'dump', '/dev/tty')
    return (xml.match(/<node\b[^>]*>/g) ?? []).map(node => {
        const get = key => (node.match(new RegExp(` ${key}="([^"]*)"`)) ?? [])[1] ?? ''
        const [left, top, right, bottom] = get('bounds').match(/\d+/g).map(Number)
        return {
            text: get('text').replaceAll('&apos;', "'").replaceAll('&amp;', '&'),
            id: get('resource-id'), package: get('package'), checked: get('checked') === 'true',
            x: (left + right) >> 1, y: (top + bottom) >> 1, height: bottom - top,
        }
    }).filter(node => node.package === care)
}

// Waits until the wanted thing is on the screen and, with it, two dumps in a
// row are the same, so nothing is still loading or moving under the tap.
function expect(what, find) {
    let previous = ''
    for (let attempt = 0; attempt < 12; attempt++) {
        const nodes = screen()
        const found = find(nodes)
        const current = JSON.stringify(nodes)
        if (found && current === previous) return { nodes, found }
        previous = current
        pause(700)
    }
    throw Error(`unexpected screen instead of ${what}`)
}

const tap = node => adb('shell', 'input', 'tap', String(node.x), String(node.y))
// Slow enough to drag the list without flinging it past rows.
const swipe = (from, to) => adb('shell', 'input', 'swipe', '500', String(from), '500', String(to), '1200')
const titles = nodes => nodes.filter(node => node.id === id('title'))
const row = names => nodes => nodes.find(node => node.id === 'android:id/title' && names.includes(node.text))
const heading = names => nodes => nodes.some(node => names.includes(node.text))
const listed = nodes => heading(rows.never)(nodes) && nodes.find(node => node.id === id('menu_add'))
const filled = nodes => listed(nodes) && (titles(nodes).length || nodes.some(node => node.id === id('empty_text')))
const picker = nodes => nodes.some(node => node.id === id('done_btn')) && titles(nodes).length

function openList() {
    adb('shell', 'am', 'start', '-W', '--activity-clear-task',
        '-a', 'com.samsung.android.sm.ACTION_BATTERY', '-p', care)
    let entry
    for (let page = 0; !entry && page < 4; page++) {
        const { nodes } = expect('the battery screen', list => list.length && list)
        entry = row(rows.management)(nodes)
        if (!entry) swipe(1600, 800)
    }
    if (!entry) throw Error('no app power management on the battery screen')
    tap(expect('the battery screen', row(rows.management)).found)
    tap(expect('app power management', row(rows.never)).found)
    expect('the list of apps that do not sleep', filled)
}

function openPicker() {
    openList()
    tap(expect('the add button', listed).found)
    expect('the app picker', picker)
}

// Reads a whole list, joining the pages where they overlap, and returns how
// many rows carry the label. With `stop` it stays on the first page showing one.
function walk(stop) {
    const all = []
    for (let page = 0; page < 80; page++) {
        const { nodes } = expect('the list', list => list.length && list)
        const shown = titles(nodes)
        const names = shown.map(node => node.text)
        if (stop && names.includes(label)) return 1
        let overlap = Math.min(all.length, names.length)
        while (overlap && all.slice(-overlap).join('\n') !== names.slice(0, overlap).join('\n')) overlap--
        if (all.length && !overlap) throw Error('rows were skipped while scrolling')
        if (overlap === names.length) return all.filter(name => name === label).length
        all.push(...names.slice(overlap))
        if (shown.length < 3) return all.filter(name => name === label).length
        const top = shown[0].y, bottom = shown.at(-1).y
        swipe(bottom, top + Math.round((bottom - top) / 3))
    }
    throw Error('the list does not end')
}

try {
    openList()
    const listedBefore = walk(false)
    openPicker()
    const offered = walk(false)
    // Two apps of the same name cannot be told apart on these screens.
    if (listedBefore + offered > 1) throw Error(`more than one app is called ${label}`)
    if (listedBefore === 1) {
        console.log(`${label} is already in the list`)
    } else {
        if (offered !== 1) throw Error(`${label} is not offered by the picker`)
        openPicker()
        if (walk(true) !== 1) throw Error(`${label} disappeared from the picker`)
        const title = expect(label, nodes => nodes.find(node => node.id === id('title') && node.text === label)).found
        const boxes = nodes => nodes.filter(node => node.id === id('checkbox') && node.height > 40)
        const box = expect('its checkbox', nodes => boxes(nodes).find(node => Math.abs(node.y - title.y) < node.height)).found
        if (box.checked) throw Error('the box was already ticked')
        tap(box)
        const done = expect('one ticked box', nodes => {
            const ticked = boxes(nodes).filter(node => node.checked)
            return ticked.length === 1 && Math.abs(ticked[0].y - box.y) < 5
                && nodes.find(node => node.id === id('done_btn'))
        }).found
        tap(done)
        expect('the list after adding', filled)
        openList()
        if (walk(false) !== 1) throw Error(`${label} is missing from the list after adding`)
        console.log(`Added ${label} to the list`)
    }
} catch (error) {
    console.error(`Samsung list not changed or not confirmed: ${error.message}.`)
    console.error('Add it by hand: Device care > Battery > App power management > Apps that won’t be put to sleep.')
    process.exit(1)
}
JS
    then
        extra=(--ez io.wirechat.mobile.SAMSUNG_LISTED true)
    else
        status=1
    fi
    trap - EXIT
fi
exempt

adb -d shell am start -W -n "$app/.MainActivity" ${extra[@]+"${extra[@]}"} >/dev/null
echo 'Wirechat installed, battery limits of Android lifted'
exit "$status"
