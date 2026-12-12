import assert from 'node:assert/strict';
import test from 'node:test';
import {
    prorateAllowanceRows,
    allowanceRowsToBasis,
    monthlyAllowanceFactor,
} from '../../resources/js/lib/payroll-proration.ts';

test('monthly allowances follow edited days and restore after zero days', () => {
    const basis = [{ name: 'Jabatan', amount: '1000000' }];
    assert.equal(prorateAllowanceRows(basis, 11 / 22)[0].amount, '500000');
    assert.equal(prorateAllowanceRows(basis, 0)[0].amount, '0');
    assert.equal(prorateAllowanceRows(basis, 1)[0].amount, '1000000');
});

test('manual paid amount becomes a stable full-month basis for further day edits', () => {
    const basis = allowanceRowsToBasis(
        [{ name: 'Jabatan', amount: '600000' }],
        0.5,
    );
    assert.equal(prorateAllowanceRows(basis, 1)[0].amount, '1200000');
    assert.equal(prorateAllowanceRows(basis, 0.25)[0].amount, '300000');
});

test('monthly allowance factor excludes alpha and unpaid days without going below zero', () => {
    assert.equal(monthlyAllowanceFactor(1, 3, 22), 19 / 22);
    assert.equal(monthlyAllowanceFactor(0.5, 3, 22), 8 / 22);
    assert.equal(monthlyAllowanceFactor(0, 3, 22), 0);
    assert.equal(monthlyAllowanceFactor(1, 0, 22), 1);
});
