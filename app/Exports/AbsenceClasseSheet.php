<?php
namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class AbsenceClasseSheet implements FromArray, WithTitle, WithHeadings, WithStyles
{
    protected $classe;
    protected $stagiaires;

    public function __construct($classe, $stagiaires)
    {
        $this->classe     = $classe;
        $this->stagiaires = $stagiaires;
    }

    public function title(): string
    {
        return substr($this->classe, 0, 31);
    }

    public function headings(): array
    {
        return ['Stagiaire', 'Seances', 'Heures', '% Absence', 'Statut'];
    }

    public function array(): array
    {
        $rows = [];
        foreach ($this->stagiaires as $s) {
            $statut = $s->pourcentage > 10 ? 'A risque' : ($s->pourcentage > 7 ? 'Attention' : 'Normal');
            $rows[] = [
                $s->nom,
                $s->seances,
                $s->heures . 'h',
                $s->pourcentage . '%',
                $statut
            ];
        }

        $rows[] = [];
        $rows[] = [
            'MOYENNE CLASSE',
            round($this->stagiaires->avg('seances'), 1),
            round($this->stagiaires->avg('heures'), 1) . 'h',
            round($this->stagiaires->avg('pourcentage'), 2) . '%',
            ''
        ];

        return $rows;
    }

    public function styles(Worksheet $sheet)
    {
        return [
            1 => ['font' => ['bold' => true, 'size' => 12]],
        ];
    }
}