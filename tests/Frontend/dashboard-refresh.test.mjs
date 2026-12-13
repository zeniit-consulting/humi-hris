import assert from 'node:assert/strict';
import test from 'node:test';
import { watchDashboardRefresh } from '../../resources/js/lib/dashboard-refresh.ts';

test('dashboard refresh waits for expiry, defers hidden tabs and prevents overlapping requests', () => {
    const originalWindow = globalThis.window;
    const originalDocument = globalThis.document;
    const originalNow = Date.now;
    const start = Date.parse('2026-12-13T08:00:00Z');
    let now = start;
    let timer;
    let delay;
    let listener;
    let calls = 0;
    let complete;
    let cleared = false;
    const doc = {
        visibilityState: 'visible',
        addEventListener: (_event, callback) => {
            listener = callback;
        },
        removeEventListener: (_event, callback) => {
            assert.equal(callback, listener);
            listener = null;
        },
    };
    globalThis.document = doc;
    globalThis.window = {
        setTimeout: (callback, timeout) => {
            timer = callback;
            delay = timeout;
            return 1;
        },
        clearTimeout: () => {
            cleared = true;
        },
    };
    Date.now = () => now;
    try {
        const stop = watchDashboardRefresh(
            '2026-12-13T11:00:00Z',
            (callback) => {
                calls++;
                complete = callback;
            },
        );
        assert.equal(delay, 3 * 60 * 60 * 1000 + 500);
        listener();
        assert.equal(calls, 0);
        now += delay;
        doc.visibilityState = 'hidden';
        timer();
        assert.equal(calls, 0);
        doc.visibilityState = 'visible';
        listener();
        listener();
        assert.equal(calls, 1);
        complete();
        stop();
        assert.equal(cleared, true);
        assert.equal(listener, null);
    } finally {
        globalThis.window = originalWindow;
        globalThis.document = originalDocument;
        Date.now = originalNow;
    }
});
