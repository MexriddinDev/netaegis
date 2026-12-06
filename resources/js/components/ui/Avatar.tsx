const colorNames = ['primary', 'accent', 'violet', 'high', 'low', 'success'] as const;

export function Avatar({ name, size = 'md' }: { name: string; size?: 'sm' | 'md' | 'lg' }) {
    const initials = name.trim().split(/\s+/).slice(0, 2).map((part) => part.slice(0, 1)).join('').toLocaleUpperCase('uz');
    const color = colorNames[[...name].reduce((hash, character) => (hash * 31 + character.codePointAt(0)!) >>> 0, 0) % colorNames.length];
    return <span className={`ui-avatar ui-avatar-${size} ui-avatar-${color}`} role="img" aria-label={name}>{initials || 'NA'}</span>;
}
