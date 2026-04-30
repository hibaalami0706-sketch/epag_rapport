<?php
namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Absence;
use App\Models\MasseHoraire;
use App\Exports\AbsenceExport;

class AbsenceController extends Controller
{
    private function getEtat($annee_filtre = null, $mois_filtre = null)
    {
        $queryAbsences = Absence::query();
        $queryMasse    = MasseHoraire::query();

        if ($annee_filtre) {
            $queryAbsences->where('annee_scolaire', $annee_filtre);
            $queryMasse->where('annee_scolaire', $annee_filtre);
        }
        if ($mois_filtre) {
            $queryAbsences->where('mois', $mois_filtre);
            $queryMasse->where('mois', $mois_filtre);
        }

        $nb_absences        = (clone $queryAbsences)->count();
        $nb_masse           = (clone $queryMasse)->count();
        $classes_absence    = (clone $queryAbsences)->distinct()->pluck('classe')->toArray();
        $classes_masse      = (clone $queryMasse)->distinct()->pluck('classe')->toArray();
        $classes_sans_masse = array_values(array_diff($classes_absence, $classes_masse));

        return [
            'absences_importees' => $nb_absences > 0,
            'masse_importee'     => $nb_masse > 0,
            'tout_complet'       => $nb_absences > 0 && $nb_masse > 0 && empty($classes_sans_masse),
            'filtre_actif'       => !empty($annee_filtre) || !empty($mois_filtre),
            'classes_absence'    => $classes_absence,
            'classes_masse'      => $classes_masse,
            'classes_sans_masse' => $classes_sans_masse,
            'nb_absences'        => $nb_absences,
            'nb_masse'           => $nb_masse,
        ];
    }

    public function index(Request $request)
    {
        $annee_filtre      = $request->input('annee_filtre');
        $mois_filtre       = $request->input('mois_filtre');
        $affichage_cache   = $request->input('affichage') === 'cache';
        $etat              = $this->getEtat($annee_filtre, $mois_filtre);
        $classes_importees = session('classes_importees', []);

        if ($affichage_cache && !$annee_filtre && !$mois_filtre) {
            $absences          = collect();
            $masseHoraires     = collect();
            $anneesDisponibles = Absence::distinct()->pluck('annee_scolaire')->filter()->values();
            $moisDisponibles   = Absence::distinct()->pluck('mois')->filter()->values();
            $stats             = [];
            return view('absence.index', compact(
                'absences', 'stats', 'masseHoraires',
                'anneesDisponibles', 'moisDisponibles',
                'annee_filtre', 'mois_filtre', 'etat'
            ));
        }

        if (!$annee_filtre && !$mois_filtre && !$affichage_cache) {
            $absences          = collect();
            $masseHoraires     = collect();
            $anneesDisponibles = Absence::distinct()->pluck('annee_scolaire')->filter()->values();
            $moisDisponibles   = Absence::distinct()->pluck('mois')->filter()->values();
            $stats             = [];
            return view('absence.index', compact(
                'absences', 'stats', 'masseHoraires',
                'anneesDisponibles', 'moisDisponibles',
                'annee_filtre', 'mois_filtre', 'etat'
            ));
        }

        $query = Absence::orderBy('pourcentage', 'desc');
        if ($annee_filtre) $query->where('annee_scolaire', $annee_filtre);
        if ($mois_filtre)  $query->where('mois', $mois_filtre);
        $absences = $query->get();

        if (!empty($classes_importees)) {
            $absences = $absences->filter(function($a) use ($classes_importees) {
                return in_array($a->classe, $classes_importees);
            })->values();
        }

        $masseHorairesQuery = MasseHoraire::query();
        if ($annee_filtre) $masseHorairesQuery->where('annee_scolaire', $annee_filtre);
        if ($mois_filtre)  $masseHorairesQuery->where('mois', $mois_filtre);
        $masseHoraires = $masseHorairesQuery->pluck('volume_horaire', 'classe');

        $anneesDisponibles = Absence::distinct()->pluck('annee_scolaire')->filter()->values();
        $moisDisponibles   = Absence::distinct()->pluck('mois')->filter()->values();

        $stats = [];
        if ($absences->count() > 0) {
            foreach ($absences->groupBy('classe') as $classe => $items) {
                $moy    = round($items->avg('heures'), 1);
                $volume = $masseHoraires[$classe] ?? 480;
                $stats[$classe] = [
                    'moyenne_heures'    => $moy,
                    'pourcentage_moyen' => round(($moy / $volume) * 100, 1),
                    'effectif'          => $items->count(),
                    'volume_horaire'    => $volume
                ];
            }
        }

        return view('absence.index', compact(
            'absences', 'stats', 'masseHoraires',
            'anneesDisponibles', 'moisDisponibles',
            'annee_filtre', 'mois_filtre', 'etat'
        ));
    }

    public function import(Request $request)
    {
        $request->validate([
            'fichiers'   => 'required',
            'fichiers.*' => 'file'
        ]);

        $succes         = [];
        $warnings       = [];
        $derniere_annee = '';
        $dernier_mois   = '';

        foreach ($request->file('fichiers') as $fichier) {
            $originalName = $fichier->getClientOriginalName();
            $classe       = pathinfo($originalName, PATHINFO_FILENAME);

            $filename = time() . '_' . $originalName;
            $fichier->storeAs('uploads', $filename);
            $fullPath = storage_path('app/private/uploads/' . $filename);
            $fullPath = str_replace('/', DIRECTORY_SEPARATOR, $fullPath);

            $cmd    = "chcp 65001 > nul && python \"" . base_path('python/absence_calculator.py') . "\" \"$fullPath\" \"$classe\" 2>&1";
            $output = shell_exec($cmd);

            $jsonLine = '';
            foreach (explode("\n", trim($output)) as $line) {
                $line = trim($line);
                if (str_starts_with($line, '{')) {
                    $jsonLine = $line;
                    break;
                }
            }

            $results = json_decode($jsonLine, true);

            if (!$results || !isset($results['stagiaires'])) {
                $warnings[] = "Erreur traitement \"$classe\" — verifiez le fichier.";
                continue;
            }

            $masseHoraire = MasseHoraire::where('classe', $classe)
                            ->orderBy('updated_at', 'desc')
                            ->first();

            if (!$masseHoraire) {
                $warnings[] = "Masse horaire introuvable pour \"$classe\" — importation ignoree. Saisissez d'abord la masse horaire.";
                continue;
            }

            $volume         = $masseHoraire->volume_horaire;
            $annee          = $masseHoraire->annee_scolaire;
            $mois           = $masseHoraire->mois;
            $derniere_annee = $annee;
            $dernier_mois   = $mois;

            Absence::where('classe', $classe)
                    ->where('annee_scolaire', $annee)
                    ->where('mois', $mois)
                    ->delete();

            foreach ($results['stagiaires'] as $s) {
                $heures      = $s['heures'];
                $pourcentage = round(($heures / $volume) * 100, 2);

                Absence::create([
                    'nom'            => $s['nom'],
                    'classe'         => $s['classe'],
                    'annee_scolaire' => $annee,
                    'mois'           => $mois,
                    'seances'        => $s['seances'],
                    'heures'         => $heures,
                    'pourcentage'    => $pourcentage,
                ]);
            }

            $succes[] = $classe;
        }

        $message = 'Importation terminee !';
        if (!empty($succes)) {
            $message .= ' Classes importees : ' . implode(', ', $succes) . '.';
        }

        $redirect_url = $derniere_annee
            ? "/absence?annee_filtre={$derniere_annee}&mois_filtre={$dernier_mois}"
            : "/absence?affichage=cache";

        if (!empty($warnings)) {
            return redirect($redirect_url)
                ->with('success', $message)
                ->with('warnings', $warnings)
                ->with('classes_importees', $succes);
        }

        return redirect($redirect_url)
            ->with('success', $message)
            ->with('classes_importees', $succes);
    }

    public function importHoraire(Request $request)
    {
        $request->validate(['horaire' => 'required|file']);

        $originalName = $request->file('horaire')->getClientOriginalName();
        $filename     = time() . '_' . $originalName;
        $request->file('horaire')->storeAs('uploads', $filename);
        $fullPath = storage_path('app/private/uploads/' . $filename);
        $fullPath = str_replace('/', DIRECTORY_SEPARATOR, $fullPath);

        $annee_form = $request->input('annee_horaire', '2025-2026');
        $mois_form  = $request->input('mois_horaire', 'Octobre');

        $cmd  = "chcp 65001 > nul && python \"" . base_path('python/horaire_reader.py') . "\" \"$fullPath\" 2>&1";
        $data = shell_exec($cmd);

        $jsonLine = '';
        foreach (explode("\n", trim($data)) as $line) {
            $line = trim($line);
            if (str_starts_with($line, '[')) {
                $jsonLine = $line;
                break;
            }
        }

        $rows = json_decode($jsonLine, true);

        if (!$rows || count($rows) === 0) {
            try {
                $spreadsheet = \PhpOffice\PhpSpreadsheet\IOFactory::load($fullPath);
                $sheet       = $spreadsheet->getActiveSheet();
                $rows        = [];
                $firstRow    = true;

                foreach ($sheet->getRowIterator() as $row) {
                    if ($firstRow) { $firstRow = false; continue; }

                    $cells = $row->getCellIterator();
                    $cells->setIterateOnlyExistingCells(false);
                    $cellData = [];
                    foreach ($cells as $cell) {
                        $cellData[] = $cell->getValue();
                    }

                    if (empty($cellData[0]) || empty($cellData[1])) continue;

                    $classe = trim((string) $cellData[0]);
                    $volume = (float) $cellData[1];

                    if (!$classe || $volume <= 0) continue;

                    $rows[] = [
                        'classe'         => $classe,
                        'annee_scolaire' => '',
                        'mois'           => '',
                        'volume_horaire' => $volume,
                    ];
                }
            } catch (\Exception $e) {
                return back()->withErrors(['horaire' => 'Erreur lecture fichier horaire : ' . $e->getMessage()]);
            }
        }

        if (empty($rows)) {
            return back()->withErrors(['horaire' => 'Aucune donnee trouvee dans le fichier horaire.']);
        }

        foreach ($rows as $row) {
            if (empty($row['volume_horaire']) || $row['volume_horaire'] <= 0) continue;

            $annee = !empty($row['annee_scolaire']) ? $row['annee_scolaire'] : $annee_form;
            $mois  = !empty($row['mois'])           ? $row['mois']           : $mois_form;

            MasseHoraire::updateOrCreate(
                [
                    'classe'         => $row['classe'],
                    'annee_scolaire' => $annee,
                    'mois'           => $mois,
                ],
                ['volume_horaire' => $row['volume_horaire']]
            );
        }

        return redirect('/absence?affichage=cache')
            ->with('success', 'Masse horaire importee ! Importez maintenant les fichiers absences.');
    }

    public function importHoraireManuel(Request $request)
    {
        $classes        = $request->input('classe', []);
        $volumes        = $request->input('volume', []);
        $annees         = $request->input('annee', []);
        $mois           = $request->input('mois', []);
        $derniere_annee = '';
        $dernier_mois   = '';

        foreach ($classes as $i => $classe) {
            $classe = trim($classe);
            $volume = $volumes[$i] ?? null;
            $annee  = $annees[$i]  ?? '2025-2026';
            $moi    = $mois[$i]    ?? 'Octobre';

            if (!$classe || !$volume || $volume <= 0) continue;

            MasseHoraire::updateOrCreate(
                [
                    'classe'         => $classe,
                    'annee_scolaire' => $annee,
                    'mois'           => $moi,
                ],
                ['volume_horaire' => (float) $volume]
            );

            $derniere_annee = $annee;
            $dernier_mois   = $moi;
        }

        return redirect('/absence?affichage=cache')
            ->with('success', 'Masse horaire enregistree ! Importez maintenant les fichiers absences.');
    }

    public function checkHoraire(Request $request)
    {
        $classes = $request->input('classe', []);
        $annees  = $request->input('annee', []);
        $mois    = $request->input('mois', []);
        $volumes = $request->input('volume', []);

        $doublons = [];

        foreach ($classes as $i => $classe) {
            $classe = trim($classe);
            $annee  = $annees[$i] ?? '';
            $moi    = $mois[$i]   ?? '';
            $volume = $volumes[$i] ?? '';

            if (!$classe) continue;

            $existing = MasseHoraire::where('classe', $classe)
                        ->where('annee_scolaire', $annee)
                        ->where('mois', $moi)
                        ->first();

            if ($existing) {
                $doublons[] = [
                    'index'          => $i,
                    'classe'         => $classe,
                    'annee'          => $annee,
                    'mois'           => $moi,
                    'ancien_volume'  => $existing->volume_horaire,
                    'nouveau_volume' => $volume,
                ];
            }
        }

        return response()->json(['doublons' => $doublons]);
    }

    public function reset()
    {
        return redirect('/absence?affichage=cache')
            ->with('success', 'Affichage efface — donnees conservees en base.');
    }

    public function resetTotal()
    {
        Absence::truncate();
        MasseHoraire::truncate();
        return redirect('/absence?affichage=cache')
            ->with('success', 'Toutes les donnees ont ete supprimees.');
    }

    public function downloadTemplate()
    {
        $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $sheet       = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Masse Horaire');

        $sheet->setCellValue('A1', 'Annee scolaire');
        $sheet->setCellValue('B1', 'Mois');
        $sheet->setCellValue('C1', 'Classe');
        $sheet->setCellValue('D1', 'Volume horaire');

        $sheet->getStyle('A1:D1')->getFont()->setBold(true)->setSize(12);
        $sheet->getStyle('A1:D1')->getFill()
              ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
              ->getStartColor()->setRGB('DBEAFE');

        $sheet->setCellValue('A2', '2025-2026');
        $sheet->setCellValue('B2', 'Octobre');
        $sheet->setCellValue('C2', 'TSMD1');
        $sheet->setCellValue('D2', 30);

        $sheet->setCellValue('A3', '2025-2026');
        $sheet->setCellValue('B3', 'Octobre');
        $sheet->setCellValue('C3', 'TSMD2');
        $sheet->setCellValue('D3', 40);

        $sheet->setCellValue('A4', '2025-2026');
        $sheet->setCellValue('B4', 'Octobre');
        $sheet->setCellValue('C4', 'TI1');
        $sheet->setCellValue('D4', 25);

        $sheet->getStyle('A2:D4')->getFill()
              ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
              ->getStartColor()->setRGB('F9FAFB');

        foreach (['A', 'B', 'C', 'D'] as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        $writer   = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);
        $filename = 'template_masse_horaire.xlsx';

        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="' . $filename . '"');
        header('Cache-Control: max-age=0');

        $writer->save('php://output');
        exit;
    }

    public function export()
    {
        $export = new AbsenceExport();
        return $export->download();
    }
}