import { useEffect, useState } from 'react';
import { AppShell } from '@/components/layout/AppShell';
import { Button } from '@/components/ui/Button';
import { Card } from '@/components/ui/Card';
import { IconButton } from '@/components/ui/IconButton';
import { EmptyState } from '@/components/ui/EmptyState';
import { SeverityBadge } from '@/components/ui/SeverityBadge';
import { StatusBadge } from '@/components/ui/StatusBadge';
import { Progress } from '@/components/ui/Progress';
import { Avatar } from '@/components/ui/Avatar';
import { Kbd } from '@/components/ui/Kbd';
import { Input } from '@/components/ui/Input';
import { Textarea } from '@/components/ui/Textarea';
import { Select } from '@/components/ui/Select';
import { Checkbox } from '@/components/ui/Checkbox';
import { Switch } from '@/components/ui/Switch';
import { Segmented } from '@/components/ui/Segmented';
import { Tabs } from '@/components/ui/Tabs';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/Table';
import { Skeleton } from '@/components/ui/Skeleton';
import { AssetIcon } from '@/components/ui/AssetIcon';
import { Criticality } from '@/components/ui/Criticality';
import { ZoneBadge } from '@/components/ui/ZoneBadge';
import { GradeBadge } from '@/components/ui/GradeBadge';
import { SlaCountdown } from '@/components/ui/SlaCountdown';
import { RadioGroup } from '@/components/ui/RadioGroup';
import { Modal } from '@/components/ui/Modal';
import { Drawer } from '@/components/ui/Drawer';
import { DropdownMenu } from '@/components/ui/DropdownMenu';
import { Dropzone } from '@/components/ui/Dropzone';
import { Stepper } from '@/components/ui/Stepper';
import { Timeline } from '@/components/ui/Timeline';
import { uz } from '@/locales/uz';
import { Check, Info, Plus, Search, ShieldAlert } from 'lucide-react';

export default function UiGallery() {
    const [reduced, setReduced] = useState(false);
    const [remember, setRemember] = useState(true);
    const [notifications, setNotifications] = useState(false);
    const [range, setRange] = useState('30');
    const [tab, setTab] = useState<'overview' | 'history'>('overview');
    const [severity, setSeverity] = useState('high');
    const [radio, setRadio] = useState('one');
    const [modalOpen, setModalOpen] = useState(false);
    const [drawerOpen, setDrawerOpen] = useState(false);
    const [menuChoice, setMenuChoice] = useState<string>(uz.uiGallery.selected);
    const [sampleText, setSampleText] = useState('');
    const [galleryFiles, setGalleryFiles] = useState<File[]>([]);

    useEffect(() => {
        document.documentElement.classList.toggle('motion-reduced', reduced);
        return () => document.documentElement.classList.remove('motion-reduced');
    }, [reduced]);

    return <AppShell title={uz.uiGallery.title}><div className="page-shell">
        <div className="dashboard-heading"><div><h1 className="page-title">{uz.uiGallery.title}</h1><p className="body-muted">{uz.uiGallery.description}</p></div><label className="filter-control"><input type="checkbox" checked={reduced} onChange={(event) => setReduced(event.target.checked)} />{uz.uiGallery.reducedMotion}</label></div>
        <div className="asset-detail-grid">
            <Card title={uz.uiGallery.buttons}><div className="button-row"><Button variant="primary"><Plus size={16} />{uz.actions.add}</Button><Button variant="secondary">{uz.actions.save}</Button><Button variant="ghost">{uz.actions.cancel}</Button><Button variant="danger"><ShieldAlert size={16} />{uz.assets.remove}</Button><Button disabled>{uz.uiGallery.disabled}</Button><Button loading>{uz.uiGallery.loading}</Button></div></Card>
            <Card title={uz.uiGallery.iconButtons}><div className="button-row"><IconButton label={uz.uiGallery.search}><Search size={17} /></IconButton><IconButton label={uz.uiGallery.confirm}><Check size={17} /></IconButton><IconButton label={uz.uiGallery.information}><Info size={17} /></IconButton></div></Card>
            <Card title={uz.uiGallery.states}><div className="button-row">{Object.keys(uz.findings.severities).map((severity) => <SeverityBadge key={severity} severity={severity as keyof typeof uz.findings.severities} score={severity === 'critical' ? 9.8 : undefined} />)}</div><div className="button-row">{(['new','confirmed','in_progress','retest','closed','risk_accepted','false_positive'] as const).map((status) => <StatusBadge key={status} status={status} />)}</div><div className="button-row"><GradeBadge score={94} /><GradeBadge score={78} /><GradeBadge score={62} /><GradeBadge score={48} /><GradeBadge score={20} /><ZoneBadge zone="dmz" /><ZoneBadge zone="lan" /></div></Card>
            <Card title={uz.uiGallery.formControls}><div className="ui-gallery-form">
                <Input label={uz.findings.name} placeholder={uz.uiGallery.sampleText} hint={uz.uiGallery.sampleHint} value={sampleText} onChange={(event) => setSampleText(event.target.value)} leadingIcon={<Search size={16} />} />
                <Input label={uz.auth.email} type="email" value="xato@" readOnly error={uz.auth.invalid} />
                <Textarea label={uz.findings.descriptionField} hint={uz.uiGallery.sampleHint} value={sampleText} onChange={(event) => setSampleText(event.target.value)} maxLength={120} showCount />
                <Select label={uz.findings.severity} value={severity} onValueChange={setSeverity} options={Object.entries(uz.findings.severities).map(([value, label]) => ({ value, label }))} />
                <div className="button-row"><Checkbox checked={remember} onCheckedChange={(checked) => setRemember(checked === true)} label={uz.auth.remember} /><Switch checked={notifications} onCheckedChange={setNotifications} label={uz.actions.notifications} /></div>
                <RadioGroup label={uz.dashboard.metrics} value={radio} onValueChange={setRadio} options={[{ value: 'one', label: uz.uiGallery.optionOne }, { value: 'two', label: uz.uiGallery.optionTwo }]} />
            </div></Card>
            <Card title={uz.uiGallery.tabs}><Segmented label={uz.dashboard.trend} value={range} onChange={setRange} options={[{ value: '7', label: '7 kun' }, { value: '30', label: '30 kun' }, { value: '90', label: '90 kun' }]} /><Tabs label={uz.assets.tabs} value={tab} onChange={setTab} items={[{ value: 'overview', label: uz.assets.tabLabels.overview, count: 3, content: <p>{uz.uiGallery.optionOne}</p> }, { value: 'history', label: uz.assets.tabLabels.history, content: <p>{uz.uiGallery.optionTwo}</p> }]} /></Card>
            <Card title={uz.uiGallery.stepper}><Stepper steps={[uz.audits.wizardBasic, uz.audits.wizardScope, uz.audits.wizardControls, uz.audits.wizardTeam, uz.audits.wizardReview]} activeStep={2} /></Card>
            <Card title={uz.uiGallery.timeline}><Timeline label={uz.uiGallery.timeline} items={[{ id: 1, title: uz.audits.wizardBasic, description: uz.uiGallery.optionOne, date: new Date(Date.now() - 3600000).toISOString(), icon: <Check size={15} /> }, { id: 2, title: uz.uiGallery.optionTwo, description: uz.uiGallery.sampleHint, date: new Date(Date.now() - 86400000).toISOString(), icon: <Info size={15} /> }]} /></Card>
            <Card title={uz.uiGallery.dropzone}><Dropzone files={galleryFiles} onFilesChange={setGalleryFiles} multiple accept=".pdf,.png,.jpg,.txt" /></Card>
            <Card title={uz.uiGallery.progress}><div className="gallery-progress"><Progress value={68} label={uz.uiGallery.progress} animated /><span>68%</span></div><div className="button-row"><Criticality value={4} /><SlaCountdown dueDate="2099-12-31" /></div></Card>
            <Card title={uz.uiGallery.avatars}><div className="button-row">{['Abduqahhorov Jahongir','Muhammadali Karimov','Dilnoza Rahimova'].map((name) => <Avatar key={name} name={name} />)}<Kbd>Ctrl</Kbd><Kbd>K</Kbd></div></Card>
            <Card title={uz.uiGallery.assetDetails}><div className="button-row">{(['server','router','firewall','camera','database'] as const).map((type) => <AssetIcon key={type} type={type} />)}</div></Card>
            <Card title={uz.uiGallery.table}><Table><TableHeader><TableRow><TableHead>{uz.findings.name}</TableHead><TableHead>{uz.findings.severity}</TableHead></TableRow></TableHeader><TableBody><TableRow><TableCell><b>{uz.uiGallery.sampleText}</b></TableCell><TableCell><SeverityBadge severity="high" /></TableCell></TableRow></TableBody></Table></Card>
            <Card title={uz.uiGallery.dialogs}><div className="button-row"><Button onClick={() => setModalOpen(true)}>{uz.uiGallery.openModal}</Button><Button variant="secondary" onClick={() => setDrawerOpen(true)}>{uz.uiGallery.openDrawer}</Button><DropdownMenu label={uz.uiGallery.menu} trigger={<Button variant="ghost">{uz.uiGallery.menu}</Button>} items={[{ label: uz.uiGallery.optionOne, onSelect: () => setMenuChoice(uz.uiGallery.optionOne) }, { label: uz.uiGallery.optionTwo, onSelect: () => setMenuChoice(uz.uiGallery.optionTwo) }, { label: uz.assets.remove, onSelect: () => setMenuChoice(uz.assets.remove), danger: true, separatorBefore: true }]} /></div><p className="body-muted">{menuChoice}</p></Card>
            <Card title={uz.uiGallery.loadingRows}><div className="ui-skeleton-list"><Skeleton width="72%" height={16} /><Skeleton width="42%" height={12} /><Skeleton width="88%" height={12} /></div></Card>
            <Card title={uz.uiGallery.emptyState}><EmptyState title={uz.assets.empty} description={uz.assets.emptyText} action={<Button variant="primary"><Plus size={16} />{uz.assets.add}</Button>} /></Card>
        </div>
        <Modal open={modalOpen} onOpenChange={setModalOpen} title={uz.uiGallery.openModal} description={uz.uiGallery.sampleHint} footer={<Button variant="primary" onClick={() => setModalOpen(false)}>{uz.actions.close}</Button>}><p>{uz.uiGallery.optionOne}</p></Modal>
        <Drawer open={drawerOpen} onOpenChange={setDrawerOpen} title={uz.uiGallery.openDrawer} footer={<Button variant="primary" onClick={() => setDrawerOpen(false)}>{uz.actions.close}</Button>}><p>{uz.uiGallery.optionTwo}</p></Drawer>
    </div></AppShell>;
}
