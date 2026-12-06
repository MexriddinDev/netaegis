import { Box, Camera, Cpu, Database, Globe, Monitor, Network, Printer, Router, Server, Shield, Wifi, type LucideIcon } from 'lucide-react';
import { uz } from '@/locales/uz';

type AssetType = keyof typeof uz.assets.types;
const icons: Record<AssetType, LucideIcon> = {
    server: Server, router: Router, switch: Network, firewall: Shield, access_point: Wifi,
    workstation: Monitor, printer: Printer, camera: Camera, iot: Cpu, database: Database,
    web_app: Globe, other: Box,
};

export function AssetIcon({ type, size = 20 }: { type: AssetType; size?: number }) {
    const Icon = icons[type] ?? Box;
    return <span className="asset-type-icon" role="img" aria-label={uz.assets.types[type]} title={uz.assets.types[type]}><Icon size={size} aria-hidden="true" /></span>;
}
