export function gradeForScore(score: number): 'A' | 'B' | 'C' | 'D' | 'F' {
    if (score >= 90) return 'A';
    if (score >= 75) return 'B';
    if (score >= 60) return 'C';
    if (score >= 40) return 'D';
    return 'F';
}

export function securityScore(activeAssets: number, penalties: number): number {
    return Math.max(0, Math.min(100, Math.round(100 - (penalties / Math.max(5, activeAssets)) * 8)));
}
