const values = {
    AV: { N: 0.85, A: 0.62, L: 0.55, P: 0.2 },
    AC: { L: 0.77, H: 0.44 },
    UI: { N: 0.85, R: 0.62 },
    C: { H: 0.56, L: 0.22, N: 0 },
    I: { H: 0.56, L: 0.22, N: 0 },
    A: { H: 0.56, L: 0.22, N: 0 },
} as const;

type Metric = keyof typeof values;

export function calculateCvss(vector: string): number {
    if (!vector.startsWith('CVSS:3.1/')) throw new Error('CVSS 3.1 vektori noto‘g‘ri.');
    const metrics = Object.fromEntries(vector.split('/').slice(1).map((entry) => entry.split(':'))) as Record<Metric | 'PR' | 'S', string>;
    const allowed = { AV: ['N','A','L','P'], AC: ['L','H'], PR: ['N','L','H'], UI: ['N','R'], S: ['U','C'], C: ['H','L','N'], I: ['H','L','N'], A: ['H','L','N'] };
    if (Object.entries(allowed).some(([key, choices]) => !choices.includes(metrics[key as keyof typeof allowed]))) throw new Error('CVSS 3.1 vektori noto‘g‘ri.');
    const pr = metrics.S === 'U' ? { N: 0.85, L: 0.62, H: 0.27 } : { N: 0.85, L: 0.68, H: 0.5 };
    const c = values.C[metrics.C as keyof typeof values.C];
    const i = values.I[metrics.I as keyof typeof values.I];
    const a = values.A[metrics.A as keyof typeof values.A];
    const iss = 1 - (1 - c) * (1 - i) * (1 - a);
    const impact = metrics.S === 'U' ? 6.42 * iss : 7.52 * (iss - 0.029) - 3.25 * (iss - 0.02) ** 15;
    if (impact <= 0) return 0;
    const exploitability = 8.22 * values.AV[metrics.AV as keyof typeof values.AV] * values.AC[metrics.AC as keyof typeof values.AC] * pr[metrics.PR as keyof typeof pr] * values.UI[metrics.UI as keyof typeof values.UI];
    const base = Math.min((metrics.S === 'U' ? 1 : 1.08) * (impact + exploitability), 10);
    const integer = Math.round(base * 100000);
    return integer % 10000 === 0 ? integer / 100000 : (Math.floor(integer / 10000) + 1) / 10;
}

export function severityFromCvss(score: number): 'critical' | 'high' | 'medium' | 'low' | 'info' {
    if (score <= 0) return 'info';
    if (score < 4) return 'low';
    if (score < 7) return 'medium';
    if (score < 9) return 'high';
    return 'critical';
}
