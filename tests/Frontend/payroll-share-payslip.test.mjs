import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import test from 'node:test';

const source = readFileSync(
    new URL(
        '../../resources/js/pages/hris/payrolls/index.tsx',
        import.meta.url,
    ),
    'utf8',
);

test('payroll page replaces WhatsApp payslip copywriting with Share Payslip via email', () => {
    assert.doesNotMatch(source, /Kirim Payslip WA/);
    assert.doesNotMatch(source, /Kirim WA/);
    assert.match(source, /'Share Payslip'/);
    assert.match(source, /Kirim payslip ke email/);
});
