export function Brand({ compact = false }: { compact?: boolean }) {
    return (
        <span className="brand-mark" aria-label="NetAegis">
            <svg viewBox="0 0 24 24" fill="none" aria-hidden="true">
                <defs><linearGradient id="na-brand" x1="4" y1="2" x2="20" y2="22" gradientUnits="userSpaceOnUse"><stop stopColor="#6F94FF" /><stop offset="1" stopColor="#2DD4BF" /></linearGradient></defs>
                <path d="M12 2.5 20 5.5v6c0 4.7-3.2 8.4-8 10-4.8-1.6-8-5.3-8-10v-6L12 2.5Z" stroke="url(#na-brand)" strokeWidth="1.6" strokeLinejoin="round" />
                <path d="M12 9.2 9.2 14.2M12 9.2l2.8 5M9.2 14.2h5.6" stroke="url(#na-brand)" strokeWidth="1.2" strokeLinecap="round" />
                <circle cx="12" cy="9.2" r="1.5" fill="#6F94FF" /><circle cx="9.2" cy="14.2" r="1.5" fill="#2DD4BF" /><circle cx="14.8" cy="14.2" r="1.5" fill="#2DD4BF" />
            </svg>
            {!compact && <span>NetAegis</span>}
        </span>
    );
}
