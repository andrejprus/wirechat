/* Punycode (RFC 3492) back to letters. Browsers only give the ASCII form of a host. */

function decode(input: string): string | null {
    const output: number[] = [];
    const basic = input.lastIndexOf('-');
    for (let i = 0; i < basic; i++) output.push(input.charCodeAt(i));

    let code = 128;
    let index = 0;
    let bias = 72;
    for (let at = basic > 0 ? basic + 1 : 0; at < input.length;) {
        const start = index;
        let weight = 1;
        for (let k = 36; ; k += 36) {
            const char = input.charCodeAt(at++);
            const digit = char >= 48 && char <= 57 ? char - 22 : char >= 97 && char <= 122 ? char - 97 : 36;
            if (digit >= 36) return null;
            index += digit * weight;
            const threshold = k <= bias ? 1 : k >= bias + 26 ? 26 : k - bias;
            if (digit < threshold) break;
            weight *= 36 - threshold;
        }

        const length = output.length + 1;
        let delta = Math.floor((index - start) / (start === 0 ? 700 : 2));
        delta += Math.floor(delta / length);
        let k = 0;
        for (; delta > 455; k += 36) delta = Math.floor(delta / 35);
        bias = k + Math.floor(36 * delta / (delta + 38));

        code += Math.floor(index / length);
        index %= length;
        if (code > 0x10FFFF) return null;
        output.splice(index++, 0, code);
    }

    return String.fromCodePoint(...output);
}

/** A label that does not decode stays as it was. */
export function unicodeHost(host: string) {
    return host.split('.')
        .map(label => (label.startsWith('xn--') ? decode(label.slice(4)) : null) ?? label)
        .join('.');
}
