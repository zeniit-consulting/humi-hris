import assert from 'node:assert/strict';
import test from 'node:test';
import { captureLiveVideoFrame } from '../../resources/js/lib/face-recognition.ts';

test('freezes each decoded video frame once before asynchronous inference', () => {
    const draws = [];
    const canvas = { width: 0, height: 0, getContext: () => ({drawImage: (...args) => draws.push(args)}) };
    const original = globalThis.document;
    globalThis.document = {createElement: () => canvas};
    try {
        const video = { readyState: 2, videoWidth: 640, videoHeight: 480 };
        assert.equal(captureLiveVideoFrame(video), canvas);
        assert.equal(canvas.width, 640);
        assert.equal(canvas.height, 480);
        assert.deepEqual(draws, [[video, 0, 0, 640, 480]]);
        assert.equal(captureLiveVideoFrame({...video,readyState:0}), null);
        assert.equal(captureLiveVideoFrame({...video,videoWidth:0}), null);
        assert.equal(draws.length, 1);
    } finally { globalThis.document = original; }
});
