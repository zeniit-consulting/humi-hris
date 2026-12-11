import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import test from 'node:test';

const portalSource = readFileSync(
    new URL(
        '../../resources/js/pages/portal/attendance-request.tsx',
        import.meta.url,
    ),
    'utf8',
);
const approvalSource = readFileSync(
    new URL(
        '../../resources/js/pages/hris/attendance-approvals/index.tsx',
        import.meta.url,
    ),
    'utf8',
);

test('portal attendance request uses a single form and infers checkout-only requests', () => {
    assert.match(portalSource, /Lupa Absen/);
    assert.match(
        portalSource,
        /!form\.check_in_time && Boolean\(form\.check_out_time\)/,
    );
    assert.match(
        portalSource,
        /request_type: isCheckoutOnly\s*\? 'missing_clock_out'\s*: 'manual_attendance'/,
    );
    assert.doesNotMatch(
        portalSource,
        /value="(?:manual_attendance|missing_clock_out)"/,
    );
    assert.match(portalSource, /htmlFor="forgot-check-in"/);
    assert.match(portalSource, /htmlFor="forgot-check-out"/);
});

test('attendance approval page displays the request category', () => {
    assert.match(
        approvalSource,
        /request_type: 'manual_attendance' \| 'missing_clock_out'/,
    );
    assert.match(approvalSource, /Lupa Absen Pulang/);
});
