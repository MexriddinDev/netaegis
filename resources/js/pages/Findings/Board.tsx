import { useState } from 'react';
import { Link, router } from '@inertiajs/react';
import { DndContext, PointerSensor, KeyboardSensor, useSensor, useSensors, useDroppable, type DragEndEvent } from '@dnd-kit/core';
import { SortableContext, sortableKeyboardCoordinates, useSortable, verticalListSortingStrategy } from '@dnd-kit/sortable';
import { CSS } from '@dnd-kit/utilities';
import { Filter, GripVertical } from 'lucide-react';
import { AppShell } from '@/components/layout/AppShell';
import { Card } from '@/components/ui/Card';
import { Button } from '@/components/ui/Button';
import { EmptyState } from '@/components/ui/EmptyState';
import { SeverityBadge } from '@/components/ui/SeverityBadge';
import { uz } from '@/locales/uz';

type Status = 'new' | 'confirmed' | 'in_progress' | 'retest';
type Finding = { id: number; code: string; title: string; severity: keyof typeof uz.findings.severities; status: Status; due_date: string | null; assets: Array<{ id: number; name: string }>; assignee: { id: number; name: string } | null };
type Props = { findings: Finding[]; filters: { mine?: boolean | string; severity?: string }; canManage: boolean; isEngineer: boolean; currentUserId: number };
const columns: Status[] = ['new', 'confirmed', 'in_progress', 'retest'];

function FindingCard({ finding, movable }: { finding: Finding; movable: boolean }) {
    const { attributes, listeners, setNodeRef, transform, transition, isDragging } = useSortable({ id: finding.id, disabled: !movable });
    return <article ref={setNodeRef} style={{ transform: CSS.Transform.toString(transform), transition }} className={`board-card${isDragging ? ' board-card-dragging' : ''}`}>
        <div className="board-card-top"><SeverityBadge severity={finding.severity} size="sm" />{movable && <button className="board-grip" type="button" aria-label={uz.findings.board} {...attributes} {...listeners}><GripVertical size={17} /></button>}</div>
        <Link href={`/findings/${finding.id}`} className="board-card-title">{finding.title}</Link>
        <small className="audit-code">{finding.code}</small>
        <div className="board-card-meta"><span>{finding.assets.map((asset) => asset.name).join(', ') || '—'}</span><span>{finding.due_date ?? '—'}</span></div>
        <div className="board-card-footer"><span>{finding.assignee?.name ?? '—'}</span><span>{uz.findings.severities[finding.severity]}</span></div>
    </article>;
}

export default function Board({ findings, filters, canManage, isEngineer, currentUserId }: Props) {
    const [mine, setMine] = useState(Boolean(filters.mine));
    const [severity, setSeverity] = useState(filters.severity ?? '');
    const sensors = useSensors(useSensor(PointerSensor, { activationConstraint: { distance: 6 } }), useSensor(KeyboardSensor, { coordinateGetter: sortableKeyboardCoordinates }));
    const groups = Object.fromEntries(columns.map((status) => [status, findings.filter((finding) => finding.status === status)])) as Record<Status, Finding[]>;

    function applyFilters(nextMine = mine, nextSeverity = severity) {
        router.get('/findings/board', { mine: nextMine ? '1' : undefined, severity: nextSeverity || undefined }, { preserveState: true, replace: true });
    }

    function onDragEnd(event: DragEndEvent) {
        const { active, over } = event;
        if (!over) return;
        const finding = findings.find((item) => item.id === Number(active.id));
        const overFinding = findings.find((item) => item.id === Number(over.id));
        const target = (columns.includes(String(over.id) as Status) ? String(over.id) : overFinding?.status) as Status | undefined;
        if (!finding || !target || !columns.includes(target) || target === finding.status) return;
        const allowed = canManage
            ? ({ new: ['confirmed'], confirmed: ['in_progress'], in_progress: ['retest', 'confirmed'], retest: ['in_progress'] } as Record<Status, string[]>)[finding.status].includes(target)
            : isEngineer && finding.assignee?.id === currentUserId && (finding.status === 'confirmed' && target === 'in_progress' || finding.status === 'in_progress' && target === 'retest');
        if (!allowed) return;
        const needsReason = target === 'retest' || target === 'in_progress' && finding.status === 'retest';
        const reason = needsReason ? window.prompt(uz.findings.reasonPrompt) : '';
        if (needsReason && !reason?.trim()) return;
        router.post(`/findings/${finding.id}/transition`, { status: target, reason: reason ?? '' }, { preserveScroll: true, onError: () => window.alert(uz.findings.transitionFailed) });
    }

    return <AppShell title={uz.navigation.board}><main className="page-shell">
        <div className="dashboard-heading"><div><h1 className="page-title">{uz.findings.board}</h1><p className="body-muted">{uz.findings.dropHint}</p></div><Link href="/findings" className="text-link">{uz.navigation.findings}</Link></div>
        <Card><div className="filter-row board-filters"><label className="board-filter"><input type="checkbox" checked={mine} onChange={(event) => { const value = event.target.checked; setMine(value); applyFilters(value); }} />{mine ? uz.findings.mine : uz.findings.all}</label><label>{uz.findings.severity}<select value={severity} onChange={(event) => { setSeverity(event.target.value); applyFilters(mine, event.target.value); }}><option value="">{uz.actions.clearFilters}</option>{Object.entries(uz.findings.severities).map(([key, label]) => <option key={key} value={key}>{label}</option>)}</select></label><Filter size={17} aria-hidden="true" /></div></Card>
        {findings.length === 0 ? <EmptyState title={uz.findings.empty} description={uz.findings.description} /> : <DndContext sensors={sensors} onDragEnd={onDragEnd}><div className="board-columns">{columns.map((status) => <section className="board-column" key={status} aria-label={uz.findings.boardColumns[status]}><header className="board-column-header"><h2>{uz.findings.boardColumns[status]}</h2><span className="board-count">{groups[status].length}</span></header><SortableContext items={groups[status].map((finding) => finding.id)} strategy={verticalListSortingStrategy}><ColumnDrop id={status}>{groups[status].length === 0 ? <p className="board-empty">{uz.findings.empty}</p> : groups[status].map((finding) => <FindingCard key={finding.id} finding={finding} movable={canManage || isEngineer && finding.assignee?.id === currentUserId} />)}</ColumnDrop></SortableContext></section>)}</div></DndContext>}
        <Button variant="secondary" onClick={() => { setMine(false); setSeverity(''); applyFilters(false, ''); }}>{uz.actions.clearFilters}</Button>
    </main></AppShell>;
}

function ColumnDrop({ id, children }: { id: Status; children: React.ReactNode }) {
    const { setNodeRef, isOver } = useDroppable({ id });
    return <div ref={setNodeRef} className={`board-column-drop${isOver ? ' board-drop-active' : ''}`}>{children}</div>;
}
