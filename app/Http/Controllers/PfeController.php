<?php
namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Pfe;

class PfeController extends Controller
{
    public function index(Request $request)
    {
        $annee_filtre      = $request->input('annee_filtre');
        $classe_filtre     = $request->input('classe_filtre');
        $affichage_cache   = $request->input('affichage') === 'cache';
        $classes_importees = session('classes_importees_pfe', []);

        $anneesDisponibles  = Pfe::distinct()->pluck('annee_scolaire')->filter()->values();
        $classesDisponibles = Pfe::distinct()->pluck('classe')->filter()->values();

        if ($affichage_cache && !$annee_filtre) {
            $pfes = collect();
            return view('pfe.index', compact(
                'pfes', 'annee_filtre', 'classe_filtre',
                'anneesDisponibles', 'classesDisponibles'
            ));
        }

        if (!$annee_filtre) {
            $pfes = collect();
            return view('pfe.index', compact(
                'pfes', 'annee_filtre', 'classe_filtre',
                'anneesDisponibles', 'classesDisponibles'
            ));
        }

        $query = Pfe::orderBy('classe')->orderBy('avancement', 'asc');
        if ($annee_filtre)  $query->where('annee_scolaire', $annee_filtre);
        if ($classe_filtre) $query->where('classe', $classe_filtre);
        $pfes = $query->get();

        if (!empty($classes_importees) && !$classe_filtre) {
            $pfes = $pfes->filter(function($p) use ($classes_importees) {
                return in_array($p->classe, $classes_importees);
            })->values();
        }

        return view('pfe.index', compact(
            'pfes', 'annee_filtre', 'classe_filtre',
            'anneesDisponibles', 'classesDisponibles'
        ));
    }

    public function import(Request $request)
    {
        $request->validate([
            'fichier'      => 'required|file',
            'annee_import' => 'required',
        ]);

        $fichier      = $request->file('fichier');
        $annee_saisie = $request->input('annee_import', '2025-2026');
        $periode      = $request->input('periode_import', '');

        $originalName = $fichier->getClientOriginalName();
        $filename     = time() . '_' . $originalName;
        $fichier->storeAs('uploads', $filename);
        $fullPath = storage_path('app/private/uploads/' . $filename);
        $fullPath = str_replace('/', DIRECTORY_SEPARATOR, $fullPath);

        $cmd    = "chcp 65001 > nul && python \"" . base_path('python/pfe_reader.py') . "\" \"$fullPath\" 2>&1";
        $output = shell_exec($cmd);

        $jsonLine = '';
        foreach (explode("\n", trim($output)) as $line) {
            $line = trim($line);
            if (str_starts_with($line, '{')) {
                $jsonLine = $line;
                break;
            }
        }

        $result = json_decode($jsonLine, true);

        if (!$result || isset($result['erreur']) || !isset($result['classes'])) {
            return redirect('/pfe?affichage=cache')
                ->with('warnings', ['Erreur traitement fichier — ' . ($result['erreur'] ?? 'Verifiez le fichier.')]);
        }

        $succes = [];

        foreach ($result['classes'] as $classe_data) {
            $classe = $classe_data['classe'];
            $type   = $classe_data['type'];

            Pfe::where('classe', $classe)
               ->where('annee_scolaire', $annee_saisie)
               ->when($periode, fn($q) => $q->where('periode', $periode))
               ->delete();

            foreach ($classe_data['etudiants'] as $e) {
                Pfe::create([
                    'nom'            => $e['nom'],
                    'classe'         => $classe,
                    'type'           => $type,
                    'annee_scolaire' => $annee_saisie,
                    'periode'        => $periode,
                    'sujet'          => $e['sujet'],
                    'encadrant'      => $e['encadrant'],
                    'etapes_faites'  => $e['etapes_faites'],
                    'total_etapes'   => $e['total_etapes'],
                    'avancement'     => $e['avancement'],
                    'etapes'         => $e['etapes'],
                ]);
            }

            $succes[] = $classe;
        }

        $message = 'Importation terminee ! Classes : ' . implode(', ', $succes) . '.';

        return redirect("/pfe?annee_filtre={$annee_saisie}")
            ->with('success', $message)
            ->with('classes_importees_pfe', $succes);
    }

    public function export(Request $request)
    {
        $annee_filtre  = $request->input('annee_filtre');
        $classe_filtre = $request->input('classe_filtre');

        $query = Pfe::orderBy('classe')->orderBy('avancement', 'asc');
        if ($annee_filtre)  $query->where('annee_scolaire', $annee_filtre);
        if ($classe_filtre) $query->where('classe', $classe_filtre);
        $pfes = $query->get();

        if ($pfes->count() === 0) {
            return redirect('/pfe')->with('warnings', ['Aucune donnee a exporter.']);
        }

        $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $spreadsheet->removeSheetByIndex(0);

        $cols    = ['A','B','C','D','E','F','G','H','I'];
        $grouped = $pfes->groupBy('classe')->sortBy(fn($i) => $i->avg('avancement'));

        // ---- Feuille Recapitulatif ----
        $sheetRecap = new \PhpOffice\PhpSpreadsheet\Worksheet\Worksheet($spreadsheet, 'Recapitulatif');
        $spreadsheet->addSheet($sheetRecap);

        $sheetRecap->setCellValue('A1', 'Suivi PFE/PFA — Recapitulatif' . ($annee_filtre ? ' — ' . $annee_filtre : ''));
        $sheetRecap->mergeCells('A1:G1');
        $sheetRecap->getStyle('A1')->getFont()->setBold(true)->setSize(13);
        $sheetRecap->getStyle('A1')->getFill()
              ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
              ->getStartColor()->setRGB('fff0f5');
        $sheetRecap->getStyle('A1')->getAlignment()
              ->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);

        // En-tetes recap
        $sheetRecap->setCellValue('A2', 'Classe');
        $sheetRecap->setCellValue('B2', 'Type');
        $sheetRecap->setCellValue('C2', 'Nb Etudiants');
        $sheetRecap->setCellValue('D2', 'Avancement Moyen %');
        $sheetRecap->setCellValue('E2', 'Avances (>=50%)');
        $sheetRecap->setCellValue('F2', 'En retard (<25%)');
        $sheetRecap->setCellValue('G2', 'Progression');
        $sheetRecap->getStyle('A2:G2')->getFont()->setBold(true);
        $sheetRecap->getStyle('A2:G2')->getFill()
              ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
              ->getStartColor()->setRGB('F1F5F9');
        $sheetRecap->getStyle('A2:G2')->getBorders()->getAllBorders()
              ->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);

        $row_recap = 3;
        foreach ($grouped as $classe => $items) {
            $moy_cl    = round($items->avg('avancement'), 1);
            $avances   = $items->where('avancement', '>=', 50)->count();
            $en_retard = $items->where('avancement', '<', 25)->count();

            // Barre visuelle recap
            $nbBlocs  = intval($moy_cl / 5);
            $bar      = str_repeat('█', $nbBlocs) . str_repeat('░', 20 - $nbBlocs) . ' ' . $moy_cl . '%';

            $sheetRecap->setCellValue('A' . $row_recap, $classe);
            $sheetRecap->setCellValue('B' . $row_recap, $items->first()->type);
            $sheetRecap->setCellValue('C' . $row_recap, $items->count());
            $sheetRecap->setCellValue('D' . $row_recap, $moy_cl);
            $sheetRecap->setCellValue('E' . $row_recap, $avances);
            $sheetRecap->setCellValue('F' . $row_recap, $en_retard);
            $sheetRecap->setCellValue('G' . $row_recap, $bar);

            if ($moy_cl >= 75)       $color_r = 'DCFCE7';
            elseif ($moy_cl >= 50)   $color_r = 'DBEAFE';
            elseif ($moy_cl >= 25)   $color_r = 'FEF9C3';
            else                     $color_r = 'FEE2E2';

            if ($moy_cl >= 75)       $barColor = 'FF16a34a';
            elseif ($moy_cl >= 50)   $barColor = 'FF2563eb';
            elseif ($moy_cl >= 25)   $barColor = 'FFd97706';
            else                     $barColor = 'FFdc2626';

            $sheetRecap->getStyle("A{$row_recap}:G{$row_recap}")->getFill()
                  ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
                  ->getStartColor()->setRGB($color_r);
            $sheetRecap->getStyle("A{$row_recap}:G{$row_recap}")->getBorders()->getAllBorders()
                  ->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);
            $sheetRecap->getStyle('G' . $row_recap)->getFont()->getColor()->setARGB($barColor);

            $row_recap++;
        }

        // Ligne totale recap
        $moy_total  = round($pfes->avg('avancement'), 1);
        $nbBlocs    = intval($moy_total / 5);
        $bar_total  = str_repeat('█', $nbBlocs) . str_repeat('░', 20 - $nbBlocs) . ' ' . $moy_total . '%';

        $sheetRecap->setCellValue("A{$row_recap}", 'TOTAL');
        $sheetRecap->setCellValue("C{$row_recap}", $pfes->count());
        $sheetRecap->setCellValue("D{$row_recap}", $moy_total);
        $sheetRecap->setCellValue("E{$row_recap}", $pfes->where('avancement', '>=', 50)->count());
        $sheetRecap->setCellValue("F{$row_recap}", $pfes->where('avancement', '<', 25)->count());
        $sheetRecap->setCellValue("G{$row_recap}", $bar_total);
        $sheetRecap->getStyle("A{$row_recap}:G{$row_recap}")->getFont()->setBold(true);
        $sheetRecap->getStyle("A{$row_recap}:G{$row_recap}")->getFill()
              ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
              ->getStartColor()->setRGB('F1F5F9');

        foreach (['A','B','C','D','E','F'] as $col) {
            $sheetRecap->getColumnDimension($col)->setAutoSize(true);
        }
        $sheetRecap->getColumnDimension('G')->setWidth(28);

        // ---- Feuilles par classe ----
        foreach ($grouped as $classe => $etudiants) {
            $sheetName = preg_replace('/[^a-zA-Z0-9\s]/', '', $classe);
            $sheetName = substr($sheetName, 0, 28);
            if (empty(trim($sheetName))) $sheetName = 'Classe';

            $sheet = new \PhpOffice\PhpSpreadsheet\Worksheet\Worksheet($spreadsheet, $sheetName);
            $spreadsheet->addSheet($sheet);

            $type = $etudiants->first()->type;
            $sheet->setCellValue('A1', 'Suivi ' . $type . ' — ' . $classe . ($annee_filtre ? ' — ' . $annee_filtre : ''));
            $sheet->mergeCells('A1:I1');
            $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(13);
            $sheet->getStyle('A1')->getFill()
                  ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
                  ->getStartColor()->setRGB('fff0f5');
            $sheet->getStyle('A1')->getAlignment()
                  ->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);

            $headers = ['Nom & Prenom', 'Sujet', 'Encadrant', 'Etapes faites', 'Total etapes', 'Avancement %', 'Statut', 'Type', 'Progression'];
            foreach ($headers as $i => $h) {
                $sheet->setCellValue($cols[$i] . '2', $h);
            }
            $sheet->getStyle('A2:I2')->getFont()->setBold(true);
            $sheet->getStyle('A2:I2')->getFill()
                  ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
                  ->getStartColor()->setRGB('F1F5F9');
            $sheet->getStyle('A2:I2')->getBorders()->getAllBorders()
                  ->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);

            $row        = 3;
            $sorted_etu = $etudiants->sortBy('avancement')->values();

            foreach ($sorted_etu as $e) {
                $pct = $e->avancement;

                if ($pct >= 75)       $statut = 'Avance';
                elseif ($pct >= 50)   $statut = 'En cours';
                elseif ($pct >= 25)   $statut = 'Debutant';
                else                  $statut = 'En retard';

                $nbBlocs = intval($pct / 5);
                $bar     = str_repeat('█', $nbBlocs) . str_repeat('░', 20 - $nbBlocs) . ' ' . $pct . '%';

                $sheet->setCellValue('A' . $row, $e->nom);
                $sheet->setCellValue('B' . $row, $e->sujet ?? '--');
                $sheet->setCellValue('C' . $row, $e->encadrant ?? '--');
                $sheet->setCellValue('D' . $row, $e->etapes_faites);
                $sheet->setCellValue('E' . $row, $e->total_etapes);
                $sheet->setCellValue('F' . $row, $pct);
                $sheet->setCellValue('G' . $row, $statut);
                $sheet->setCellValue('H' . $row, $e->type);
                $sheet->setCellValue('I' . $row, $bar);

                if ($pct >= 75)       $color = 'DCFCE7';
                elseif ($pct >= 50)   $color = 'DBEAFE';
                elseif ($pct >= 25)   $color = 'FEF9C3';
                else                  $color = 'FEE2E2';

                $sheet->getStyle("A{$row}:I{$row}")->getFill()
                      ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
                      ->getStartColor()->setRGB($color);
                $sheet->getStyle("A{$row}:I{$row}")->getBorders()->getAllBorders()
                      ->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);

                if ($pct >= 75)       $pctColor = 'FF16a34a';
                elseif ($pct >= 50)   $pctColor = 'FF2563eb';
                elseif ($pct >= 25)   $pctColor = 'FFd97706';
                else                  $pctColor = 'FFdc2626';

                $sheet->getStyle("F{$row}")->getFont()
                      ->setBold(true)->getColor()->setARGB($pctColor);
                $sheet->getStyle("I{$row}")->getFont()
                      ->getColor()->setARGB($pctColor);

                $row++;
            }

            // Ligne moyenne
            $moy = round($etudiants->avg('avancement'), 1);
            $sheet->setCellValue("A{$row}", 'Moyenne avancement :');
            $sheet->setCellValue("F{$row}", $moy);
            $sheet->getStyle("A{$row}:I{$row}")->getFont()->setBold(true);
            $sheet->getStyle("A{$row}:I{$row}")->getFill()
                  ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
                  ->getStartColor()->setRGB('F1F5F9');

            foreach ($cols as $col) {
                $sheet->getColumnDimension($col)->setAutoSize(true);
            }
            $sheet->getColumnDimension('I')->setWidth(28);
        }

        $filename = 'suivi_pfe_pfa' . ($annee_filtre ? '_' . str_replace('-', '_', $annee_filtre) : '') . '.xlsx';

        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="' . $filename . '"');
        header('Cache-Control: max-age=0');

        $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);
        $writer->save('php://output');
        exit;
    }

    public function reset()
    {
        return redirect('/pfe?affichage=cache')
            ->with('success', 'Affichage efface.');
    }

    public function resetTotal()
    {
        Pfe::truncate();
        return redirect('/pfe?affichage=cache')
            ->with('success', 'Toutes les donnees ont ete supprimees.');
    }
}