import { useEffect, useState } from 'react';
import { GradeBadge } from '@/components/ui/GradeBadge';
import { uz } from '@/locales/uz';

interface ScoreRingProps {
    score: number | null;
    grade?: string;
    label?: string;
    size?: number;
}

const gradeColor: Record<string, string> = {
    A: 'var(--grade-a)', B: 'var(--grade-b)', C: 'var(--grade-c)', D: 'var(--grade-d)', F: 'var(--grade-f)',
};

export function ScoreRing({ score, grade = '—', label = uz.dashboard.score, size = 240 }: ScoreRingProps) {
    const [shown, setShown] = useState(0);
    const safeScore = score === null ? 0 : Math.max(0, Math.min(100, score));
    useEffect(() => {
        if (score === null || window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
            setShown(safeScore);
            return;
        }
        const start = performance.now();
        let frame = 0;
        const tick = (now: number) => {
            const progress = Math.min(1, (now - start) / 1100);
            setShown(Math.round(safeScore * (1 - Math.pow(1 - progress, 3))));
            if (progress < 1) frame = requestAnimationFrame(tick);
        };
        frame = requestAnimationFrame(tick);
        return () => cancelAnimationFrame(frame);
    }, [safeScore, score]);

    const radius = 96;
    const circumference = 2 * Math.PI * radius;
    const arc = circumference * 0.75;
    const offset = arc * (1 - shown / 100);

    return (
        <div className="score-ring-wrap" style={{ width: size }} aria-label={score === null ? `${label}: mavjud emas` : `${label}: ${shown} / 100, ${grade} daraja`}>
            <svg className="score-ring" viewBox="0 0 300 300" role="img" aria-hidden="true">
                <circle className="score-orbit" cx="150" cy="150" r="110" />
                <circle className="score-orbit" cx="150" cy="150" r="124" />
                <circle className="score-orbit" cx="150" cy="150" r="138" />
                <circle className="score-track" cx="150" cy="150" r={radius} strokeDasharray={`${arc} ${circumference}`} transform="rotate(135 150 150)" />
                <circle className="score-value" cx="150" cy="150" r={radius} stroke={gradeColor[grade] ?? 'var(--primary)'} strokeDasharray={`${arc} ${circumference}`} strokeDashoffset={offset} transform="rotate(135 150 150)" />
            </svg>
            <div className="score-center">
                <strong>{score === null ? '—' : shown}</strong>
                <span>/ 100</span>
                <span className="score-grade"><GradeBadge grade={grade} />{grade === '—' ? uz.dashboard.unrated : uz.dashboard.gradeName(grade)}</span>
            </div>
        </div>
    );
}
