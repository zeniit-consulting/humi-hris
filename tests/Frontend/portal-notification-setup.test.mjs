import assert from 'node:assert/strict';
import { Buffer } from 'node:buffer';
import { readFileSync } from 'node:fs';
import test from 'node:test';
import { dirname } from 'node:path';
import { fileURLToPath } from 'node:url';
import { buildSync } from 'esbuild';

const source = readFileSync(
    new URL('../../resources/js/pages/portal/lib.ts', import.meta.url),
    'utf8',
);

const compiled = buildSync({
    stdin: {
        contents: source,
        loader: 'ts',
        resolveDir: dirname(
            fileURLToPath(
                new URL(
                    '../../resources/js/pages/portal/lib.ts',
                    import.meta.url,
                ),
            ),
        ),
    },
    bundle: true,
    write: false,
    alias: {
        '@': fileURLToPath(new URL('../../resources/js', import.meta.url)),
    },
    format: 'esm',
    platform: 'node',
    target: 'es2022',
}).outputFiles[0].text;

const moduleUrl = `data:text/javascript;base64,${Buffer.from(compiled).toString('base64')}`;
const portalLib = await import(moduleUrl);

test('attendance notification setup card is hidden after push notification activation exists', () => {
    assert.equal(portalLib.shouldShowAttendanceNotificationSetup(false), true);
    assert.equal(portalLib.shouldShowAttendanceNotificationSetup(true), false);
});
