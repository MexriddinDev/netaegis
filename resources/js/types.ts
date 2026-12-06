export type UserRole = 'admin' | 'auditor' | 'engineer' | 'manager';

export interface AuthUser {
    id: number;
    name: string;
    email: string;
    role: UserRole;
    position: string | null;
    initials: string;
    theme: 'light' | 'dark' | 'system';
}

export interface SharedProps extends Record<string, unknown> {
    auth: { user: AuthUser | null };
    can: Record<string, boolean | Record<string, boolean>>;
    flash: { toast: { type: 'success' | 'error' | 'warning' | 'info'; title?: string; message?: string; description?: string } | null };
    counts: { openCriticalHigh: number; myOpen: number };
    runningScan: { id: number; name: string; progress: number } | null;
    unreadNotifications: number;
    notifications: Array<{ id: string; title: string; body: string; url: string; read: boolean; created_at: string | null }>;
    demoMode: boolean;
    appName: string;
}
