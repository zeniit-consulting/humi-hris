export type EyePoint = { x: number; y: number };
export type EyeFrame = { leftEye: EyePoint[]; rightEye: EyePoint[] };
export type BlinkChallenge = {
    phase: 'calibrating' | 'challenge' | 'passed' | 'expired';
    target: number;
    blinks: number;
    startedAt: number;
    lastFrameAt: number | null;
    baseline: number[];
    closedAt: number | null;
};

// Soukupová & Čech (2016): (|p2-p6| + |p3-p5|) / (2 |p1-p4|).
export function eyeAspectRatio(points: EyePoint[]): number | null {
    if (
        points.length !== 6 ||
        points.some((p) => !Number.isFinite(p.x) || !Number.isFinite(p.y))
    )
        return null;
    const distance = (a: EyePoint, b: EyePoint) =>
        Math.hypot(a.x - b.x, a.y - b.y);
    const width = distance(points[0], points[3]);
    if (width < 1) return null;
    return (
        (distance(points[1], points[5]) + distance(points[2], points[4])) /
        (2 * width)
    );
}

export function createBlinkChallenge(
    target: number,
    startedAt: number,
): BlinkChallenge {
    return {
        phase: 'calibrating',
        target: Math.max(1, Math.min(3, Math.round(target))),
        blinks: 0,
        startedAt,
        lastFrameAt: null,
        baseline: [],
        closedAt: null,
    };
}

export function advanceBlinkChallenge(
    previous: BlinkChallenge,
    frame: EyeFrame | null,
    now: number,
): BlinkChallenge {
    if (now - previous.startedAt >= 15000 || previous.phase === 'expired')
        return { ...previous, phase: 'expired' };
    if (previous.lastFrameAt !== null && now <= previous.lastFrameAt)
        return previous;
    const left = frame ? eyeAspectRatio(frame.leftEye) : null;
    const right = frame ? eyeAspectRatio(frame.rightEye) : null;
    if (
        left === null ||
        right === null ||
        (previous.lastFrameAt !== null && now - previous.lastFrameAt > 750)
    ) {
        return {
            ...createBlinkChallenge(previous.target, previous.startedAt),
            lastFrameAt: now,
        };
    }
    const state = { ...previous, lastFrameAt: now };
    if (state.phase === 'passed') return state;
    if (state.phase === 'calibrating') {
        state.baseline =
            left >= 0.22 && right >= 0.22
                ? [...state.baseline, (left + right) / 2]
                : [];
        if (state.baseline.length >= 4) state.phase = 'challenge';
        return state;
    }
    const baseline =
        state.baseline.reduce((sum, value) => sum + value, 0) /
        state.baseline.length;
    const closedThreshold = Math.min(0.2, baseline * 0.65);
    const openThreshold = baseline * 0.85;
    if (left <= closedThreshold && right <= closedThreshold) {
        state.closedAt ??= now;
    } else if (left >= openThreshold && right >= openThreshold) {
        if (
            state.closedAt !== null &&
            now - state.closedAt >= 60 &&
            now - state.closedAt <= 1200
        ) {
            state.blinks++;
            if (state.blinks >= state.target) state.phase = 'passed';
        }
        state.closedAt = null;
    }
    return state;
}
