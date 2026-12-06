import { useCallback, useEffect, useState } from 'react';
import { router, usePage } from '@inertiajs/react';
import type { SharedProps } from '@/types';

export type ThemeChoice = 'light' | 'dark' | 'system';

function systemPrefersDark(): boolean {
    return window.matchMedia('(prefers-color-scheme: dark)').matches;
}

export function useTheme() {
    const { props } = usePage<SharedProps>();
    const [choice, setChoice] = useState<ThemeChoice>(() => {
        const serverTheme = props.auth.user?.theme;
        if (serverTheme) return serverTheme;
        const saved = window.localStorage.getItem('netaegis.theme');
        return saved === 'light' || saved === 'dark' || saved === 'system' ? saved : 'system';
    });

    const apply = useCallback((next: ThemeChoice) => {
        const dark = next === 'dark' || (next === 'system' && systemPrefersDark());
        document.documentElement.classList.toggle('dark', dark);
        document.documentElement.dataset.theme = next;
        window.localStorage.setItem('netaegis.theme', next);
    }, []);

    useEffect(() => {
        apply(choice);
        const media = window.matchMedia('(prefers-color-scheme: dark)');
        const onChange = () => { if (choice === 'system') apply('system'); };
        media.addEventListener('change', onChange);
        return () => media.removeEventListener('change', onChange);
    }, [apply, choice]);

    return { theme: choice, setTheme: (next: ThemeChoice) => { setChoice(next); apply(next); router.patch('/profile/theme',{ theme: next },{ preserveScroll: true, preserveState: true }); } };
}
