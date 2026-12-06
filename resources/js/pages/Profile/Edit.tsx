import { useForm } from '@inertiajs/react';
import { AppShell } from '@/components/layout/AppShell';
import { Card } from '@/components/ui/Card';
import { Button } from '@/components/ui/Button';
import { uz } from '@/locales/uz';

type ProfileUser = { id: number; name: string; email: string; position: string | null; phone: string | null; theme: 'light' | 'dark' | 'system' };
export default function Edit({ user }: { user: ProfileUser }) {
    const form = useForm({ name: user.name, email: user.email, position: user.position ?? '', phone: user.phone ?? '', current_password: '', password: '', password_confirmation: '' });
    const submit = (event: React.FormEvent) => { event.preventDefault(); form.patch('/profile',{ onSuccess: () => form.reset('current_password','password','password_confirmation') }); };
    return <AppShell title={uz.navigation.profile}><div className="page-shell"><h1 className="page-title">{uz.profile.title}</h1><p className="body-muted">{uz.profile.description}</p><Card className="profile-form-card"><form onSubmit={submit}>
        <label>{uz.profile.name}<input required value={form.data.name} onChange={(e) => form.setData('name',e.target.value)} /></label>
        <label>{uz.profile.email}<input readOnly value={form.data.email} /></label>
        <label>{uz.profile.position}<input value={form.data.position} onChange={(e) => form.setData('position',e.target.value)} /></label>
        <label>{uz.profile.phone}<input value={form.data.phone} onChange={(e) => form.setData('phone',e.target.value)} /></label>
        <hr />
        <label>{uz.profile.currentPassword}<input type="password" autoComplete="current-password" value={form.data.current_password} onChange={(e) => form.setData('current_password',e.target.value)} /></label>
        <label>{uz.profile.newPassword}<input type="password" autoComplete="new-password" value={form.data.password} onChange={(e) => form.setData('password',e.target.value)} /></label>
        <label>{uz.profile.confirmPassword}<input type="password" autoComplete="new-password" value={form.data.password_confirmation} onChange={(e) => form.setData('password_confirmation',e.target.value)} /></label>
        {Object.values(form.errors).map((error) => <p className="form-error" role="alert" key={error}>{error}</p>)}
        <div className="form-actions"><Button type="submit" variant="primary" loading={form.processing}>{uz.profile.save}</Button></div>
    </form></Card></div></AppShell>;
}
