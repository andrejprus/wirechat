import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import test from 'node:test';
import { compileCatalogue, output } from './build-emoji.mjs';

// The server checks a chosen emoji against this file, so it must follow the picker's data.
test('the emoji catalogue matches the data of the picker', () => {
    assert.ok(compileCatalogue() === readFileSync(output, 'utf8'),
        'resources/emoji/catalog.php differs from the data of emoji-picker-element-data. Run `npm run emoji`.');
});
