<?php
namespace App\Exports;

use App\Models\Absence;
use App\Models\MasseHoraire;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Fill;

class AbsenceExport
{
    public function download()
    {
        $spreadsheet   = new Spreadsheet();
        $grouped       = Absence::orderBy('pourcentage', 'desc')->get()->groupBy('classe');
        $masseHoraires = MasseHoraire::pluck('volume_horaire', 'classe');
        $firstSheet    = true;

        foreach ($grouped as $classe => $stagiaires) {
            if ($firstSheet) {
                $sheet = $spreadsheet->getActiveSheet();
                $sheet->setTitle(substr($classe, 0, 31));
                $firstSheet = false;
            } else {
                $sheet = $spreadsheet->createSheet();
                $sheet->setTitle(substr($classe, 0, 31));
            }

            $volume = $masseHoraires[$classe] ?? 480;

            $sheet->setCellValue('A1', 'Stagiaire');
            $sheet->setCellValue('B1', 'Seances');
            $sheet->setCellValue('C1', 'Heures');
            $sheet->setCellValue('D1', 'Masse Horaire');
            $sheet->setCellValue('E1', '% Absence');
            $sheet->setCellValue('F1', 'Statut');
            $sheet->getStyle('A1:F1')->getFont()->setBold(true)->setSize(12);
            $sheet->getStyle('A1:F1')->getFill()
                  ->setFillType(Fill::FILL_SOLID)
                  ->getStartColor()->setRGB('DBEAFE');

            $row = 2;
            foreach ($stagiaires as $s) {
                $statut = $s->pourcentage > 10 ? 'A risque' : ($s->pourcentage > 7 ? 'Attention' : 'Normal');
                $color  = $s->pourcentage > 10 ? 'FEE2E2' : ($s->pourcentage > 7 ? 'FEF3C7' : 'DCFCE7');
                $sheet->setCellValue('A' . $row, $s->nom);
                $sheet->setCellValue('B' . $row, $s->seances);
                $sheet->setCellValue('C' . $row, $s->heures . 'h');
                $sheet->setCellValue('D' . $row, $volume . 'h');
                $sheet->setCellValue('E' . $row, $s->pourcentage . '%');
                $sheet->setCellValue('F' . $row, $statut);
                $sheet->getStyle('F' . $row)->getFill()
                      ->setFillType(Fill::FILL_SOLID)
                      ->getStartColor()->setRGB($color);
                $row++;
            }

            $row++;
            $sheet->setCellValue('A' . $row, 'MOYENNE CLASSE');
            $sheet->setCellValue('B' . $row, round($stagiaires->avg('seances'), 1));
            $sheet->setCellValue('C' . $row, round($stagiaires->avg('heures'), 1) . 'h');
            $sheet->setCellValue('D' . $row, $volume . 'h');
            $sheet->setCellValue('E' . $row, round($stagiaires->avg('pourcentage'), 2) . '%');
            $sheet->getStyle('A' . $row . ':F' . $row)->getFont()->setBold(true);
            $sheet->getStyle('A' . $row . ':F' . $row)->getFill()
                  ->setFillType(Fill::FILL_SOLID)
                  ->getStartColor()->setRGB('F3F4F6');

            foreach (range('A', 'F') as $col) {
                $sheet->getColumnDimension($col)->setAutoSize(true);
            }
        }

        // Feuille recap
        $recap = $spreadsheet->createSheet();
        $recap->setTitle('Recapitulatif');
        $recap->setCellValue('A1', 'Classe');
        $recap->setCellValue('B1', 'Effectif');
        $recap->setCellValue('C1', 'Moy. Heures');
        $recap->setCellValue('D1', 'Masse Horaire');
        $recap->setCellValue('E1', '% Absence Moyen');
        $recap->setCellValue('F1', 'Statut');
        $recap->getStyle('A1:F1')->getFont()->setBold(true)->setSize(12);
        $recap->getStyle('A1:F1')->getFill()
              ->setFillType(Fill::FILL_SOLID)
              ->getStartColor()->setRGB('DBEAFE');

        $row       = 2;
        $totalPct  = 0;
        $nbClasses = 0;

        foreach ($grouped as $classe => $stagiaires) {
            $pct    = round($stagiaires->avg('pourcentage'), 2);
            $volume = $masseHoraires[$classe] ?? 480;
            $statut = $pct > 10 ? 'A risque' : ($pct > 7 ? 'Attention' : 'Normal');
            $color  = $pct > 10 ? 'FEE2E2' : ($pct > 7 ? 'FEF3C7' : 'DCFCE7');
            $recap->setCellValue('A' . $row, $classe);
            $recap->setCellValue('B' . $row, $stagiaires->count());
            $recap->setCellValue('C' . $row, round($stagiaires->avg('heures'), 1) . 'h');
            $recap->setCellValue('D' . $row, $volume . 'h');
            $recap->setCellValue('E' . $row, $pct . '%');
            $recap->setCellValue('F' . $row, $statut);
            $recap->getStyle('F' . $row)->getFill()
                  ->setFillType(Fill::FILL_SOLID)
                  ->getStartColor()->setRGB($color);
            $totalPct += $pct;
            $nbClasses++;
            $row++;
        }

        $row++;
        $moyPct = $nbClasses > 0 ? round($totalPct / $nbClasses, 2) : 0;
        $statut = $moyPct > 10 ? 'A risque' : ($moyPct > 7 ? 'Attention' : 'Normal');
        $recap->setCellValue('A' . $row, 'MOYENNE GENERALE');
        $recap->setCellValue('E' . $row, $moyPct . '%');
        $recap->setCellValue('F' . $row, $statut);
        $recap->getStyle('A' . $row . ':F' . $row)->getFont()->setBold(true);
        $recap->getStyle('A' . $row . ':F' . $row)->getFill()
              ->setFillType(Fill::FILL_SOLID)
              ->getStartColor()->setRGB('F3F4F6');

        foreach (range('A', 'F') as $col) {
            $recap->getColumnDimension($col)->setAutoSize(true);
        }

        $writer   = new Xlsx($spreadsheet);
        $filename = 'rapport_absences_' . date('Y-m-d') . '.xlsx';

        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="' . $filename . '"');
        header('Cache-Control: max-age=0');

        $writer->save('php://output');
        exit;
    }
}