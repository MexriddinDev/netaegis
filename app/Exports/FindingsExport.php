<?php

declare(strict_types=1);

namespace App\Exports;

use App\Models\Finding;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Events\AfterSheet;

final class FindingsExport implements FromCollection, ShouldAutoSize, WithEvents, WithHeadings
{
    /** @param Collection<int,Finding> $findings */
    public function __construct(private readonly Collection $findings) {}

    public function collection(): Collection
    {
        return $this->findings->map(fn (Finding $finding) => [
            $finding->code, $finding->title, $finding->severity, $finding->status, $finding->cvss_score,
            $finding->assets->pluck('name')->implode(', '), $finding->assignee?->name, $finding->due_date?->toDateString(), $finding->recommendation,
        ]);
    }

    public function headings(): array
    {
        return ['Kod', 'Sarlavha', 'Jiddiylik', 'Holat', 'CVSS', 'Aktivlar', 'Mas‘ul', 'Muddat', 'Tavsiya'];
    }

    public function registerEvents(): array
    {
        return [AfterSheet::class => function (AfterSheet $event): void {
            $lastColumn = $event->sheet->getDelegate()->getHighestColumn();
            $lastRow = $event->sheet->getDelegate()->getHighestRow();
            $event->sheet->setAutoFilter("A1:{$lastColumn}{$lastRow}");
        }];
    }
}
