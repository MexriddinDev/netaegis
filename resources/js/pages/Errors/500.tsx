import { Link, usePage } from '@inertiajs/react';
import { TriangleAlert } from 'lucide-react';
import { Brand } from '@/components/ui/Brand';
import { uz } from '@/locales/uz';
import type { SharedProps } from '@/types';

export default function ServerError() {
    const { props } = usePage<SharedProps>();
    const destination = props.auth.user ? '/dashboard' : '/login';
    return <main className="error-page"><Link href={destination} className="error-brand"><Brand /><b>{uz.appName}</b></Link><TriangleAlert size={48} /><strong>500</strong><h1>{uz.errors['500']}</h1><Link className="button button-primary" href={destination}>{uz.errors.back}</Link></main>;
}
