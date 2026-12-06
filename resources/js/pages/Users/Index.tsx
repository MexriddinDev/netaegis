import { useState } from 'react';
import { router, useForm } from '@inertiajs/react';
import { AlertTriangle, Copy, MoreHorizontal, Plus, RefreshCw } from 'lucide-react';
import { AppShell } from '@/components/layout/AppShell';
import { Avatar } from '@/components/ui/Avatar';
import { Button } from '@/components/ui/Button';
import { Card } from '@/components/ui/Card';
import { Drawer } from '@/components/ui/Drawer';
import { DropdownMenu } from '@/components/ui/DropdownMenu';
import { EmptyState } from '@/components/ui/EmptyState';
import { IconButton } from '@/components/ui/IconButton';
import { Modal } from '@/components/ui/Modal';
import { Switch } from '@/components/ui/Switch';
import { uz } from '@/locales/uz';

type UserRole = keyof typeof uz.roles;
type UserRow = { id: number; name: string; email: string; role: UserRole; position: string | null; phone: string | null; is_active: boolean; last_login_at: string | null };
type UserForm = { name: string; email: string; role: UserRole; position: string; phone: string; password: string; is_active: boolean };
const blank: UserForm = { name: '', email: '', role: 'auditor', position: '', phone: '', password: '', is_active: true };
const roleKeys: UserRole[] = ['admin', 'auditor', 'engineer', 'manager'];

function generatedPassword(): string {
    const alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnopqrstuvwxyz23456789!@#$%&*';
    const values = new Uint32Array(18);
    crypto.getRandomValues(values);
    return [...values].map((value) => alphabet[value % alphabet.length]).join('');
}

function formatLogin(value: string | null): string {
    if (!value) return uz.users.neverLoggedIn;
    return new Intl.DateTimeFormat('uz-UZ', { dateStyle: 'medium', timeStyle: 'short' }).format(new Date(value));
}

export default function Index({ users, currentUserId }: { users: { data: UserRow[] }; currentUserId: number }) {
    const [open, setOpen] = useState(false);
    const [editing, setEditing] = useState<UserRow | null>(null);
    const [deleting, setDeleting] = useState<UserRow | null>(null);
    const form = useForm<UserForm>(blank);
    const close = () => { setOpen(false); setEditing(null); form.reset(); form.clearErrors(); };
    const edit = (user: UserRow, passwordOnly = false) => {
        setEditing(user);
        setOpen(true);
        form.setData({ ...blank, name: user.name, email: user.email, role: user.role, position: user.position ?? '', phone: user.phone ?? '', is_active: user.is_active });
        if (passwordOnly) window.setTimeout(() => document.getElementById('user-password')?.focus(), 100);
    };
    const submit = (event: React.FormEvent) => {
        event.preventDefault();
        const options = { onSuccess: close };
        if (editing) form.put(`/users/${editing.id}`, options);
        else form.post('/users', options);
    };
    const setActive = (user: UserRow, is_active: boolean) => router.patch(`/users/${user.id}/status`, { is_active }, { preserveScroll: true });
    const createUser = () => { form.reset(); form.setData(blank); setEditing(null); setOpen(true); };
    const copyPassword = async () => {
        if (!form.data.password) return;
        await navigator.clipboard.writeText(form.data.password);
    };

    return <AppShell title={uz.navigation.users}><div className="page-shell">
        <div className="dashboard-heading"><div><h1 className="page-title">{uz.users.title}</h1><p className="body-muted">{uz.users.description}</p></div><Button variant="primary" onClick={createUser}><Plus size={17} />{uz.users.add}</Button></div>
        <Card>{users.data.length ? <div className="table-scroll"><table className="data-table"><thead><tr><th>{uz.users.name}</th><th>{uz.users.role}</th><th>{uz.users.position}</th><th>{uz.users.active}</th><th>{uz.users.lastLogin}</th><th><span className="sr-only">{uz.users.actions}</span></th></tr></thead><tbody>{users.data.map((user) => <tr key={user.id}>
            <td><div className="user-identity"><Avatar name={user.name} size="sm" /><span><b>{user.name}</b><small>{user.email}</small></span></div></td>
            <td><span className={`role-badge role-${user.role}`}>{uz.roles[user.role]}</span></td><td>{user.position ?? '—'}</td>
            <td><Switch checked={user.is_active} onCheckedChange={(active) => setActive(user, active)} disabled={user.id === currentUserId} label={user.is_active ? uz.users.active : uz.users.inactive} /></td>
            <td>{formatLogin(user.last_login_at)}</td>
            <td><DropdownMenu label={`${uz.users.actions}: ${user.name}`} trigger={<IconButton label={`${uz.users.actions}: ${user.name}`}><MoreHorizontal size={17} /></IconButton>} items={[
                { label: uz.actions.edit, onSelect: () => edit(user) },
                { label: uz.users.changePassword, onSelect: () => edit(user, true) },
                { label: user.is_active ? uz.users.inactive : uz.users.active, separatorBefore: true, onSelect: () => setActive(user, !user.is_active), disabled: user.id === currentUserId },
                { label: uz.users.delete, danger: true, separatorBefore: true, onSelect: () => setDeleting(user), disabled: user.id === currentUserId },
            ]} /></td>
        </tr>)}</tbody></table></div> : <EmptyState title={uz.users.empty} description={uz.users.description} action={<Button variant="primary" onClick={createUser}><Plus size={16} />{uz.users.add}</Button>} />}</Card>
        <Drawer open={open} onOpenChange={(next) => { if (!next) close(); }} title={editing ? uz.actions.edit : uz.users.add} size="md">
            <form id="user-form" className="user-form" onSubmit={submit}>
                <label>{uz.users.name}<input required autoComplete="name" value={form.data.name} onChange={(e) => form.setData('name', e.target.value)} /></label>
                <label>{uz.users.email}<input type="email" required autoComplete="email" value={form.data.email} onChange={(e) => form.setData('email', e.target.value)} /></label>
                <fieldset className="user-role-picker"><legend>{uz.users.role}</legend><div>{roleKeys.map((role) => <label className={`user-role-option${form.data.role === role ? ' is-selected' : ''}`} key={role}><input type="radio" name="role" value={role} checked={form.data.role === role} onChange={() => form.setData('role', role)} /><b>{uz.roles[role]}</b><small>{uz.users.roleDescriptions[role]}</small></label>)}</div></fieldset>
                <label>{uz.users.position}<input value={form.data.position} onChange={(e) => form.setData('position', e.target.value)} /></label>
                <label>{uz.users.phone}<input type="tel" autoComplete="tel" value={form.data.phone} onChange={(e) => form.setData('phone', e.target.value)} /></label>
                <label>{uz.users.password}<div className="generated-password-field"><input id="user-password" type="password" autoComplete={editing ? 'new-password' : 'new-password'} required={!editing} minLength={12} value={form.data.password} onChange={(e) => form.setData('password', e.target.value)} /><IconButton type="button" label={uz.users.generatePassword} onClick={() => form.setData('password', generatedPassword())}><RefreshCw size={16} /></IconButton><IconButton type="button" label={uz.users.copyPassword} disabled={!form.data.password} onClick={() => void copyPassword()}><Copy size={16} /></IconButton></div></label>
                {editing && <Switch checked={form.data.is_active} onCheckedChange={(active) => form.setData('is_active', active)} label={form.data.is_active ? uz.users.active : uz.users.inactive} disabled={editing.id === currentUserId} />}
                {Object.values(form.errors).map((error) => <p className="form-error" role="alert" key={error}>{error}</p>)}
            </form>
            <div className="user-drawer-actions"><Button type="button" onClick={close}>{uz.actions.cancel}</Button><Button type="submit" form="user-form" variant="primary" loading={form.processing}>{uz.actions.save}</Button></div>
        </Drawer>
        <Modal open={deleting !== null} onOpenChange={(next) => { if (!next) setDeleting(null); }} title={uz.users.delete} description={deleting ? `${uz.users.deleteConfirm} ${deleting.name}` : undefined} size="sm" footer={<><Button onClick={() => setDeleting(null)}>{uz.actions.cancel}</Button><Button variant="danger" onClick={() => { if (!deleting) return; router.delete(`/users/${deleting.id}`, { preserveScroll: true, onSuccess: () => setDeleting(null) }); }}>{uz.users.delete}</Button></>}>
            <div className="user-delete-warning"><span><AlertTriangle size={22} /></span><p>{uz.users.deleteArchiveHint}</p></div>
        </Modal>
    </div></AppShell>;
}
