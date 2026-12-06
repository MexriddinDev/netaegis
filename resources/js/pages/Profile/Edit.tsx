import { useMemo } from 'react';
import { useForm } from '@inertiajs/react';
import { useTheme, type ThemeChoice } from '@/hooks/useTheme';
import { AppShell } from '@/components/layout/AppShell';
import { Card } from '@/components/ui/Card';
import { Button } from '@/components/ui/Button';
import { uz } from '@/locales/uz';

type ProfileUser = { id: number; name: string; email: string; position: string | null; phone: string | null; theme: 'light' | 'dark' | 'system' };
export default function Edit({ user }: { user: ProfileUser }) {
    const { theme, setTheme } = useTheme();
    const form = useForm({ name: user.name, email: user.email, position: user.position ?? '', phone: user.phone ?? '', current_password: '', password: '', password_confirmation: '' });
    const strength = useMemo(() => [form.data.password.length >= 12, /[a-z]/.test(form.data.password) && /[A-Z]/.test(form.data.password), /\d/.test(form.data.password), /[^A-Za-z0-9]/.test(form.data.password)].filter(Boolean).length, [form.data.password]);
    const submit = (event: React.FormEvent) => { event.preventDefault(); form.patch('/profile',{ onSuccess: () => form.reset('current_password','password','password_confirmation') }); };
    return <AppShell title={uz.navigation.profile}><div className="page-shell"><h1 className="page-title">{uz.profile.title}</h1><p className="body-muted">{uz.profile.description}</p><Card className="profile-form-card"><form onSubmit={submit}>
        <label>{uz.profile.name}<input required value={form.data.name} onChange={(e) => form.setData('name',e.target.value)} /></label>
        <label>{uz.profile.email}<input readOnly value={form.data.email} /></label>
        <label>{uz.profile.position}<input value={form.data.position} onChange={(e) => form.setData('position',e.target.value)} /></label>
        <label>{uz.profile.phone}<input value={form.data.phone} onChange={(e) => form.setData('phone',e.target.value)} /></label>
        <hr />
        <label>{uz.profile.currentPassword}<input type="password" autoComplete="current-password" value={form.data.current_password} onChange={(e) => form.setData('current_password',e.target.value)} /></label>
        <label>{uz.profile.newPassword}<input type="password" autoComplete="new-password" value={form.data.password} onChange={(e) => form.setData('password',e.target.value)} /></label>
        {form.data.password && <div className="password-strength" aria-label={`${uz.profile.passwordStrength}: ${strength} / 4`}><span>{uz.profile.passwordStrength}</span><div>{[1,2,3,4].map((part) => <i key={part} className={part <= strength ? `strength-${strength}` : ''} />)}</div><small>{strength >= 4 ? uz.profile.passwordVeryStrong : strength >= 3 ? uz.profile.passwordStrong : strength >= 2 ? uz.profile.passwordMedium : uz.profile.passwordWeak}</small></div>}
        <label>{uz.profile.confirmPassword}<input type="password" autoComplete="new-password" value={form.data.password_confirmation} onChange={(e) => form.setData('password_confirmation',e.target.value)} /></label>
        <section className="profile-theme"><h2>{uz.profile.theme}</h2><div>{(['light','dark','system'] as ThemeChoice[]).map((choice) => <button type="button" key={choice} aria-pressed={theme === choice} className={theme === choice ? 'profile-theme-choice is-selected' : 'profile-theme-choice'} onClick={() => setTheme(choice)}><span className={`theme-preview theme-preview-${choice}`} aria-hidden="true"><i /><i /><i /></span><b>{uz.actions[choice]}</b></button>)}</div></section>
        {Object.values(form.errors).map((error) => <p className="form-error" role="alert" key={error}>{error}</p>)}
        <div className="form-actions"><Button type="submit" variant="primary" loading={form.processing}>{uz.profile.save}</Button></div>
    </form></Card></div></AppShell>;
}
