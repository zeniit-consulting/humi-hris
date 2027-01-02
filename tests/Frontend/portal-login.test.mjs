import assert from 'node:assert/strict';
import { readFile } from 'node:fs/promises';
import test from 'node:test';

const source = await readFile(
    new URL('../../resources/js/pages/auth/portal-login.tsx', import.meta.url),
    'utf8',
);

test('portal login exposes employee id and password with forgot-password link', () => {
    assert.match(source, /employee_code/);
    assert.match(source, /password/);
    assert.match(source, /\/portal\/forgot-password/);
    assert.doesNotMatch(source, /InputOTP|OTP Email|send-otp|verify-otp/);
});
