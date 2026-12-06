import { expect, it } from 'vitest';
import { formatRelativeUz, formatUzDate } from '../../resources/js/lib/format';

it('formats Uzbek weekday and month names', () => {
    expect(formatUzDate(new Date(2026,11,6))).toBe('6-dekabr, yakshanba');
});

it('formats time left and overdue dates', () => {
    const now = new Date(2026,11,6,12);
    expect(formatRelativeUz(new Date(2026,11,9,12),now)).toBe('3 kun qoldi');
    expect(formatRelativeUz(new Date(2026,11,4,12),now)).toBe('2 kun kechikdi');
    expect(formatRelativeUz(new Date(2026,11,6,10),now)).toBe('2 soat oldin');
});
