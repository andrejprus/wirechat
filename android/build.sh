#!/usr/bin/env bash
set -euo pipefail
cd "$(dirname "$0")"
. ./environment.sh
umask 077
mkdir -p .local apk
checks=()
while (($#)); do
    case "$1" in
        --check) checks=(:app:test :app:lintRelease) ;;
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
            printf '%s\n' "$ip" > .local/server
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
            mv .local/pins.tmp .local/pins/res/xml/network_security_config.xml
            printf '%s\n' "$server" > .local/server
            ;;
        *) echo "Usage: ./build.sh [--check] [--local IP | --server https://host]" >&2; exit 2 ;;
    esac
    shift
done

./gradlew --console=plain :app:assembleRelease ${checks[@]+"${checks[@]}"}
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
package=app/build/outputs/apk/release/app-release-unsigned.apk
signed=app/build/Wirechat-signed.apk
apksigner sign --ks .signing/wirechat.p12 --ks-key-alias wirechat \
    --ks-pass file:.signing/password --v4-signing-enabled false --out "$signed" "$package"
apksigner verify "$signed"
zipalign -c -P 16 4 "$signed"
chmod 644 "$signed"
mv -f "$signed" apk/Wirechat.apk
echo 'Created android/apk/Wirechat.apk'
if ((${#checks[@]})); then
    echo 'Wirechat release checks passed'
fi
