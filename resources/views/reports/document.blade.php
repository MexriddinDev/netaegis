<!DOCTYPE html>
<html lang="uz">
<head>
    <meta charset="utf-8">
    <title>{{ $report->title }}</title>
    <style>
        @page { margin: 28mm 18mm 22mm; }
        body { font-family: DejaVu Sans, sans-serif; color: #142237; font-size: 10px; line-height: 1.55; }
        header { border-bottom: 3px solid #2350e8; padding-bottom: 16px; margin-bottom: 22px; }
        .brand { color: #2350e8; font-size: 11px; font-weight: bold; letter-spacing: 2px; text-transform: uppercase; }
        h1 { margin: 8px 0 4px; font-size: 23px; line-height: 1.25; }
        h2 { margin: 22px 0 8px; font-size: 14px; }
        .muted { color: #58677b; }
        .summary { width: 100%; border-collapse: collapse; margin: 16px 0; }
        .summary td { width: 25%; padding: 11px; border: 1px solid #dce3ec; background: #f4f7fb; }
        .summary strong { display: block; font-size: 19px; color: #2350e8; }
        table.findings { width: 100%; border-collapse: collapse; }
        .findings th { padding: 8px 6px; background: #101b2e; color: white; text-align: left; }
        .findings td { padding: 8px 6px; border-bottom: 1px solid #dce3ec; vertical-align: top; }
        .finding { page-break-inside: avoid; }
        .severity { font-weight: bold; }
        .critical, .high { color: #b4182f; }
        .medium { color: #8a5c00; }
        footer { position: fixed; left: 0; right: 0; bottom: -13mm; border-top: 1px solid #dce3ec; padding-top: 5px; color: #6b7788; font-size: 8px; }
        .page-number:after { content: counter(page); }
    </style>
</head>
<body>
<header>
    <div class="brand">NetAegis · {{ config('app.name') }}</div>
    <h1>{{ $report->title }}</h1>
    <div class="muted">{{ $report->audit?->title ?? 'Tashkilot bo‘yicha umumiy hisobot' }}</div>
    <div class="muted">Tayyorlangan: {{ $generatedAt->timezone('Asia/Tashkent')->format('d.m.Y H:i') }} · Maxfiy</div>
</header>

<h2>Qisqacha ma‘lumot</h2>
<p>{{ $audit?->title ?? 'Umumiy audit' }} doirasida {{ $assetCount }} ta aktiv va {{ $controlCount }} ta nazorat tekshirildi. Umumiy xavfsizlik bali — {{ $score }}/100 ({{ $grade }} daraja). Jami {{ $findings->count() }} ta ochiq zaiflik aniqlandi: {{ $findings->where('severity','critical')->count() }} tasi kritik, {{ $findings->where('severity','high')->count() }} tasi yuqori jiddiylikda.</p>
<p>{{ $summary }}</p>
@if($findings->where('severity','critical')->isNotEmpty())<p>Kritik jiddiylikdagi {{ $findings->where('severity','critical')->count() }} ta zaiflikni birinchi navbatda, {{ $criticalSlaDays }} kun ichida bartaraf etish tavsiya etiladi.</p>@elseif($findings->where('severity','high')->isEmpty())<p>Kritik va yuqori jiddiylikdagi ochiq zaiflik aniqlanmadi.</p>@endif
@if($findings->filter(fn ($finding) => $finding->due_date?->isPast())->isNotEmpty())<p>{{ $findings->filter(fn ($finding) => $finding->due_date?->isPast())->count() }} ta zaiflikning tuzatish muddati o‘tib ketgan.</p>@endif
@if($audit && $controlCount > 0)<p>Tekshirilgan nazoratlarning {{ (int) round($controlCounts['compliant'] / $controlTotal * 100) }}% i talabga to‘liq mos, {{ (int) round($controlCounts['partial'] / $controlTotal * 100) }}% i qisman mos, {{ (int) round($controlCounts['non_compliant'] / $controlTotal * 100) }}% i mos emas.</p>@endif
<table class="summary"><tr>
    <td><span class="muted">Ochiq topilmalar</span><strong>{{ $findings->count() }}</strong></td>
    <td><span class="muted">Kritik</span><strong>{{ $findings->where('severity','critical')->count() }}</strong></td>
    <td><span class="muted">Yuqori</span><strong>{{ $findings->where('severity','high')->count() }}</strong></td>
    <td><span class="muted">Muddati o‘tgan</span><strong>{{ $findings->filter(fn ($finding) => $finding->due_date?->isPast())->count() }}</strong></td>
</tr></table>

<h2>Topilmalar va tavsiyalar</h2>
@forelse($findings as $finding)
    <section class="finding">
        <table class="findings">
            <thead><tr><th style="width:20%">{{ $finding->code }}</th><th>{{ $finding->title }}</th><th style="width:16%">{{ strtoupper($finding->severity) }}</th></tr></thead>
            <tbody>
                <tr><td colspan="3"><strong>Tavsif:</strong> {{ $finding->description }}</td></tr>
                <tr><td colspan="3"><strong>Tavsiya:</strong> {{ $finding->recommendation }}</td></tr>
                <tr><td colspan="3"><strong>Aktivlar:</strong> {{ $finding->assets->pluck('name')->implode(', ') ?: 'Belgilanmagan' }} · <strong>Mas‘ul:</strong> {{ $finding->assignee?->name ?? 'Belgilanmagan' }} · <strong>Muddat:</strong> {{ $finding->due_date?->format('d.m.Y') ?? 'Belgilanmagan' }}</td></tr>
            </tbody>
        </table>
        <br>
    </section>
@empty
    <p>Ushbu hisobot doirasida ochiq zaiflik topilmadi.</p>
@endforelse
<h2>Keyingi qadamlar</h2>
<ul>@foreach($nextSteps as $step)<li>{{ $step }}</li>@endforeach</ul>
<footer>NetAegis · {{ $report->title }} <span style="float:right">Sahifa <span class="page-number"></span></span></footer>
</body>
</html>
