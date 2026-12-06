import { Link, usePage } from '@inertiajs/react';
import { ShieldAlert } from 'lucide-react';
import { Brand } from '@/components/ui/Brand';
import { uz } from '@/locales/uz';
import type { SharedProps } from '@/types';

export default function Forbidden() {
    const { props } = usePage<SharedProps>();
    const destination = props.auth.user ? '/dashboard' : '/login';
    return <main className="error-page"><Link href={destination} className="error-brand"><Brand /><b>{uz.appName}</b></Link><ShieldAlert size={48} /><strong>403</strong><h1>{uz.errors['403']}</h1><Link className="button button-primary" href={destination}>{uz.errors.back}</Link></main>;
}
