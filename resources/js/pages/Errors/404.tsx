import { Link, usePage } from '@inertiajs/react';
import { SearchX } from 'lucide-react';
import { Brand } from '@/components/ui/Brand';
import { uz } from '@/locales/uz';
import type { SharedProps } from '@/types';

export default function NotFound() {
    const { props } = usePage<SharedProps>();
    const destination = props.auth.user ? '/dashboard' : '/login';
    return <main className="error-page"><Link href={destination} className="error-brand"><Brand /><b>{uz.appName}</b></Link><SearchX size={48} /><strong>404</strong><h1>{uz.errors['404']}</h1><Link className="button button-primary" href={destination}>{uz.errors.back}</Link></main>;
}
