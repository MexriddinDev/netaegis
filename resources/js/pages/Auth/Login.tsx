import { useEffect, useRef, useState } from 'react';
import { useForm, usePage } from '@inertiajs/react';
import { AlertCircle, Check, Eye, EyeOff, LockKeyhole, Mail } from 'lucide-react';
import { Brand } from '@/components/ui/Brand';
import { Button } from '@/components/ui/Button';
import { uz } from '@/locales/uz';
import type { SharedProps, UserRole } from '@/types';

const demoAccounts: Array<{ role: UserRole; email: string; password: string }> = [
    { role: 'admin', email: 'admin@netaegis.test', password: 'Admin#12345' },
    { role: 'auditor', email: 'auditor@netaegis.test', password: 'Password#123' },
    { role: 'engineer', email: 'engineer@netaegis.test', password: 'Password#123' },
    { role: 'manager', email: 'manager@netaegis.test', password: 'Password#123' },
];

export default function Login() {
    const { props } = usePage<SharedProps>();
    const form = useForm({ email: '', password: '', remember: false });
    const [showPassword, setShowPassword] = useState(false);
    const [selectedDemo, setSelectedDemo] = useState<string | null>(null);
    const canvasRef = useRef<HTMLCanvasElement>(null);
    const submit = (event: React.FormEvent) => { event.preventDefault(); form.post('/login'); };

    useEffect(() => {
        document.documentElement.classList.add('dark');
        const canvas = canvasRef.current;
        const context = canvas?.getContext('2d');
        if (!canvas || !context) return;
        let frame = 0;
        let animation = 0;
        const reduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        const points = Array.from({ length: 58 }, (_, index) => ({
            x: ((index * 73) % 997) / 997,
            y: ((index * 137 + Math.floor(index / 7) * 19) % 991) / 991,
            phase: index * .43,
        }));
        const draw = () => {
            const ratio = Math.min(window.devicePixelRatio || 1, 2);
            const { width, height } = canvas.getBoundingClientRect();
            canvas.width = Math.max(1, Math.floor(width * ratio));
            canvas.height = Math.max(1, Math.floor(height * ratio));
            context.setTransform(ratio, 0, 0, ratio, 0, 0);
            context.clearRect(0, 0, width, height);
            const cx = width * .54;
            const cy = height * .47;
            const radius = Math.max(width, height) * .78;
            const sweep = (frame * .008) % (Math.PI * 2);
            for (let ring = 1; ring <= 4; ring++) {
                context.beginPath();
                context.arc(cx, cy, radius * ring / 4, 0, Math.PI * 2);
                context.strokeStyle = ring === 4 ? 'rgba(111,148,255,.08)' : 'rgba(111,148,255,.13)';
                context.lineWidth = 1;
                context.stroke();
            }
            context.beginPath();
            context.moveTo(cx, cy);
            context.lineTo(cx + Math.cos(sweep) * radius, cy + Math.sin(sweep) * radius);
            context.strokeStyle = 'rgba(45,212,191,.42)';
            context.lineWidth = 1.5;
            context.stroke();
            points.forEach((point, index) => {
                const x = point.x * width;
                const y = point.y * height;
                let nearest = -1;
                let nearestDistance = 150;
                for (let candidate = index + 1; candidate < points.length; candidate++) {
                    const other = points[candidate];
                    const distance = Math.hypot((other.x - point.x) * width, (other.y - point.y) * height);
                    if (distance < nearestDistance) { nearest = candidate; nearestDistance = distance; }
                }
                if (nearest >= 0) {
                    const other = points[nearest];
                    context.beginPath();
                    context.moveTo(x, y);
                    context.lineTo(other.x * width, other.y * height);
                    context.strokeStyle = 'rgba(143,169,255,.13)';
                    context.stroke();
                }
                const angle = Math.atan2(y - cy, x - cx);
                context.beginPath();
                context.arc(x, y, 1.7, 0, Math.PI * 2);
                context.fillStyle = Math.abs(Math.atan2(Math.sin(angle - sweep), Math.cos(angle - sweep))) < .16 ? 'rgba(45,212,191,.9)' : 'rgba(143,169,255,.54)';
                context.fill();
                if (!reduced && Math.sin(frame * .03 + point.phase) > .94) {
                    context.beginPath();
                    context.arc(x, y, 5, 0, Math.PI * 2);
                    context.strokeStyle = 'rgba(45,212,191,.35)';
                    context.stroke();
                }
            });
            frame++;
            if (!reduced) animation = window.requestAnimationFrame(draw);
        };
        draw();
        window.addEventListener('resize', draw);
        return () => { window.cancelAnimationFrame(animation); window.removeEventListener('resize', draw); };
    }, []);

    const fillDemo = (email: string, password: string) => {
        form.setData({ email, password, remember: false });
        setSelectedDemo(email);
        window.setTimeout(() => setSelectedDemo((current) => current === email ? null : current), 900);
    };

    return <main className="login-page">
        <section className="login-art" aria-label={uz.auth.brandDescription}>
            <canvas className="login-canvas" ref={canvasRef} aria-hidden="true" />
            <div className="login-copy"><Brand /><h2>{uz.auth.brandTitle}</h2><p>{uz.auth.brandDescription}</p></div>
        </section>
        <section className="login-panel"><div className="login-card">
            <h1>{uz.auth.loginTitle}</h1><p>{uz.auth.loginSubtitle}</p>
            <form onSubmit={submit}>
                <label className="login-field"><span>{uz.auth.email}</span><span className="login-input-wrap"><Mail size={18} aria-hidden="true" /><input type="email" autoComplete="username" required value={form.data.email} onChange={(event) => form.setData('email', event.target.value)} /></span></label>
                <label className="login-field"><span>{uz.auth.password}</span><span className="login-input-wrap"><LockKeyhole size={18} aria-hidden="true" /><input type={showPassword ? 'text' : 'password'} autoComplete="current-password" required value={form.data.password} onChange={(event) => form.setData('password', event.target.value)} /><button className="login-password-toggle" type="button" aria-label={showPassword ? uz.auth.hidePassword : uz.auth.showPassword} onClick={() => setShowPassword((visible) => !visible)}>{showPassword ? <EyeOff size={18} /> : <Eye size={18} />}</button></span></label>
                {form.errors.email && <div className="login-error" role="alert"><AlertCircle size={18} />{form.errors.email}</div>}
                <label className="checkbox-label"><input type="checkbox" checked={form.data.remember} onChange={(event) => form.setData('remember', event.target.checked)} />{uz.auth.remember}</label>
                <Button type="submit" variant="primary" size="lg" loading={form.processing}>{uz.auth.login}</Button>
            </form>
            <small>{uz.auth.forgotHelp}</small>
            {props.demoMode && <details className="demo-accounts"><summary>{uz.auth.demoAccounts}</summary><div>{demoAccounts.map((account) => <button type="button" key={account.role} onClick={() => fillDemo(account.email, account.password)}><span>{uz.roles[account.role]}</span><span>{selectedDemo === account.email ? <Check size={15} /> : account.email}</span></button>)}</div></details>}
        </div></section>
    </main>;
}
