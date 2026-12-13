import assert from 'node:assert/strict';
import test from 'node:test';
import {
    coalescePortalGet,
    clearPortalGets,
} from '../../resources/js/lib/portal-pending-requests.ts';

test('concurrent reads share a request but settled data is never cached', async () => {
    clearPortalGets();
    let calls = 0;
    let finish;
    const fetcher = () => {
        calls++;
        return new Promise((resolve) => {
            finish = resolve;
        });
    };
    const first = coalescePortalGet('summary:employee', fetcher);
    const second = coalescePortalGet('summary:employee', fetcher);
    assert.equal(calls, 1);
    finish({ status: 'present' });
    assert.deepEqual(await first, await second);
    await coalescePortalGet('summary:employee', async () => {
        calls++;
        return { status: 'late' };
    });
    assert.equal(calls, 2);
});

test('failed requests can be retried and separate keys stay separate', async () => {
    clearPortalGets();
    await assert.rejects(
        coalescePortalGet('failed', async () => {
            throw new Error('offline');
        }),
    );
    assert.equal(await coalescePortalGet('failed', async () => 2), 2);
    assert.deepEqual(
        await Promise.all([
            coalescePortalGet('WITA', async () => 8),
            coalescePortalGet('WIB', async () => 7),
        ]),
        [8, 7],
    );
});

test('a mutation invalidates pending reads and old cleanup does not remove newer reads', async () => {
    clearPortalGets();
    let finishOld;
    let finishNew;
    const old = coalescePortalGet(
        'state',
        () =>
            new Promise((resolve) => {
                finishOld = resolve;
            }),
    );
    clearPortalGets();
    const fresh = coalescePortalGet(
        'state',
        () =>
            new Promise((resolve) => {
                finishNew = resolve;
            }),
    );
    finishOld('old');
    await old;
    const sharedFresh = coalescePortalGet('state', async () => 'unexpected');
    finishNew('fresh');
    assert.deepEqual(await Promise.all([fresh, sharedFresh]), [
        'fresh',
        'fresh',
    ]);
});
