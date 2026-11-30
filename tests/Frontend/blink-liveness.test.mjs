import assert from 'node:assert/strict';
import test from 'node:test';
import {
    eyeAspectRatio,
    createBlinkChallenge,
    advanceBlinkChallenge,
} from '../../resources/js/lib/blink-liveness.ts';

const eye = (ear) => [
    { x: 0, y: 0 },
    { x: 1, y: ear },
    { x: 3, y: ear },
    { x: 4, y: 0 },
    { x: 3, y: -ear },
    { x: 1, y: -ear },
];
const frame = (left, right = left) => ({
    leftEye: eye(left * 2),
    rightEye: eye(right * 2),
});
function calibrated(target = 1) {
    let state = createBlinkChallenge(target, 0);
    for (const t of [0, 125, 250, 375])
        state = advanceBlinkChallenge(state, frame(0.3), t);
    return state;
}

test('EAR uses the six eye points and rejects invalid geometry', () => {
    assert.equal(eyeAspectRatio(eye(0.6)), 0.3);
    assert.equal(eyeAspectRatio([]), null);
    assert.equal(eyeAspectRatio(Array(6).fill({ x: 0, y: 0 })), null);
    assert.equal(eyeAspectRatio(eye(NaN)), null);
});
test('static open or closed eyes never pass', () => {
    for (const ear of [0.3, 0.1]) {
        let state = createBlinkChallenge(1, 0);
        for (let t = 0; t < 15000; t += 125)
            state = advanceBlinkChallenge(state, frame(ear), t);
        assert.notEqual(state.phase, 'passed');
        assert.equal(
            advanceBlinkChallenge(state, frame(ear), 15001).phase,
            'expired',
        );
    }
});
test('requires open, closed, then reopened eyes for each requested blink', () => {
    let state = calibrated(2);
    assert.equal(state.phase, 'challenge');
    state = advanceBlinkChallenge(state, frame(0.1), 500);
    assert.equal(state.blinks, 0);
    state = advanceBlinkChallenge(state, frame(0.3), 625);
    assert.equal(state.blinks, 1);
    assert.notEqual(state.phase, 'passed');
    state = advanceBlinkChallenge(state, frame(0.1), 750);
    state = advanceBlinkChallenge(state, frame(0.3), 875);
    assert.equal(state.phase, 'passed');
});
test('one eye closing and threshold noise are not a blink', () => {
    let state = calibrated();
    for (const [t, left, right] of [
        [500, 0.1, 0.3],
        [625, 0.3, 0.3],
        [750, 0.22, 0.22],
        [875, 0.3, 0.3],
    ]) {
        state = advanceBlinkChallenge(state, frame(left, right), t);
    }
    assert.equal(state.blinks, 0);
});
test('missing faces, invalid points, and frame gaps reset accumulated progress', () => {
    for (const sample of [null, { leftEye: [], rightEye: [] }]) {
        let state = advanceBlinkChallenge(calibrated(), frame(0.1), 500);
        state = advanceBlinkChallenge(state, sample, 625);
        assert.equal(state.phase, 'calibrating');
        assert.equal(state.blinks, 0);
        assert.notEqual(
            advanceBlinkChallenge(state, frame(0.3), 750).phase,
            'passed',
        );
    }
    const state = advanceBlinkChallenge(
        advanceBlinkChallenge(calibrated(), frame(0.1), 500),
        frame(0.3),
        1500,
    );
    assert.equal(state.phase, 'calibrating');
});
test('prolonged eye closure and non-increasing timestamps cannot pass', () => {
    let state = calibrated();
    state = advanceBlinkChallenge(state, frame(0.1), 500);
    state = advanceBlinkChallenge(state, frame(0.1), 1000);
    state = advanceBlinkChallenge(state, frame(0.1), 1500);
    state = advanceBlinkChallenge(state, frame(0.3), 2000);
    assert.equal(state.blinks, 0);
    assert.equal(
        advanceBlinkChallenge(calibrated(), frame(0.1), 375).blinks,
        0,
    );
});
