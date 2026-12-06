import { useForm } from '@inertiajs/react';
import { ShieldCheck } from 'lucide-react';
import { Brand } from '@/components/ui/Brand';
import { Button } from '@/components/ui/Button';
import { uz } from '@/locales/uz';

export default function Login() {
    const form = useForm({ email: '', password: '', remember: false });
    const submit = (event: React.FormEvent) => { event.preventDefault(); form.post('/login'); };
    return <main className="login-page"><div className="login-art"><div className="login-orbit login-orbit-one" /><div className="login-orbit login-orbit-two" /><div className="login-center"><ShieldCheck size={48} strokeWidth={1.3} /></div><p>NetAegis</p></div><section className="login-card"><Brand /><h1>{uz.auth.loginTitle}</h1><p>{uz.auth.loginSubtitle}</p><form onSubmit={submit}>
        <label>{uz.auth.email}<input type="email" autoComplete="username" required value={form.data.email} onChange={(e) => form.setData('email',e.target.value)} /></label>
        <label>{uz.auth.password}<input type="password" autoComplete="current-password" required value={form.data.password} onChange={(e) => form.setData('password',e.target.value)} /></label>
        {form.errors.email && <div className="form-error" role="alert">{form.errors.email}</div>}
        <label className="checkbox-label"><input type="checkbox" checked={form.data.remember} onChange={(e) => form.setData('remember',e.target.checked)} />{uz.auth.remember}</label>
        <Button type="submit" variant="primary" loading={form.processing}>{uz.auth.login}</Button>
    </form><small>{uz.auth.forgotHelp}</small></section></main>;
}
