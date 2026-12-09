import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import test from 'node:test';

import { formatWholeDays } from '../../resources/js/lib/utils.ts';

test('formatWholeDays strips decimals and rounds leave duration to whole integer days', () => {
    assert.equal(formatWholeDays('2.00'), 2);
    assert.equal(formatWholeDays('1.00'), 1);
    assert.equal(formatWholeDays(3), 3);
    assert.equal(formatWholeDays(''), 0);
    assert.equal(formatWholeDays(null), 0);
});

test('leave tables and dialogs format total_days as whole numbers', () => {
    const hrisLeaves = readFileSync(
        new URL('../../resources/js/pages/hris/leaves/index.tsx', import.meta.url),
        'utf8',
    );
    const leaveApprovals = readFileSync(
        new URL(
            '../../resources/js/pages/hris/leave-approvals/index.tsx',
            import.meta.url,
        ),
        'utf8',
    );
    const portalLeaves = readFileSync(
        new URL('../../resources/js/pages/portal/leaves.tsx', import.meta.url),
        'utf8',
    );

    assert.match(hrisLeaves, /formatWholeDays\(row\.total_days\)/);
    assert.match(hrisLeaves, /formatWholeDays\(detailRow\.total_days\)/);
    assert.match(leaveApprovals, /formatWholeDays\(row\.total_days\)/);
    assert.match(portalLeaves, /formatWholeDays\(item\.total_days\)/);
});
