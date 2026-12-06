import { describe, expect, it } from 'vitest';
import { calculateCvss, severityFromCvss } from '../../resources/js/lib/cvss';

describe('CVSS 3.1', () => {
    it.each([
        ['CVSS:3.1/AV:N/AC:L/PR:N/UI:N/S:U/C:H/I:H/A:H',9.8],
        ['CVSS:3.1/AV:N/AC:L/PR:N/UI:N/S:U/C:H/I:H/A:N',9.1],
        ['CVSS:3.1/AV:N/AC:L/PR:N/UI:N/S:U/C:N/I:N/A:N',0],
        ['CVSS:3.1/AV:N/AC:L/PR:N/UI:N/S:C/C:H/I:H/A:H',10],
    ])('calculates %s', (vector, expected) => expect(calculateCvss(vector)).toBe(expected));
    it('maps scores to severity', () => expect(severityFromCvss(9.8)).toBe('critical'));
    it('rejects malformed vectors', () => expect(() => calculateCvss('CVSS:3.1/AV:N')).toThrow());
});
