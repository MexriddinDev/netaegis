import { useState } from 'react';
import { useForm } from '@inertiajs/react';
import { Pencil, Plus } from 'lucide-react';
import { AppShell } from '@/components/layout/AppShell';
import { Card } from '@/components/ui/Card';
import { Button } from '@/components/ui/Button';
import { EmptyState } from '@/components/ui/EmptyState';
import { uz } from '@/locales/uz';

type UserRow = { id: number; name: string; email: string; role: keyof typeof uz.roles; position: string | null; phone: string | null; is_active: boolean };
const blank = { name: '', email: '', role: 'auditor', position: '', phone: '', password: '', is_active: true };
export default function Index({ users }: { users: { data: UserRow[] } }) {
    const [open,setOpen] = useState(false);
    const [editing,setEditing] = useState<UserRow | null>(null);
    const form = useForm(blank);
    const close = () => { setOpen(false); setEditing(null); form.reset(); form.clearErrors(); };
    const edit = (user: UserRow) => { setEditing(user); setOpen(true); form.setData({ ...blank,name:user.name,email:user.email,role:user.role,position:user.position ?? '',phone:user.phone ?? '',is_active:user.is_active }); };
    const submit = (event: React.FormEvent) => { event.preventDefault(); const options = { onSuccess: close }; if (editing) form.put(`/users/${editing.id}`,options); else form.post('/users',options); };
    return <AppShell title={uz.navigation.users}><div className="page-shell"><div className="dashboard-heading"><div><h1 className="page-title">{uz.users.title}</h1><p className="body-muted">{uz.users.description}</p></div><Button variant="primary" onClick={() => { form.setData(blank); setEditing(null); setOpen(true); }}><Plus size={17} />{uz.users.add}</Button></div><Card>{users.data.length ? <div className="table-scroll"><table className="data-table"><thead><tr><th>{uz.users.name}</th><th>{uz.users.email}</th><th>{uz.users.role}</th><th>{uz.users.position}</th><th>{uz.users.active}</th><th /></tr></thead><tbody>{users.data.map((user) => <tr key={user.id}><td><b>{user.name}</b></td><td>{user.email}</td><td>{uz.roles[user.role]}</td><td>{user.position ?? '—'}</td><td>{user.is_active ? uz.users.active : uz.users.inactive}</td><td><button className="icon-button" aria-label={`${uz.actions.edit}: ${user.name}`} onClick={() => edit(user)}><Pencil size={16} /></button></td></tr>)}</tbody></table></div> : <EmptyState title={uz.users.empty} description={uz.users.description} />}</Card>
        {open && <div className="command-overlay" onMouseDown={(event) => { if (event.target === event.currentTarget) close(); }}><section className="asset-modal" role="dialog" aria-modal="true" aria-labelledby="user-title"><h2 id="user-title">{editing ? uz.actions.edit : uz.users.add}</h2><form onSubmit={submit}>
            <label>{uz.users.name}<input required value={form.data.name} onChange={(e) => form.setData('name',e.target.value)} /></label>
            <label>{uz.users.email}<input type="email" required value={form.data.email} onChange={(e) => form.setData('email',e.target.value)} /></label>
            <label>{uz.users.role}<select value={form.data.role} onChange={(e) => form.setData('role',e.target.value)}>{Object.entries(uz.roles).map(([key,label]) => <option key={key} value={key}>{label}</option>)}</select></label>
            <label>{uz.users.position}<input value={form.data.position} onChange={(e) => form.setData('position',e.target.value)} /></label>
            <label>{uz.users.phone}<input value={form.data.phone} onChange={(e) => form.setData('phone',e.target.value)} /></label>
            <label>{uz.users.password}<input type="password" required={!editing} minLength={12} value={form.data.password} onChange={(e) => form.setData('password',e.target.value)} /></label>
            {editing && <label className="checkbox-label"><input type="checkbox" checked={form.data.is_active} onChange={(e) => form.setData('is_active',e.target.checked)} />{uz.users.active}</label>}
            {Object.values(form.errors).map((error) => <p className="form-error" role="alert" key={error}>{error}</p>)}
            <div className="form-actions"><Button type="button" onClick={close}>{uz.actions.cancel}</Button><Button type="submit" variant="primary" loading={form.processing}>{uz.actions.save}</Button></div>
        </form></section></div>}
    </div></AppShell>;
}
