<?php

namespace App\Exports\Certificate;

use Illuminate\Contracts\View\View;
use Maatwebsite\Excel\Concerns\FromView;

use PhpOffice\PhpSpreadsheet\Cell\Cell;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use Maatwebsite\Excel\Concerns\WithCustomValueBinder;
use PhpOffice\PhpSpreadsheet\Cell\DefaultValueBinder;

use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;

use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Events\AfterSheet;

class DataCertificateExport extends DefaultValueBinder implements FromView, WithCustomValueBinder, WithStyles, WithEvents
{
    public function __construct($items)
    {
        $this->items = $items;
    }

    public function view(): View
    {
        return view('exports.certificate.data_certificate', [
            'items' => $this->items,
        ]);
    }

    public function bindValue(Cell $cell, $value)
    {
        if (in_array($cell->getColumn(), ['B'])) {
            $cell->setValueExplicit($value, DataType::TYPE_STRING);

            return true;
        }

        // else return default behavior
        return parent::bindValue($cell, $value);
    }

    public function styles(Worksheet $sheet)
    {
        $row = $sheet->getHighestRow();
        $column = $sheet->getHighestColumn();
        $cellRange = 'A4:'.$column.$row;
        // $sheet->getStyle($cellRange)->getAlignment()->setWrapText(true);
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function(AfterSheet $event) {
    
                $event->sheet->getDelegate()->freezePane('A5');

                $to = $event->sheet->getDelegate()->getHighestRowAndColumn();
                $cellRange = 'A4:'.$to['column'].$to['row'];
                $styleArray = [
                    'borders' => [
                        'allBorders' => [
                            'borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN
                        ],
                    ],
                ];
                $event->sheet->getDelegate()->getStyle($cellRange)->applyFromArray($styleArray);
            },
        ];
    }
}
