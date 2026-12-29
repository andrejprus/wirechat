// The network security config of an HTTPS build, on stdout: which certificate
// authorities the app accepts for the host during the next year.
//   curl --head -o /dev/null -w '%{certs}' https://host | node pins.mjs https://host
// stdin holds what the server presented over a verified connection.
//
// A locked-out app cannot even update, so nothing that a renewal replaces is
// relied on: not the server's key, and not its intermediate alone.
import { createHash, X509Certificate } from 'node:crypto'
import { readFileSync } from 'node:fs'
import { rootCertificates } from 'node:tls'

// Authorities that hosting panels issue from by themselves. A change from one to
// another must not lock phones out either.
const backups = [
    'Internet Security Research Group',
    'Google Trust Services LLC',
    'The USERTRUST Network',
    'Sectigo Limited',
]
// Let's Encrypt's Root YE and Root YR, which Node does not list yet. Taken from
// https://letsencrypt.org/certs/gen-y/ where ISRG Root X2 and X1 sign them.
const newer = ['sCkq5UWXjg+7mKu9lMhhYF5bGLsy7VI/UNW3tccdR7w=', 'fk6IOKit1ild5647BH06ujSIq5XbCgqlbYl6ANhhi88=']

const host = new URL(process.argv[2]).hostname
const chain = readFileSync(0, 'utf8').match(/-----BEGIN CERTIFICATE-----[\s\S]+?-----END CERTIFICATE-----/g)
if (!chain) throw Error('The server presented no certificates')

const presented = chain.map((pem) => new X509Certificate(pem))
const roots = rootCertificates.map((pem) => new X509Certificate(pem))
const pin = (cert) =>
    createHash('sha256').update(cert.publicKey.export({ type: 'spki', format: 'der' })).digest('base64')
const organization = (cert) => /^O=(.*)$/m.exec(cert.subject)?.[1].replace(/[\\,.]/g, '')

// The server does not have to send its root, and the phone ends the chain at its
// own copy of it: the roots are looked up here.
const anchors = roots.filter((root) =>
    presented.some((cert) => pin(cert) === pin(root) || (cert.checkIssued(root) && cert.verify(root.publicKey))),
)
if (!anchors.length) throw Error('No public root certificate anchors what the server presented')

const trusted = new Set([...backups, ...anchors.map(organization).filter(Boolean)])
for (const name of backups) {
    if (!roots.some((root) => organization(root) === name)) throw Error(`Node lists no root of ${name}`)
}

const pins = new Set([
    ...presented.filter((cert) => cert.ca).map(pin),
    ...anchors.map(pin),
    ...roots.filter((root) => trusted.has(organization(root))).map(pin),
    ...newer,
])
const expires = new Date()
expires.setUTCFullYear(expires.getUTCFullYear() + 1)

process.stdout.write(
    [
        `<?xml version="1.0" encoding="utf-8"?>`,
        `<network-security-config>`,
        `    <base-config cleartextTrafficPermitted="false" />`,
        `    <domain-config cleartextTrafficPermitted="false">`,
        `        <domain includeSubdomains="false">${host}</domain>`,
        `        <pin-set expiration="${expires.toISOString().slice(0, 10)}">`,
        ...[...pins].map((value) => `            <pin digest="SHA-256">${value}</pin>`),
        `        </pin-set>`,
        `    </domain-config>`,
        `</network-security-config>`,
        ``,
    ].join('\n'),
)
