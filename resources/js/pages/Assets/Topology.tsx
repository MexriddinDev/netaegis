import { useCallback, useEffect, useMemo, useState } from 'react';
import { Link, router } from '@inertiajs/react';
import { Background, Controls, Handle, Position, ReactFlow, ReactFlowProvider, type Edge, type Node, type NodeProps } from '@xyflow/react';
import '@xyflow/react/dist/style.css';
import { Globe, Network, Save, ShieldCheck } from 'lucide-react';
import { AppShell } from '@/components/layout/AppShell';
import { Button } from '@/components/ui/Button';
import { EmptyState } from '@/components/ui/EmptyState';
import { uz } from '@/locales/uz';

type AssetData = { id: number; name: string; type: string; ip_address: string | null; os: string | null; scan_authorized: boolean; map_x: number | null; map_y: number | null; open_findings_count: number; severity_counts: Record<string, number>; segment: { name: string; zone: string; cidr: string | null } | null };
type AssetNode = Node<AssetData, 'asset'>;
type ZoneData = { label: string; cidr: string | null };
type Props = { assets: AssetData[]; canSave: boolean; canScan: boolean };
const zones = ['dmz', 'server', 'lan', 'wifi', 'guest', 'management', 'ot'];
const zoneLabels = uz.topology.zones;
const severityOrder = ['critical', 'high', 'medium', 'low', 'info'];

function severityColor(data: AssetData): string {
    const severity = severityOrder.find((item) => (data.severity_counts[item] ?? 0) > 0);
    return severity ? `var(--sev-${severity})` : data.open_findings_count ? 'var(--line-strong)' : 'var(--success)';
}

function AssetNodeView({ data, selected }: NodeProps<AssetNode>) {
    const severity = severityOrder.find((item) => (data.severity_counts[item] ?? 0) > 0);
    return <div className={`topology-asset${selected ? ' topology-asset-selected' : ''}`} style={{ borderColor: severityColor(data) }}>
        <Handle type="target" position={Position.Top} />
        <span className="topology-asset-icon"><Network size={22} /></span>
        {data.open_findings_count > 0 && <b className={`topology-count severity-${severity ?? 'info'}`}>{data.open_findings_count}</b>}
        <strong title={data.name}>{data.name}</strong><small>{data.ip_address ?? '—'}</small>
        <Handle type="source" position={Position.Bottom} />
    </div>;
}

function ZoneNodeView({ data }: NodeProps<Node<ZoneData, 'zone'>>) {
    return <div className="topology-zone"><Handle type="target" position={Position.Top} /><span className="topology-zone-label">{data.label}{data.cidr && <small>{data.cidr}</small>}</span><Handle type="source" position={Position.Top} id="top" /></div>;
}

function CoreNodeView({ data }: NodeProps<Node<{ label: string }, 'core'>>) {
    return <div className="topology-core"><Handle type="target" position={Position.Bottom} /><ShieldCheck size={20} />{data.label}<Handle type="source" position={Position.Top} /></div>;
}

function InternetNodeView() {
    return <div className="topology-internet"><Handle type="source" position={Position.Bottom} /><Globe size={18} />{uz.topology.internet}</div>;
}

const nodeTypes = { asset: AssetNodeView, zone: ZoneNodeView, core: CoreNodeView, internet: InternetNodeView };

function TopologyCanvas({ assets, canSave, canScan }: Props) {
    const [enabledZones, setEnabledZones] = useState<string[]>(zones);
    const [selectedAsset, setSelectedAsset] = useState<AssetData | null>(null);
    const [dirty, setDirty] = useState(false);
    const grouped = useMemo(() => zones.map((zone) => ({ zone, assets: assets.filter((asset) => asset.segment?.zone === zone) })).filter((group) => group.assets.length > 0), [assets]);
    const buildNodes = useCallback((automatic: boolean): Node[] => {
        const nodes: Node[] = [
            { id: 'internet', type: 'internet', position: { x: 480, y: 20 }, data: { label: uz.topology.internet }, draggable: false },
            { id: 'core', type: 'core', position: { x: 510, y: 145 }, data: { label: uz.topology.core }, draggable: false },
        ];
        grouped.forEach(({ zone, assets: inZone }, column) => {
            const visible = enabledZones.includes(zone);
            const zoneId = `zone-${zone}`;
            const x = 24 + column * 250;
            nodes.push({ id: zoneId, type: 'zone', position: { x, y: 290 }, data: { label: (zoneLabels as Record<string, string>)[zone] ?? zone, cidr: inZone[0]?.segment?.cidr ?? null }, style: { width: 226, height: Math.max(174, 76 + Math.ceil(inZone.length / 3) * 112) }, draggable: false, hidden: !visible });
            inZone.forEach((asset, index) => {
                const offset = automatic || asset.map_x == null || asset.map_y == null ? { x: 12 + (index % 3) * 72, y: 58 + Math.floor(index / 3) * 108 } : { x: asset.map_x, y: asset.map_y };
                nodes.push({ id: `asset-${asset.id}`, type: 'asset', parentId: zoneId, extent: 'parent', position: offset, data: asset, hidden: !visible });
            });
        });
        return nodes;
    }, [enabledZones, grouped]);
    const [nodes, setNodes] = useState<Node[]>(() => buildNodes(false));
    useEffect(() => {
        setNodes((current) => current.map((node) => {
            const zone = node.id.startsWith('zone-') ? node.id.slice(5) : node.type === 'asset' ? (node.data as AssetData).segment?.zone : undefined;
            return zone ? { ...node, hidden: !enabledZones.includes(zone) } : node;
        }));
    }, [enabledZones]);
    const edges = useMemo<Edge[]>(() => grouped.filter(({ zone }) => enabledZones.includes(zone)).map(({ zone }) => ({ id: `edge-core-${zone}`, source: 'core', target: `zone-${zone}`, type: 'smoothstep', style: { stroke: 'var(--line-strong)', strokeWidth: 1.5 } })).concat([{ id: 'edge-internet-core', source: 'internet', target: 'core', type: 'smoothstep', style: { stroke: 'var(--line-strong)', strokeWidth: 1.5 } }]), [enabledZones, grouped]);
    const onNodesChange = useCallback((changes: Parameters<NonNullable<React.ComponentProps<typeof ReactFlow>['onNodesChange']>>[0]) => setNodes((current) => changes.applyTo(current)), []);
    const save = () => {
        const positions = nodes.filter((node): node is AssetNode => node.type === 'asset').map((node) => ({ id: node.data.id, x: node.position.x, y: node.position.y }));
        router.patch('/assets/topology/positions', { positions }, { preserveScroll: true, onSuccess: () => setDirty(false) });
    };
    const nodeClick = (_event: React.MouseEvent, node: Node) => { if (node.type === 'asset') setSelectedAsset(node.data as AssetData); };

    if (assets.length === 0) return <EmptyState title={uz.topology.empty} description={uz.topology.emptyText} action={<Link className="button button-primary" href="/assets">{uz.assets.add}</Link>} />;

    return <div className="topology-page"><div className="topology-toolbar"><div className="topology-zone-filters">{grouped.map(({ zone }) => <button key={zone} className={`topology-filter${enabledZones.includes(zone) ? ' topology-filter-active' : ''}`} onClick={() => setEnabledZones((current) => current.includes(zone) ? current.filter((item) => item !== zone) : [...current, zone])} aria-pressed={enabledZones.includes(zone)}>{(zoneLabels as Record<string, string>)[zone] ?? zone}</button>)}</div><div className="topology-actions"><Button variant="secondary" onClick={() => { setNodes(buildNodes(true)); setDirty(true); }}>{uz.topology.autoLayout}</Button>{canSave && <Button variant="primary" disabled={!dirty} onClick={save}><Save size={15} />{uz.topology.save}</Button>}</div></div>
        <div className="topology-canvas"><ReactFlow nodes={nodes} edges={edges} nodeTypes={nodeTypes} onNodesChange={onNodesChange} onNodeDragStop={() => setDirty(true)} onNodeClick={nodeClick} fitView fitViewOptions={{ padding: .18 }} minZoom={.25} maxZoom={1.6} proOptions={{ hideAttribution: true }}><Background color="var(--line-strong)" gap={20} size={1.2} /><Controls showInteractive={false} /></ReactFlow><div className="topology-legend"><b>{uz.topology.legend}</b>{severityOrder.slice(0,4).map((severity) => <span key={severity}><i className={`severity-dot severity-${severity}`} />{uz.findings.severities[severity as keyof typeof uz.findings.severities]}</span>)}<span><i className="severity-dot topology-clean" />{uz.topology.clean}</span><span><i className="severity-dot topology-unknown" />{uz.topology.unknown}</span></div>
            {selectedAsset && <aside className="topology-details"><button className="topology-details-close" onClick={() => setSelectedAsset(null)} aria-label={uz.actions.close}>×</button><h2>{selectedAsset.name}</h2><p>{uz.assets.types[selectedAsset.type as keyof typeof uz.assets.types] ?? selectedAsset.type} · {selectedAsset.segment?.name ?? '—'}</p><code>{selectedAsset.ip_address ?? '—'}</code><div className="topology-detail-score"><b>{selectedAsset.open_findings_count}</b><span>{uz.topology.openFindings}</span></div><div className="topology-detail-actions"><Link className="button button-secondary button-sm" href={`/assets/${selectedAsset.id}`}>{uz.topology.details}</Link>{canScan && selectedAsset.scan_authorized && <Link className="button button-primary button-sm" href={`/scans/create?asset_id=${selectedAsset.id}`}>{uz.actions.newScan}</Link>}</div></aside>}
        </div>
    </div>;
}

export default function Topology(props: Props) {
    return <AppShell title={uz.navigation.topology}><main className="page-shell topology-shell"><div className="dashboard-heading"><div><h1 className="page-title">{uz.navigation.topology}</h1><p className="body-muted">{uz.topology.description}</p></div></div><ReactFlowProvider><TopologyCanvas {...props} /></ReactFlowProvider></main></AppShell>;
}
