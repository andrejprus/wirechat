#!/usr/bin/env bash
set -euo pipefail
cd "$(dirname "$0")"
. ./environment.sh
file=apk/Wirechat.apk
[[ $(find apk -type f | wc -l) -eq 1 && -s "$file" && ! -L "$file" ]]
zipalign -c -P 16 4 "$file"
signing=$(apksigner verify --verbose --print-certs "$file")
grep -qF 'Verified using v2 scheme (APK Signature Scheme v2): true' <<<"$signing"
grep -qF 'Verified using v3 scheme (APK Signature Scheme v3): true' <<<"$signing"
grep -qx 'Number of signers: 1' <<<"$signing"
if [[ -f .signing/wirechat.p12 ]]; then
    fingerprint=$(keytool -exportcert -alias wirechat -keystore .signing/wirechat.p12 \
        -storepass:file .signing/password | shasum -a 256 | awk '{print $1}')
    grep -qxF "Signer #1 certificate SHA-256 digest: $fingerprint" <<<"$signing"
fi
details=$(aapt2 dump badging "$file")
grep -qF "package: name='io.wirechat.mobile'" <<<"$details"
grep -qF "launchable-activity: name='io.wirechat.mobile.MainActivity'" <<<"$details"
grep -qxF "minSdkVersion:'26'" <<<"$details"
grep -qxF "targetSdkVersion:'37'" <<<"$details"
version=$(<version)
grep -qF "versionCode='$((10#${version/./}))' versionName='$version'" <<<"$details"
python3 - "$file" "$version" <<'PY'
import hashlib
import json
from pathlib import Path
import sys
apk = Path(sys.argv[1]).read_bytes()
expected = {'version': sys.argv[2], 'code': int(sys.argv[2].replace('.', '')),
            'sha256': hashlib.sha256(apk).hexdigest(), 'size': len(apk)}
if json.loads(Path('release.json').read_text()) != expected:
    raise SystemExit('release.json does not describe this APK')
PY
manifest=$(aapt2 dump xmltree "$file" --file AndroidManifest.xml)
grep -qE ':allowBackup\(.*\)=false' <<<"$manifest"
grep -qE ':usesCleartextTraffic\(.*\)=false' <<<"$manifest"
grep -q ':networkSecurityConfig(' <<<"$manifest"
if grep -qE ':(debuggable|testOnly)\(.*\)=true' <<<"$manifest"; then exit 1; fi
python3 - "$file" <<'PY'
from pathlib import Path
import re
import subprocess
import sys
from urllib.parse import urlsplit
import zipfile

def require(condition, message):
    if not condition:
        raise SystemExit(message)

unsigned = Path('app/build/outputs/apk/release/app-release-unsigned.apk')
with zipfile.ZipFile(sys.argv[1]) as apk:
    names = set(apk.namelist())
    require(len(names) == len(apk.namelist()), 'Duplicate archive entry')
    require({'AndroidManifest.xml', 'classes.dex', 'resources.arsc'} <= names, 'Missing APK payload')
    if unsigned.exists():
        with zipfile.ZipFile(unsigned) as output:
            signatures = {'META-INF/MANIFEST.MF', 'META-INF/WIRECHAT.RSA', 'META-INF/WIRECHAT.SF'}
            require(names - signatures == set(output.namelist()), 'Unexpected package contents')
            for name in output.namelist():
                require(output.read(name) == apk.read(name), 'Payload differs from the release build')
    assets = {'assets/login.js', 'assets/downloads.js'}
    require({n for n in names if n.startswith('assets/')} == assets, 'Unexpected WebView asset')
    for name in assets:
        require(apk.read(name) == Path('app/src/main', name).read_bytes(), 'WebView asset is stale')
    for name in names:
        require(not re.search(r'(^|/)(\.env|\.signing|credentials|password)|\.(php|key|p12|jks|keystore|sqlite|db)$', name, re.I),
                'Unexpected private file')
        require(not re.search(rb'-----BEGIN [A-Z ]*PRIVATE KEY-----|APP_KEY=base64:|DB_PASSWORD=', apk.read(name)),
                'Unexpected private material')
    certs = [n for n in names if n.endswith('.pem')]
    server = Path('.local/server')
    if server.exists():
        lan = re.fullmatch(r'[0-9.]+', server.read_text().strip()) is not None
        require(len(certs) == int(lan), 'Certificate count does not match server profile')
        if lan:
            require(apk.read(certs[0]) == Path('.local/res/raw/wirechat_tls.pem').read_bytes(),
                    'Wrong public server certificate')
    for path in certs:
        require(apk.read(path).count(b'-----BEGIN CERTIFICATE-----') == 1, 'Expected one public leaf')

# The network security config as Android will read it from this APK.
def aapt2(*command):
    return subprocess.run(['aapt2', 'dump', *command], check=True, capture_output=True, text=True).stdout

compiled = re.search(r'xml/network_security_config\s+\(\) \(file\) (\S+)', aapt2('resources', sys.argv[1]))
require(compiled, 'Missing network security config')
config = aapt2('xmltree', sys.argv[1], '--file', compiled[1])
require('E: base-config' in config and not re.search(r'cleartextTrafficPermitted="?true', config),
        'Cleartext traffic is not switched off')
require(not re.search(r'src="?user\b', config), 'User certificate authorities are trusted')
require('overridePins' not in config and 'debug-overrides' not in config, 'Pins can be overridden')
origin = server.read_text().strip() if server.exists() else ''
if origin.startswith('https://'):
    def pinned(tree):
        return (re.findall(r"E: domain [^\n]*\n[^\n]*\n\s*T: '([^']+)'", tree),
                sorted(re.findall(r"E: pin \([^\n]*\n[^\n]*\n\s*T: '([^']+)'", tree)))

    generated = Path('.local/pins/res/xml/network_security_config.xml').read_text()
    host, pins = pinned(config)
    require(host == [urlsplit(origin).hostname] and pins, 'The HTTPS origin is not pinned')
    require(pins == sorted(re.findall(r'<pin digest="SHA-256">([^<]+)</pin>', generated))
            and re.search(r'expiration="?\d{4}-\d\d-\d\d', config), 'Stale certificate pins')

# A profile with an identity key ships that key. Private keys are refused above.
identity = Path('.local/identity')
if identity.is_file():
    key = identity.read_text().split()[1].encode()
    with zipfile.ZipFile(sys.argv[1]) as apk:
        require(any(key in apk.read(name) for name in apk.namelist() if name.endswith('.dex')),
                'The server identity key is not in the APK')
PY
shasum -a 256 "$file"
echo 'Wirechat APK contents and signature verified'
