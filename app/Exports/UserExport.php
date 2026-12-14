<?php

namespace App\Exports;

use App\Models\User;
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

class UserExport implements FromCollection, WithHeadings, WithMapping, WithStyles, WithColumnWidths, WithTitle, WithEvents
{
    use \App\Exports\Concerns\SanitizesSpreadsheetCells;

    public function __construct(private $data = null) {}

    public function title(): string { return 'Usuarios Olympic SC'; }

    public function collection()
    {
        return $this->data ?? User::with('roles', 'category')->get();
    }

    public function headings(): array
    {
        return [
            ['OLYMPIC SC — DIRECTORIO DE USUARIOS'],
            ['Generado el ' . now()->format('d/m/Y H:i') . ' · Santa Cruz, Bolivia · Jugamos con Propósito'],
            [''],
            ['ID', 'Nombres', 'Ape. Paterno', 'Ape. Materno', 'Username', 'Email', 'CI', 'Rol', 'Categoría', 'Activo', 'Creado'],
        ];
    }

    public function map($u): array
    {
        return $this->sanitizeRow([
            $u->id,
            $u->name,
            $u->apellido_paterno,
            $u->apellido_materno,
            $u->username,
            $u->email,
            $u->ci,
            $u->roles->pluck('name')->implode(', '),
            $u->category->nombre ?? '—',
            $u->is_active ? 'SÍ' : 'NO',
            $u->created_at->format('d/m/Y'),
        ]);
    }

    public function columnWidths(): array
    {
        return ['A' => 7, 'B' => 20, 'C' => 18, 'D' => 18, 'E' => 14, 'F' => 28, 'G' => 14, 'H' => 14, 'I' => 15, 'J' => 10, 'K' => 14];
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

                $sheet->mergeCells('A1:K1');
                $sheet->getRowDimension(1)->setRowHeight(30);
                $sheet->getStyle('A1:K1')->applyFromArray([
                    'font' => ['bold' => true, 'size' => 14, 'color' => ['rgb' => 'FFFFFF']],
                    'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '0F2C59']],
                    'alignment' => ['horizontal' => Alignment::HORIZONTAL_LEFT, 'vertical' => Alignment::VERTICAL_CENTER, 'indent' => 1],
                ]);

                $sheet->mergeCells('A2:K2');
                $sheet->getRowDimension(2)->setRowHeight(20);
                $sheet->getStyle('A2:K2')->applyFromArray([
                    'font' => ['size' => 9, 'italic' => true, 'color' => ['rgb' => '475569']],
                    'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'F1F5F9']],
                    'alignment' => ['horizontal' => Alignment::HORIZONTAL_LEFT, 'vertical' => Alignment::VERTICAL_CENTER, 'indent' => 1],
                    'borders' => ['bottom' => ['borderStyle' => Border::BORDER_MEDIUM, 'color' => ['rgb' => 'DC2626']]],
                ]);
                $sheet->getRowDimension(3)->setRowHeight(8);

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

                        $active = (string) $sheet->getCell("J{$r}")->getValue();
                        if ($active === 'SÍ') {
                            $sheet->getStyle("J{$r}")->applyFromArray([
                                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'ECFDF5']],
                                'font' => ['bold' => true, 'color' => ['rgb' => '065F46']],
                            ]);
                        } elseif ($active === 'NO') {
                            $sheet->getStyle("J{$r}")->applyFromArray([
                                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'FEF2F2']],
                                'font' => ['bold' => true, 'color' => ['rgb' => '991B1B']],
                            ]);
                        }
                    }

                    foreach (['A', 'E', 'G', 'H', 'I', 'J', 'K'] as $col) {
                        $sheet->getStyle("{$col}5:{$col}{$lastRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                    }
                }
            },
        ];
    }
}
