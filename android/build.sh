#!/usr/bin/env bash
set -euo pipefail
cd "$(dirname "$0")"
. ./environment.sh
umask 077
mkdir -p .local apk
checks=()
# Takes the server's public identity key over a verified connection, after the
# server has proven that it signs with it. The app then accepts no other server.
identity() {
    local origin=${1%/} status nonce
    shift
    status=$(curl --silent --show-error --noproxy '*' --max-time 12 "$@" \
        -o .local/identity-key.tmp -w '%{http_code}' "$origin/android/identity/key")
    if [[ $status == 404 ]]; then
        rm -f .local/identity .local/identity-key.tmp
        echo 'WARNING: this server has no identity key. The APK will not check which server it talks to.' >&2
        return
    fi
    nonce=$(openssl rand -hex 32)
    if [[ $status != 200 ]] || ! curl --fail --silent --show-error --noproxy '*' --max-time 12 "$@" \
        -o .local/identity-answer.tmp "$origin/android/identity?nonce=$nonce"; then
        echo 'The server could not prove its identity. Run php artisan android:identity-key there.' >&2
        exit 1
    fi
    node -e '
        const fs = require("node:fs")
        const { createPublicKey, verify } = require("node:crypto")
        const [address, nonce] = process.argv.slice(1)
        const origin = new URL(address).origin
        const { key } = JSON.parse(fs.readFileSync(".local/identity-key.tmp"))
        const { signature } = JSON.parse(fs.readFileSync(".local/identity-answer.tmp"))
        const signed = Buffer.from(`wirechat-server-identity-v1\n${origin}\n${nonce}`)
        const publicKey = createPublicKey({ key: Buffer.from(key, "base64"), format: "der", type: "spki" })
        if (!verify("sha256", signed, publicKey, Buffer.from(signature, "base64"))) {
            throw Error(`The server did not sign for ${origin}. Check its APP_URL.`)
        }
        fs.writeFileSync(".local/identity", `${origin}\n${key}\n`)
    ' "$origin" "$nonce"
    rm .local/identity-key.tmp .local/identity-answer.tmp
}
while (($#)); do
    case "$1" in
        --check) checks=(:app:lintRelease) ;;
        --local)
            ip=${2:?Give the Wirechat computer’s private IPv4 address}
            shift
            node -e '
                const ip = process.argv[1]
                if (require("node:net").isIPv4(ip) && /^(10\.|192\.168\.|172\.(1[6-9]|2[0-9]|3[01])\.)/.test(ip)) process.exit(0)
                throw Error("Expected a private IPv4 address")
            ' "$ip"
            # Capture only the public leaf from a normal, verified TLS connection.
            # Do not import a machine-wide CA, a server key or any Laravel settings.
            mkdir -p .local/res/raw
            curl --fail --silent --show-error --head --noproxy '*' --max-time 12 \
                --resolve "wirechat.test:443:$ip" -o /dev/null -w '%{certs}' https://wirechat.test/login \
                | awk '/-----BEGIN CERTIFICATE-----/{active=1} active {print} /-----END CERTIFICATE-----/{exit}' \
                | openssl x509 -outform PEM > .local/cert.tmp
            mv .local/cert.tmp .local/res/raw/wirechat_tls.pem
            identity https://wirechat.test --resolve "wirechat.test:443:$ip"
            printf '%s\n' "$ip" > .local/server
            # Only for this Mac itself: its mDNS name outlives the address.
            if command -v scutil >/dev/null && ifconfig | grep -qF "inet $ip "; then
                printf '%s.local\n' "$(scutil --get LocalHostName)" > .local/name
            else
                rm -f .local/name
            fi
            ;;
        --server)
            server=${2:?Give the public Wirechat HTTPS origin}
            shift
            node -e '
                const input = process.argv[1]
                const url = new URL(input)
                if (url.protocol !== "https:" || ![url.origin, url.origin + "/"].includes(input)
                    || !/^[a-z0-9.-]+$/.test(url.hostname)) throw Error("Expected a canonical HTTPS origin without path or credentials")
            ' "$server"
            # Pin the keys of every certificate a normal, verified connection presents.
            # No redirects: another host's certificates must not end up in the pins.
            curl --silent --show-error --head --noproxy '*' --max-time 12 \
                -o /dev/null -w '%{certs}' "$server" > .local/certs.tmp
            mkdir -p .local/pins/res/xml
            node -e '
                const fs = require("node:fs")
                const { X509Certificate, createHash } = require("node:crypto")
                const chain = fs.readFileSync(".local/certs.tmp", "utf8")
                    .match(/-----BEGIN CERTIFICATE-----[\s\S]+?-----END CERTIFICATE-----/g)
                if (!chain) throw Error("The server presented no certificates")
                const pins = new Set(chain.map((pem) => createHash("sha256")
                    .update(new X509Certificate(pem).publicKey.export({ type: "spki", format: "der" }))
                    .digest("base64")))
                const expires = new Date()
                expires.setUTCFullYear(expires.getUTCFullYear() + 1)
                fs.writeFileSync(".local/pins.tmp", [
                    `<?xml version="1.0" encoding="utf-8"?>`,
                    `<network-security-config>`,
                    `    <base-config cleartextTrafficPermitted="false" />`,
                    `    <domain-config cleartextTrafficPermitted="false">`,
                    `        <domain includeSubdomains="false">${new URL(process.argv[1]).hostname}</domain>`,
                    `        <pin-set expiration="${expires.toISOString().slice(0, 10)}">`,
                    ...[...pins].map((pin) => `            <pin digest="SHA-256">${pin}</pin>`),
                    `        </pin-set>`,
                    `    </domain-config>`,
                    `</network-security-config>`,
                    ``,
                ].join("\n"))
            ' "$server"
            rm .local/certs.tmp
            identity "$server"
            mv .local/pins.tmp .local/pins/res/xml/network_security_config.xml
            printf '%s\n' "$server" > .local/server
            rm -f .local/name
            ;;
        *) echo "Usage: ./build.sh [--check] [--local IP | --server https://host]" >&2; exit 2 ;;
    esac
    shift
done

package=app/build/outputs/apk/release/app-release-unsigned.apk
assemble() {
    ./gradlew --console=plain :app:assembleRelease ${checks[@]+"${checks[@]}"}
}
published_code() {
    aapt2 dump badging apk/Wirechat.apk | sed -n "s/^package: .*versionCode='\([0-9]*\)'.*/\1/p"
}
# Whether the release build holds the same files as the published APK.
same_content() {
    python3 - "$package" apk/Wirechat.apk <<'PY'
import sys
import zipfile
signatures = {'META-INF/MANIFEST.MF', 'META-INF/WIRECHAT.RSA', 'META-INF/WIRECHAT.SF'}
with zipfile.ZipFile(sys.argv[1]) as built, zipfile.ZipFile(sys.argv[2]) as published:
    names = set(published.namelist()) - signatures
    sys.exit(0 if names == set(built.namelist())
             and all(built.read(name) == published.read(name) for name in names) else 1)
PY
}
assemble
# Installed apps only see a higher version, so changed content never keeps one.
unchanged=
if [[ -f apk/Wirechat.apk ]]; then
    if same_content; then
        unchanged=1
    else
        code=$(published_code)
        version=$(<version)
        if ((10#${version/./} <= code)); then
            code=$((code + 1))
            printf '%d.%02d\n' $((code / 100)) $((code % 100)) > version
            chmod 644 version
            echo "Changed since the published APK: version $(<version)"
            assemble
        fi
    fi
fi
if [[ ! -e .signing/wirechat.p12 ]]; then
    if [[ -e apk/Wirechat.apk || -e .signing/password ]]; then
        echo 'No signing key for the existing installation. Supply the original .signing folder for an update.' >&2
        exit 1
    fi
    mkdir -m 700 -p .signing
    openssl rand -hex 32 > .signing/password
    keytool -genkeypair -storetype PKCS12 -keystore .signing/wirechat.p12 \
        -storepass:file .signing/password -alias wirechat -dname 'CN=Wirechat Android' \
        -keyalg RSA -keysize 3072 -validity 10000 -noprompt
fi
signed=app/build/Wirechat-signed.apk
apksigner sign --ks .signing/wirechat.p12 --ks-key-alias wirechat \
    --ks-pass file:.signing/password --v4-signing-enabled false --out "$signed" "$package"
apksigner verify "$signed"
zipalign -c -P 16 4 "$signed"
chmod 644 "$signed"
# An unchanged release keeps its published file, byte for byte.
if [[ -n $unchanged ]] && apksigner verify apk/Wirechat.apk; then
    rm "$signed"
else
    mv -f "$signed" apk/Wirechat.apk
fi
# What the server offers to installed apps.
printf '{"version":"%s","code":%d,"sha256":"%s","size":%d}\n' "$(<version)" "$(published_code)" \
    "$(shasum -a 256 apk/Wirechat.apk | awk '{print $1}')" "$(wc -c < apk/Wirechat.apk)" > release.json.tmp
chmod 644 release.json.tmp
mv -f release.json.tmp release.json
echo "Created android/apk/Wirechat.apk, version $(<version)"
if ((${#checks[@]})); then
    echo 'Wirechat release checks passed'
fi
