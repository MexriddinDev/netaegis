import { useEffect, useMemo, useState, type ReactNode } from 'react';
import { Link, router, usePage } from '@inertiajs/react';
import * as Dialog from '@radix-ui/react-dialog';
import { Command } from 'cmdk';
import { Toaster, toast } from 'sonner';
import {
    Bell, ChevronDown, ClipboardCheck, FileText, History,
    KanbanSquare, LayoutDashboard, Menu, Moon, Network, PanelLeftClose,
    Radar, Search, Server, Settings, ShieldAlert, Sun, Users, X,
} from 'lucide-react';
import { uz } from '@/locales/uz';
import { useTheme, type ThemeChoice } from '@/hooks/useTheme';
import type { SharedProps } from '@/types';
import { Brand } from '@/components/ui/Brand';
import { Avatar } from '@/components/ui/Avatar';
import { Kbd } from '@/components/ui/Kbd';
import { IconButton } from '@/components/ui/IconButton';

type IconType = typeof LayoutDashboard;
type NavKey = 'dashboard' | 'assets' | 'topology' | 'audits' | 'scans' | 'findings' | 'board' | 'reportsPage' | 'users' | 'activity' | 'settings';
type NavItem = { key: NavKey; href: string; icon: IconType; permission?: string };
type SearchResult = { id: number; title: string; detail: string | null; url: string };

const navGroups: { label: string; items: NavItem[] }[] = [
    { label: uz.navigation.main, items: [
        { key: 'dashboard', href: '/dashboard', icon: LayoutDashboard },
        { key: 'assets', href: '/assets', icon: Server, permission: 'assets' },
        { key: 'topology', href: '/assets/topology', icon: Network, permission: 'topology' },
    ] },
    { label: uz.navigation.audit, items: [
        { key: 'audits', href: '/audits', icon: ClipboardCheck, permission: 'audits' },
        { key: 'scans', href: '/scans', icon: Radar, permission: 'scans' },
        { key: 'findings', href: '/findings', icon: ShieldAlert },
        { key: 'board', href: '/findings/board', icon: KanbanSquare },
    ] },
    { label: uz.navigation.reports, items: [{ key: 'reportsPage', href: '/reports', icon: FileText, permission: 'reports' }] },
    { label: uz.navigation.system, items: [
        { key: 'users', href: '/users', icon: Users, permission: 'users' },
        { key: 'activity', href: '/activity', icon: History, permission: 'settings' },
        { key: 'settings', href: '/settings', icon: Settings, permission: 'settings' },
    ] },
];

function canSee(permission: string | undefined, can: SharedProps['can']): boolean {
    if (!permission) return true;
    const value = can[permission];
    if (typeof value === 'boolean') return value;
    if (value && typeof value === 'object') return Object.values(value).some(Boolean);
    return false;
}

export function AppShell({ title, children }: { title: string; children: ReactNode }) {
    const { props, url } = usePage<SharedProps>();
    const { auth, can, counts, runningScan, notifications } = props;
    const flashToast = props.flash?.toast;
    const { theme, setTheme } = useTheme();
    const [collapsed, setCollapsed] = useState(() => window.localStorage.getItem('netaegis.sidebar') === 'collapsed');
    const [mobileOpen, setMobileOpen] = useState(false);
    const [searchOpen, setSearchOpen] = useState(false);
    const [searchValue, setSearchValue] = useState('');
    const [searchResults, setSearchResults] = useState<{ assets: SearchResult[]; findings: SearchResult[]; audits: SearchResult[] }>({ assets: [], findings: [], audits: [] });
    const [profileOpen, setProfileOpen] = useState(false);
    const [notificationsOpen, setNotificationsOpen] = useState(false);

    useEffect(() => {
        if (!flashToast) return;
        const message = flashToast.message ?? flashToast.title;
        if (!message) return;
        const options = { description: flashToast.description, duration: 4000 };
        if (flashToast.type === 'success') toast.success(message, options);
        else if (flashToast.type === 'error') toast.error(message, options);
        else if (flashToast.type === 'warning') toast.warning(message, options);
        else toast.info(message, options);
    }, [flashToast]);

    useEffect(() => {
        const handler = (event: KeyboardEvent) => {
            if ((event.ctrlKey || event.metaKey) && event.key.toLowerCase() === 'k') {
                event.preventDefault();
                setSearchOpen((open) => !open);
            }
            if (event.key === 'Escape') {
                setMobileOpen(false);
                setNotificationsOpen(false);
                setProfileOpen(false);
            }
        };
        window.addEventListener('keydown', handler);
        return () => window.removeEventListener('keydown', handler);
    }, []);

    useEffect(() => {
        if (!searchOpen || searchValue.trim().length < 2) {
            setSearchResults({ assets: [], findings: [], audits: [] });
            return;
        }
        const abort = new AbortController();
        const timer = window.setTimeout(() => {
            fetch(`/search?q=${encodeURIComponent(searchValue.trim())}`, { headers: { Accept: 'application/json' }, signal: abort.signal })
                .then((response) => response.ok ? response.json() : Promise.reject(new Error('Search unavailable')))
                .then((result: { assets: SearchResult[]; findings: SearchResult[]; audits: SearchResult[] }) => setSearchResults(result))
                .catch((error: unknown) => { if (!(error instanceof DOMException && error.name === 'AbortError')) setSearchResults({ assets: [], findings: [], audits: [] }); });
        }, 200);
        return () => { window.clearTimeout(timer); abort.abort(); };
    }, [searchOpen, searchValue]);

    const filteredGroups = useMemo(() => navGroups.map((group) => ({
        ...group,
        items: group.items.filter((item) => canSee(item.permission, can) && uz.navigation[item.key].toLocaleLowerCase('uz').includes(searchValue.toLocaleLowerCase('uz'))),
    })).filter((group) => group.items.length > 0), [can, searchValue]);

    const toggleCollapsed = () => setCollapsed((value) => {
        const next = !value;
        window.localStorage.setItem('netaegis.sidebar', next ? 'collapsed' : 'expanded');
        return next;
    });

    const active = (href: string) => url === href || (href !== '/dashboard' && url.startsWith(`${href}/`));
    const themeLabel = theme === 'system' ? uz.actions.system : theme === 'dark' ? uz.actions.dark : uz.actions.light;

    return (
        <div className="app-frame">
            {mobileOpen && <button className="mobile-backdrop" aria-label={uz.actions.close} onClick={() => setMobileOpen(false)} />}
            <aside className={`sidebar ${collapsed ? 'sidebar-collapsed' : ''} ${mobileOpen ? 'sidebar-mobile-open' : ''}`}>
                <div className="sidebar-brand">
                    <Link href="/dashboard" className="brand-link"><Brand compact /><span className="brand-name">{collapsed ? '' : uz.appName}</span></Link>
                    <IconButton label={collapsed ? uz.actions.expandNavigation : uz.actions.collapseNavigation} onClick={toggleCollapsed} className="sidebar-collapse"><PanelLeftClose size={17} /></IconButton>
                </div>
                <nav className="sidebar-nav" aria-label={uz.actions.primaryNavigation}>
                    {navGroups.map((group) => {
                        const visible = group.items.filter((item) => canSee(item.permission, can));
                        if (visible.length === 0) return null;
                        return <div className="nav-group" key={group.label}>
                            {!collapsed && <div className="nav-group-label">{group.label}</div>}
                            {visible.map((item) => {
                                const Icon = item.icon;
                                const badge = item.key === 'findings' ? counts.openCriticalHigh : item.key === 'board' && auth.user?.role === 'engineer' ? counts.myOpen : 0;
                                return <Link key={item.key} href={item.href} onClick={() => setMobileOpen(false)} className={`nav-item ${active(item.href) ? 'nav-item-active' : ''}`} title={collapsed ? uz.navigation[item.key] : undefined} aria-current={active(item.href) ? 'page' : undefined}>
                                    <Icon size={20} strokeWidth={1.75} aria-hidden="true" />
                                    <span className="nav-item-label">{uz.navigation[item.key]}</span>
                                    {badge > 0 && <span className="nav-count">{badge > 99 ? '99+' : badge}</span>}
                                    {collapsed && badge > 0 && <i className="nav-dot" />}
                                </Link>;
                            })}
                        </div>;
                    })}
                </nav>
                {runningScan && <Link className="running-scan" href={`/scans/${runningScan.id}`}>
                    <span className="mini-radar"><Radar size={18} /></span>
                    {!collapsed && <span><b>{uz.scan.running}</b><small>{runningScan.progress}%</small></span>}
                </Link>}
                <div className="sidebar-user">
                    {auth.user ? <>
                        <Avatar name={auth.user.name} size="sm" />
                        {!collapsed ? <button className="sidebar-user-button" onClick={() => setProfileOpen((value) => !value)} aria-expanded={profileOpen}>
                            <span><b>{auth.user.name}</b><small>{uz.roles[auth.user.role]}</small></span><ChevronDown size={16} />
                        </button> : <button className="sidebar-user-collapsed" aria-label={auth.user.name} onClick={() => setProfileOpen((value) => !value)} />}
                        {profileOpen && <div className="profile-menu">
                            <Link href="/profile" onClick={() => setProfileOpen(false)}>{uz.navigation.profile}</Link>
                            <div className="theme-menu-label">{uz.actions.theme}</div>
                            <div className="theme-choices" role="group" aria-label={uz.actions.theme}>
                                {(['light', 'dark', 'system'] as ThemeChoice[]).map((value) => <button key={value} className={theme === value ? 'theme-choice-active' : ''} onClick={() => setTheme(value)} aria-pressed={theme === value}>
                                    {value === 'light' ? <Sun size={14} /> : value === 'dark' ? <Moon size={14} /> : <span className="theme-system-icon">◐</span>}{uz.actions[value]}
                                </button>)}
                            </div>
                            <form method="post" action="/logout"><input type="hidden" name="_token" value={document.querySelector<HTMLMetaElement>('meta[name="csrf-token"]')?.content ?? ''} /><button type="submit" className="logout-item">{uz.actions.logout}</button></form>
                        </div>}
                    </> : <span className="sidebar-user-name">{collapsed ? 'NA' : uz.appName}</span>}
                </div>
            </aside>

            <div className="app-main">
                <header className="topbar">
                    <div className="topbar-left">
                        <IconButton label={uz.actions.openNavigation} className="mobile-menu-button" onClick={() => setMobileOpen(true)}><Menu size={19} /></IconButton>
                        <div className="breadcrumbs"><span>{title}</span></div>
                    </div>
                    <button className="topbar-search" onClick={() => setSearchOpen(true)} aria-label={`${uz.actions.search} Ctrl K`}>
                        <Search size={16} /><span>{uz.actions.search}</span><Kbd>Ctrl K</Kbd>
                    </button>
                    <div className="topbar-actions">
                        {can.scans && typeof can.scans === 'object' && can.scans.create && <Link href="/scans/create" className="button button-primary button-sm"><Radar size={16} />{uz.actions.newScan}</Link>}
                        <div className="topbar-popover-anchor">
                            <IconButton label={uz.actions.notifications} onClick={() => setNotificationsOpen((value) => !value)} aria-expanded={notificationsOpen}>
                                <Bell size={19} />{props.unreadNotifications > 0 && <span className="notification-dot">{props.unreadNotifications}</span>}
                            </IconButton>
                            {notificationsOpen && <div className="notification-popover"><div className="notification-popover-head"><b>{uz.actions.notifications}</b>{props.unreadNotifications > 0 && <button onClick={() => router.patch('/notifications/read-all', {}, { preserveScroll: true })}>{uz.actions.markAllRead}</button>}</div>{notifications.length === 0 ? <p>{uz.empty.notifications}</p> : notifications.map((notification) => <Link key={notification.id} href={notification.url} className={`notification-item${notification.read ? '' : ' notification-unread'}`} onClick={() => { if (!notification.read) router.patch(`/notifications/${notification.id}/read`, {}, { preserveScroll: true }); setNotificationsOpen(false); }}><span className="notification-item-title">{notification.title}</span><span>{notification.body}</span>{notification.created_at && <time dateTime={notification.created_at}>{new Intl.DateTimeFormat('uz-UZ', { dateStyle: 'medium', timeStyle: 'short' }).format(new Date(notification.created_at))}</time>}</Link>)}</div>}
                        </div>
                        <IconButton label={`${uz.actions.theme}: ${themeLabel}`} onClick={() => setTheme(theme === 'dark' ? 'light' : 'dark')}>
                            {theme === 'dark' ? <Moon size={18} /> : <Sun size={18} />}
                        </IconButton>
                    </div>
                </header>
                <main className="app-content">{children}</main>
            </div>

            <Dialog.Root open={searchOpen} onOpenChange={setSearchOpen}>
                <Dialog.Portal>
                    <Dialog.Overlay className="command-overlay" />
                    <Dialog.Content className="command-dialog" aria-describedby={undefined}>
                        <Dialog.Title className="sr-only">{uz.actions.search}</Dialog.Title>
                        <Command label={uz.actions.search} shouldFilter onValueChange={setSearchValue}>
                            <div className="command-input-wrap"><Search size={19} /><Command.Input placeholder={uz.actions.search} autoFocus /><Dialog.Close className="command-close" aria-label={uz.actions.close}><X size={17} /></Dialog.Close></div>
                            <Command.List>
                                <Command.Empty>{uz.search.noResults}</Command.Empty>
                                {filteredGroups.map((group) => <Command.Group key={group.label} heading={group.label}>
                                    {group.items.map((item) => <Command.Item key={item.href} value={uz.navigation[item.key]} onSelect={() => { setSearchOpen(false); router.visit(item.href); }}>
                                        <item.icon size={17} />{uz.navigation[item.key]}<span>{uz.search.open}</span>
                                    </Command.Item>)}
                                </Command.Group>)}
                                {(['assets', 'findings', 'audits'] as const).map((kind) => searchResults[kind].length > 0 && <Command.Group key={kind} heading={uz.search[kind]}>{searchResults[kind].map((result) => <Command.Item key={`${kind}-${result.id}`} value={`${result.title} ${result.detail ?? ''}`} onSelect={() => { setSearchOpen(false); router.visit(result.url); }}><Search size={16} />{result.title}<span>{result.detail ?? uz.search.open}</span></Command.Item>)}</Command.Group>)}
                            </Command.List>
                            <div className="command-footer"><span><Kbd>↑</Kbd><Kbd>↓</Kbd> {uz.search.navigate}</span><span><Kbd>↵</Kbd> {uz.search.open}</span><span><Kbd>Esc</Kbd> {uz.actions.close}</span></div>
                        </Command>
                    </Dialog.Content>
                </Dialog.Portal>
            </Dialog.Root>
            <Toaster position="bottom-right" closeButton duration={4000} toastOptions={{ className: 'netaegis-toast' }} />
        </div>
    );
}
