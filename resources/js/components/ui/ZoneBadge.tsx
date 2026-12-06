import { uz } from '@/locales/uz';

type Zone = keyof typeof uz.assets.zones;
export function ZoneBadge({ zone }: { zone: string }) {
    const known = zone in uz.assets.zones;
    const label = known ? uz.assets.zones[zone as Zone] : zone;
    return <span className={`zone-badge zone-${known ? zone : 'unknown'}`}><i aria-hidden="true" />{label}</span>;
}
