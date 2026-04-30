<?php
namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class AbsenceRecapSheet implements FromArray, WithTitle, WithHeadings, WithStyles
{
    protected $grouped;

    public function __construct($grouped)
    {
        $this->grouped = $grouped;
    }

    public function title(): string
    {
        return 'Recapitulatif';
    }

    public function headings(): array
    {
        return ['Classe', 'Effectif', 'Moy. Heures', '% Absence Moyen', 'Statut'];
    }

    public function array(): array
    {
        $rows      = [];
        $totalPct  = 0;
        $nbClasses = 0;

        foreach ($this->grouped as $classe => $stagiaires) {
            $pct    = round($stagiaires->avg('pourcentage'), 2);
            $statut = $pct > 10 ? 'A risque' : ($pct > 7 ? 'Attention' : 'Normal');

            $rows[] = [
                $classe,
                $stagiaires->count(),
                round($stagiaires->avg('heures'), 1) . 'h',
                $pct . '%',
                $statut
            ];

            $totalPct += $pct;
            $nbClasses++;
        }

        $moyPct = $nbClasses > 0 ? round($totalPct / $nbClasses, 2) : 0;
        $statut = $moyPct > 10 ? 'A risque' : ($moyPct > 7 ? 'Attention' : 'Normal');
        $rows[] = [];
        $rows[] = ['MOYENNE GENERALE', '', '', $moyPct . '%', $statut];

        return $rows;
    }

    public function styles(Worksheet $sheet)
    {
        return [
            1 => ['font' => ['bold' => true, 'size' => 12]],
        ];
    }
}