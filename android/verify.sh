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
manifest=$(aapt2 dump xmltree "$file" --file AndroidManifest.xml)
grep -qE ':allowBackup\(.*\)=false' <<<"$manifest"
grep -qE ':usesCleartextTraffic\(.*\)=false' <<<"$manifest"
grep -q ':networkSecurityConfig(' <<<"$manifest"
if grep -qE ':(debuggable|testOnly)\(.*\)=true' <<<"$manifest"; then exit 1; fi
python3 - "$file" <<'PY'
from pathlib import Path
import re
import sys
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
PY
shasum -a 256 "$file"
echo 'Wirechat APK contents and signature verified'
