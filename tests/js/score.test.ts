import { expect, it } from 'vitest';
import { gradeForScore, securityScore } from '../../resources/js/lib/score';

it('calculates score with the backend formula', () => {
    expect(securityScore(10,20)).toBe(84);
    expect(securityScore(20,18)).toBe(93);
});

it('maps score to grade', () => {
    expect(gradeForScore(95)).toBe('A');
    expect(gradeForScore(80)).toBe('B');
    expect(gradeForScore(65)).toBe('C');
    expect(gradeForScore(50)).toBe('D');
    expect(gradeForScore(20)).toBe('F');
});
