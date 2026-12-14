<?php

namespace App\Exports;

use App\Models\Payment;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithColumnWidths;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;

class PaymentExport implements FromCollection, WithHeadings, WithMapping, WithStyles, WithColumnWidths, WithTitle, WithEvents
{
    use \App\Exports\Concerns\SanitizesSpreadsheetCells;

    public function __construct(private $data = null) {}

    public function title(): string { return 'Pagos Olympic SC'; }

    public function collection()
    {
        return $this->data ?? Payment::with('athlete', 'cobrador')->latest()->get();
    }

    public function headings(): array
    {
        return [
            ['OLYMPIC SC — REPORTE DE PAGOS'],
            ['Generado el ' . now()->format('d/m/Y H:i') . ' · Santa Cruz, Bolivia · Jugamos con Propósito'],
            [''],
            ['ID', 'Atleta', 'CI Atleta', 'Concepto', 'Descripción', 'Mes', 'Monto (Bs.)', 'Método Pago', 'Estado', 'Cobrado Por', 'Fecha'],
        ];
    }

    public function map($p): array
    {
        return $this->sanitizeRow([
            $p->id,
            trim(($p->athlete->nombre ?? '—') . ' ' . ($p->athlete->apellido_paterno ?? '')),
            $p->athlete->ci ?? '—',
            $p->concepto === 'mensualidad' ? 'Mensualidad' : 'Artículo Deportivo',
            $p->descripcion ?? '—',
            $p->mes_correspondiente ?? '—',
            (float) $p->monto,
            strtoupper($p->metodo_pago ?? '—'),
            strtoupper($p->estado_pago ?? '—'),
            trim(($p->cobrador->name ?? 'Sistema') . ' ' . ($p->cobrador->apellido_paterno ?? '')),
            $p->created_at->format('d/m/Y H:i'),
        ]);
    }

    public function columnWidths(): array
    {
        return ['A' => 8, 'B' => 26, 'C' => 14, 'D' => 20, 'E' => 28, 'F' => 12, 'G' => 15, 'H' => 14, 'I' => 12, 'J' => 22, 'K' => 18];
    }

    public function styles(Worksheet $sheet): array
    {
        return [];
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                $sheet = $event->sheet->getDelegate();
                $lastRow = $sheet->getHighestRow();

                // Banner principal
                $sheet->mergeCells('A1:K1');
                $sheet->getRowDimension(1)->setRowHeight(30);
                $sheet->getStyle('A1:K1')->applyFromArray([
                    'font' => ['bold' => true, 'size' => 14, 'color' => ['rgb' => 'FFFFFF']],
                    'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '0F2C59']],
                    'alignment' => ['horizontal' => Alignment::HORIZONTAL_LEFT, 'vertical' => Alignment::VERTICAL_CENTER, 'indent' => 1],
                ]);

                // Subtítulo con franja roja Olympic SC
                $sheet->mergeCells('A2:K2');
                $sheet->getRowDimension(2)->setRowHeight(20);
                $sheet->getStyle('A2:K2')->applyFromArray([
                    'font' => ['size' => 9, 'italic' => true, 'color' => ['rgb' => '475569']],
                    'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'F1F5F9']],
                    'alignment' => ['horizontal' => Alignment::HORIZONTAL_LEFT, 'vertical' => Alignment::VERTICAL_CENTER, 'indent' => 1],
                    'borders' => ['bottom' => ['borderStyle' => Border::BORDER_MEDIUM, 'color' => ['rgb' => 'DC2626']]],
                ]);
                $sheet->getRowDimension(3)->setRowHeight(8);

                // Encabezados de tabla (fila 4)
                $sheet->getRowDimension(4)->setRowHeight(26);
                $sheet->getStyle('A4:K4')->applyFromArray([
                    'font' => ['bold' => true, 'size' => 10, 'color' => ['rgb' => 'FFFFFF']],
                    'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '0F2C59']],
                    'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
                    'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => '1E3F73']]],
                ]);

                $sheet->freezePane('A5');
                $sheet->setAutoFilter("A4:K{$lastRow}");

                if ($lastRow >= 5) {
                    for ($r = 5; $r <= $lastRow; $r++) {
                        $sheet->getRowDimension($r)->setRowHeight(21);
                        $bg = ($r % 2 === 1) ? 'FFFFFF' : 'F8FAFC';
                        $sheet->getStyle("A{$r}:K{$r}")->applyFromArray([
                            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => $bg]],
                            'font' => ['size' => 10, 'color' => ['rgb' => '1E293B']],
                            'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
                            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'E2E8F0']]],
                        ]);
                    }

                    $sheet->getStyle("G5:G{$lastRow}")->getNumberFormat()->setFormatCode('"Bs. "#,##0.00');
                    $sheet->getStyle("G5:G{$lastRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
                    foreach (['A', 'C', 'F', 'H', 'I', 'K'] as $col) {
                        $sheet->getStyle("{$col}5:{$col}{$lastRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                    }

                    // Fila Total General
                    $totalRow = $lastRow + 1;
                    $sheet->getRowDimension($totalRow)->setRowHeight(26);
                    $sheet->mergeCells("A{$totalRow}:F{$totalRow}");
                    $sheet->setCellValue("A{$totalRow}", 'TOTAL GENERAL COBRADO:');
                    $sheet->setCellValue("G{$totalRow}", "=SUM(G5:G{$lastRow})");
                    $sheet->getStyle("A{$totalRow}:K{$totalRow}")->applyFromArray([
                        'font' => ['bold' => true, 'size' => 11, 'color' => ['rgb' => 'FFFFFF']],
                        'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '0F2C59']],
                        'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
                    ]);
                    $sheet->getStyle("A{$totalRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
                    $sheet->getStyle("G{$totalRow}")->getNumberFormat()->setFormatCode('"Bs. "#,##0.00');
                    $sheet->getStyle("G{$totalRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
                }
            },
        ];
    }
}
