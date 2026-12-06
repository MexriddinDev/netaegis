export const ease = { out: [0.16, 1, 0.3, 1], inOut: [0.65, 0, 0.35, 1] } as const;
export const dur = { fast: 0.12, base: 0.2, slow: 0.36 } as const;
export const spring = {
    snappy: { type: 'spring', stiffness: 420, damping: 34 },
    soft: { type: 'spring', stiffness: 260, damping: 28 },
    pop: { type: 'spring', stiffness: 520, damping: 22 },
} as const;
