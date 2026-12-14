<?php

namespace App\Exports;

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

class ReportExport implements FromCollection, WithHeadings, WithMapping, WithStyles, WithColumnWidths, WithTitle, WithEvents
{
    use \App\Exports\Concerns\SanitizesSpreadsheetCells;

    protected $pagos;
    protected $rango;
    protected $metodo;

    public function __construct($pagos, $rango, $metodo)
    {
        $this->pagos = $pagos;
        $this->rango = mb_strtoupper($rango);
        $this->metodo = mb_strtoupper($metodo);
    }

    public function title(): string
    {
        return 'Reporte Financiero';
    }

    public function collection()
    {
        return $this->pagos;
    }

    public function headings(): array
    {
        return [
            ['OLYMPIC SC — REPORTE FINANCIERO'],
            ['Periodo: ' . $this->rango . ' · Método: ' . $this->metodo . ' · Emitido: ' . now()->format('d/m/Y H:i')],
            [''],
            [
                'ID',
                'Fecha',
                'Atleta',
                'C.I.',
                'Categoría',
                'Concepto',
                'Mes',
                'Descripción',
                'Método',
                'Total (Bs.)',
            ],
        ];
    }

    public function map($pago): array
    {
        return $this->sanitizeRow([
            $pago->id,
            $pago->created_at->format('d/m/Y H:i'),
            trim(($pago->athlete->nombre ?? '—') . ' ' . ($pago->athlete->apellido_paterno ?? '') . ' ' . ($pago->athlete->apellido_materno ?? '')),
            $pago->athlete->ci ?? '—',
            $pago->athlete->category->nombre ?? 'Sin categoría',
            $pago->concepto === 'mensualidad' ? 'Mensualidad' : 'Artículo Deportivo',
            $pago->mes_correspondiente ?? '—',
            $pago->descripcion ?? '—',
            strtoupper($pago->metodo_pago ?? '—'),
            (float) $pago->monto,
        ]);
    }

    public function columnWidths(): array
    {
        return [
            'A' => 10,
            'B' => 18,
            'C' => 30,
            'D' => 14,
            'E' => 16,
            'F' => 20,
            'G' => 12,
            'H' => 28,
            'I' => 14,
            'J' => 16,
        ];
    }

    public function styles(Worksheet $sheet)
    {
        return [];
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                $sheet = $event->sheet->getDelegate();
                $lastRow = $sheet->getHighestRow();

                $sheet->mergeCells('A1:J1');
                $sheet->getRowDimension(1)->setRowHeight(30);
                $sheet->getStyle('A1:J1')->applyFromArray([
                    'font' => ['bold' => true, 'size' => 14, 'color' => ['rgb' => 'FFFFFF']],
                    'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '0F2C59']],
                    'alignment' => ['horizontal' => Alignment::HORIZONTAL_LEFT, 'vertical' => Alignment::VERTICAL_CENTER, 'indent' => 1],
                ]);

                $sheet->mergeCells('A2:J2');
                $sheet->getRowDimension(2)->setRowHeight(20);
                $sheet->getStyle('A2:J2')->applyFromArray([
                    'font' => ['size' => 9, 'italic' => true, 'color' => ['rgb' => '475569']],
                    'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'F1F5F9']],
                    'alignment' => ['horizontal' => Alignment::HORIZONTAL_LEFT, 'vertical' => Alignment::VERTICAL_CENTER, 'indent' => 1],
                    'borders' => ['bottom' => ['borderStyle' => Border::BORDER_MEDIUM, 'color' => ['rgb' => 'DC2626']]],
                ]);
                $sheet->getRowDimension(3)->setRowHeight(8);

                $sheet->getRowDimension(4)->setRowHeight(26);
                $sheet->getStyle('A4:J4')->applyFromArray([
                    'font' => ['bold' => true, 'size' => 10, 'color' => ['rgb' => 'FFFFFF']],
                    'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '0F2C59']],
                    'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
                    'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => '1E3F73']]],
                ]);

                $sheet->freezePane('A5');
                $sheet->setAutoFilter("A4:J{$lastRow}");

                if ($lastRow >= 5) {
                    for ($r = 5; $r <= $lastRow; $r++) {
                        $sheet->getRowDimension($r)->setRowHeight(21);
                        $bg = ($r % 2 === 1) ? 'FFFFFF' : 'F8FAFC';
                        $sheet->getStyle("A{$r}:J{$r}")->applyFromArray([
                            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => $bg]],
                            'font' => ['size' => 10, 'color' => ['rgb' => '1E293B']],
                            'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
                            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'E2E8F0']]],
                        ]);
                    }

                    $sheet->getStyle("J5:J{$lastRow}")->getNumberFormat()->setFormatCode('"Bs. "#,##0.00');
                    $sheet->getStyle("J5:J{$lastRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
                    foreach (['A', 'B', 'D', 'E', 'G', 'I'] as $col) {
                        $sheet->getStyle("{$col}5:{$col}{$lastRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                    }

                    // Fila de Total General
                    $totalRow = $lastRow + 1;
                    $sheet->getRowDimension($totalRow)->setRowHeight(26);
                    $sheet->mergeCells("A{$totalRow}:I{$totalRow}");
                    $sheet->setCellValue("A{$totalRow}", 'TOTAL GENERAL DEL REPORTE:');
                    $sheet->setCellValue("J{$totalRow}", "=SUM(J5:J{$lastRow})");
                    $sheet->getStyle("A{$totalRow}:J{$totalRow}")->applyFromArray([
                        'font' => ['bold' => true, 'size' => 11, 'color' => ['rgb' => 'FFFFFF']],
                        'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '0F2C59']],
                        'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
                    ]);
                    $sheet->getStyle("A{$totalRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
                    $sheet->getStyle("J{$totalRow}")->getNumberFormat()->setFormatCode('"Bs. "#,##0.00');
                    $sheet->getStyle("J{$totalRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
                }
            },
        ];
    }
}
