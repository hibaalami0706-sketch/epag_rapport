<?php
namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Moyenne;

class MoyenneController extends Controller
{
    public function index(Request $request)
    {
        $annee_filtre    = $request->input('annee_filtre');
        $mois_filtre     = '';
        $affichage_cache = $request->input('affichage') === 'cache';
        $classes_importees = session('classes_importees', []);

        $anneesDisponibles = Moyenne::distinct()->pluck('annee_scolaire')->filter()->values();
        $moisDisponibles   = collect();

        if ($affichage_cache && !$annee_filtre) {
            $moyennes = collect();
            return view('moyenne.index', compact(
                'moyennes', 'annee_filtre', 'mois_filtre',
                'anneesDisponibles', 'moisDisponibles'
            ));
        }

        if (!$annee_filtre) {
            $moyennes = collect();
            return view('moyenne.index', compact(
                'moyennes', 'annee_filtre', 'mois_filtre',
                'anneesDisponibles', 'moisDisponibles'
            ));
        }

        $query = Moyenne::orderBy('rang', 'asc');
        if ($annee_filtre) $query->where('annee_scolaire', $annee_filtre);
        $moyennes = $query->get();

        // Apres import — afficher seulement les classes importees
        // Apres filtre manuel — afficher toutes les classes
        if (!empty($classes_importees)) {
            $moyennes = $moyennes->filter(function($m) use ($classes_importees) {
                return in_array($m->classe, $classes_importees);
            })->values();
        }

        return view('moyenne.index', compact(
            'moyennes', 'annee_filtre', 'mois_filtre',
            'anneesDisponibles', 'moisDisponibles'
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
        $mois_saisi     = $request->input('mois_import', 'Annuel');
        $annee_saisie   = $request->input('annee_import', '2025-2026');

        foreach ($request->file('fichiers') as $fichier) {
            $originalName = $fichier->getClientOriginalName();
            $filename     = time() . '_' . $originalName;
            $fichier->storeAs('uploads', $filename);
            $fullPath = storage_path('app/private/uploads/' . $filename);
            $fullPath = str_replace('/', DIRECTORY_SEPARATOR, $fullPath);

            $cmd    = "chcp 65001 > nul && python \"" . base_path('python/notes_reader.py') . "\" \"$fullPath\" 2>&1";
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

            if (!$result || isset($result['erreur']) || !isset($result['stagiaires'])) {
                $warnings[] = "Erreur traitement \"$originalName\" — verifiez le fichier.";
                continue;
            }

            $classe         = $result['classe'];
            $annee          = $annee_saisie;
            $mois           = $mois_saisi;
            $derniere_annee = $annee;
            $dernier_mois   = $mois;

            Moyenne::where('classe', $classe)
                    ->where('annee_scolaire', $annee)
                    ->where('mois', $mois)
                    ->delete();

            foreach ($result['stagiaires'] as $s) {
                Moyenne::create([
                    'matricule'        => $s['matricule'] ?? '',
                    'nom'              => $s['nom'],
                    'classe'           => $s['classe'],
                    'annee_scolaire'   => $annee,
                    'mois'             => $mois,
                    'moyenne_generale' => $s['moyenne_generale'],
                    'soutenance'       => $s['soutenance'],
                    'stage'            => $s['stage'],
                    'rang'             => $s['rang'],
                    'statut'           => $s['statut'],
                    'notes'            => $s['notes'],
                ]);
            }

            $succes[] = $classe;
        }

        $message = 'Importation terminee !';
        if (!empty($succes)) {
            $message .= ' Classes : ' . implode(', ', $succes) . '.';
        }

        $redirect_url = $derniere_annee
            ? "/moyenne?annee_filtre={$derniere_annee}"
            : "/moyenne?affichage=cache";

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

    public function export(Request $request)
    {
        $annee_filtre = $request->input('annee_filtre');
        $colonnes     = $request->input('colonnes', ['moyenne', 'soutenance', 'stage', 'statut']);

        $query = Moyenne::orderBy('classe')->orderBy('rang');
        if ($annee_filtre) $query->where('annee_scolaire', $annee_filtre);
        $moyennes = $query->get();

        if ($moyennes->count() === 0) {
            return redirect('/moyenne')->with('warnings', ['Aucune donnee a exporter.']);
        }

        $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $spreadsheet->removeSheetByIndex(0);

        $grouped  = $moyennes->groupBy('classe');
        $has_cc   = in_array('cc', $colonnes);
        $has_efmt = in_array('efmt', $colonnes);
        $has_efmp = in_array('efmp', $colonnes);

        $headers_map = [
            'rang'       => 'Rang',
            'matricule'  => 'Matricule',
            'nom'        => 'Nom & Prenom',
            'moyenne'    => 'Moyenne /20',
            'soutenance' => 'Soutenance',
            'stage'      => 'Stage',
            'statut'     => 'Statut',
        ];

        $excel_cols = [];
        foreach (range('A', 'Z') as $l) $excel_cols[] = $l;
        foreach (range('A', 'Z') as $l1) {
            foreach (range('A', 'Z') as $l2) {
                $excel_cols[] = $l1 . $l2;
            }
        }

        foreach ($grouped as $classe => $stagiaires) {
            $sheetName = preg_replace('/[^a-zA-Z0-9\s]/', '', $classe);
            $sheetName = substr($sheetName, 0, 28);
            if (empty(trim($sheetName))) $sheetName = 'Classe';

            $premier    = $stagiaires->first();
            $notes_json = is_array($premier->notes) ? $premier->notes : json_decode($premier->notes, true);
            $matieres   = array_values(array_filter($notes_json ?? [], function($m) {
                return !in_array(trim($m['matiere']), ['Soutenance', 'Stage en entreprise']);
            }));

            $max_cc_par_mat = [];
            foreach ($matieres as $mat) {
                $max_cc = 0;
                foreach ($stagiaires as $s) {
                    $notes_s = is_array($s->notes) ? $s->notes : json_decode($s->notes, true);
                    foreach ($notes_s ?? [] as $m) {
                        if ($m['matiere'] === $mat['matiere']) {
                            $max_cc = max($max_cc, count($m['cc'] ?? []));
                        }
                    }
                }
                $max_cc_par_mat[$mat['matiere']] = $max_cc;
            }

            $colonnes_base = ['rang', 'matricule', 'nom'];

            if (in_array('moyenne', $colonnes)) {
                $colonnes_base[] = 'moyenne';
            }

            foreach (['soutenance', 'stage', 'statut'] as $c) {
                if (in_array($c, $colonnes)) {
                    $colonnes_base[] = $c;
                }
            }

            $all_cols = $colonnes_base;

            if ($has_cc) {
                foreach ($matieres as $mat) {
                    $nb_cc = $max_cc_par_mat[$mat['matiere']] ?? 0;
                    for ($ci = 1; $ci <= $nb_cc; $ci++) {
                        $all_cols[] = 'cc' . $ci . '_' . $mat['matiere'];
                    }
                    $all_cols[] = 'cc_moy_' . $mat['matiere'];
                }
            }

            if ($has_efmt) {
                foreach ($matieres as $mat) {
                    $all_cols[] = 'efmt_' . $mat['matiere'];
                }
            }

            if ($has_efmp) {
                foreach ($matieres as $mat) {
                    $all_cols[] = 'efmp_' . $mat['matiere'];
                }
            }

            $nb_cols = count($all_cols);
            $max_col = $excel_cols[$nb_cols - 1];

            $sheet = new \PhpOffice\PhpSpreadsheet\Worksheet\Worksheet($spreadsheet, $sheetName);
            $spreadsheet->addSheet($sheet);

            $sheet->setCellValue('A1', 'Classe : ' . $classe . ($annee_filtre ? ' -- ' . $annee_filtre : ''));
            $sheet->mergeCells('A1:' . $max_col . '1');
            $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(13);
            $sheet->getStyle('A1')->getFill()
                  ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
                  ->getStartColor()->setRGB('DBEAFE');
            $sheet->getStyle('A1')->getAlignment()
                  ->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);

            foreach (array_values($all_cols) as $i => $col) {
                if (isset($headers_map[$col])) {
                    $header = $headers_map[$col];
                } elseif (str_starts_with($col, 'cc_moy_')) {
                    $header = 'Moy CC - ' . mb_substr(substr($col, 7), 0, 15);
                } elseif (preg_match('/^cc(\d+)_(.+)$/', $col, $matches)) {
                    $header = 'CC' . $matches[1] . ' - ' . mb_substr($matches[2], 0, 15);
                } elseif (str_starts_with($col, 'efmt_')) {
                    $header = 'EFMT - ' . mb_substr(substr($col, 5), 0, 15);
                } elseif (str_starts_with($col, 'efmp_')) {
                    $header = 'EFMP - ' . mb_substr(substr($col, 5), 0, 15);
                } else {
                    $header = $col;
                }
                $sheet->setCellValue($excel_cols[$i] . '2', $header);
            }

            $sheet->getStyle('A2:' . $max_col . '2')->getFont()->setBold(true);
            $sheet->getStyle('A2:' . $max_col . '2')->getFill()
                  ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
                  ->getStartColor()->setRGB('F1F5F9');
            $sheet->getStyle('A2:' . $max_col . '2')->getBorders()->getAllBorders()
                  ->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);

            $liste = $stagiaires->sortBy('rang')->values();
            $row   = 3;

            foreach ($liste as $s) {
                $notes_s = is_array($s->notes) ? $s->notes : json_decode($s->notes, true);

                $mat_index = [];
                foreach ($notes_s ?? [] as $m) {
                    $mat_index[$m['matiere']] = $m;
                }

                foreach (array_values($all_cols) as $i => $col) {
                    if ($col == 'rang')           $val = $s->rang;
                    elseif ($col == 'matricule')  $val = $s->matricule ?? '';
                    elseif ($col == 'nom')        $val = $s->nom;
                    elseif ($col == 'moyenne')    $val = $s->moyenne_generale ?? '--';
                    elseif ($col == 'soutenance') $val = $s->soutenance ?? '--';
                    elseif ($col == 'stage')      $val = $s->stage ?? '--';
                    elseif ($col == 'statut')     $val = $s->statut;
                    elseif (str_starts_with($col, 'cc_moy_')) {
                        $mat_nom  = substr($col, 7);
                        $mat_data = $mat_index[$mat_nom] ?? null;
                        if ($mat_data && !empty($mat_data['cc'])) {
                            $cc_vals = array_filter($mat_data['cc'], fn($v) => $v !== null && $v !== '--');
                            $val     = count($cc_vals) > 0 ? round(array_sum($cc_vals) / count($cc_vals), 2) : '--';
                        } else {
                            $val = '--';
                        }
                    } elseif (preg_match('/^cc(\d+)_(.+)$/', $col, $matches)) {
                        $cc_num   = (int)$matches[1] - 1;
                        $mat_nom  = $matches[2];
                        $mat_data = $mat_index[$mat_nom] ?? null;
                        $val      = ($mat_data && isset($mat_data['cc'][$cc_num]))
                                    ? $mat_data['cc'][$cc_num] : '--';
                    } elseif (str_starts_with($col, 'efmt_')) {
                        $mat_nom  = substr($col, 5);
                        $mat_data = $mat_index[$mat_nom] ?? null;
                        $val      = ($mat_data && isset($mat_data['efmt']) && $mat_data['efmt'] !== null)
                                    ? $mat_data['efmt'] : '--';
                    } elseif (str_starts_with($col, 'efmp_')) {
                        $mat_nom  = substr($col, 5);
                        $mat_data = $mat_index[$mat_nom] ?? null;
                        $val      = ($mat_data && isset($mat_data['efmp']) && $mat_data['efmp'] !== null)
                                    ? $mat_data['efmp'] : '--';
                    } else {
                        $val = '';
                    }

                    $sheet->setCellValue($excel_cols[$i] . $row, $val);
                }

                if ($s->statut == 'Bien')           $color = 'DCFCE7';
                elseif ($s->statut == 'Admis')      $color = 'DBEAFE';
                elseif ($s->statut == 'Rattrapage') $color = 'FEF9C3';
                elseif ($s->statut == 'Echec')      $color = 'FEE2E2';
                else                                $color = 'FFFFFF';

                $sheet->getStyle("A{$row}:{$max_col}{$row}")->getFill()
                      ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
                      ->getStartColor()->setRGB($color);
                $sheet->getStyle("A{$row}:{$max_col}{$row}")->getBorders()->getAllBorders()
                      ->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);

                $moy_idx = array_search('moyenne', $all_cols);
                if ($moy_idx !== false && $s->moyenne_generale !== null) {
                    if ($s->moyenne_generale >= 12)     $moyColor = 'FF16a34a';
                    elseif ($s->moyenne_generale >= 10) $moyColor = 'FF2563eb';
                    elseif ($s->moyenne_generale >= 8)  $moyColor = 'FFd97706';
                    else                                $moyColor = 'FFdc2626';
                    $sheet->getStyle($excel_cols[$moy_idx] . $row)->getFont()
                          ->setBold(true)->getColor()->setARGB($moyColor);
                }

                $row++;
            }

            $sheet->setCellValue("A{$row}", 'Moyenne classe :');
            $moy_idx = array_search('moyenne', $all_cols);
            if ($moy_idx !== false) {
                $sheet->setCellValue($excel_cols[$moy_idx] . $row, round($stagiaires->avg('moyenne_generale'), 2));
            }
            $sheet->getStyle("A{$row}:{$max_col}{$row}")->getFont()->setBold(true);
            $sheet->getStyle("A{$row}:{$max_col}{$row}")->getFill()
                  ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
                  ->getStartColor()->setRGB('F1F5F9');

            foreach (array_slice($excel_cols, 0, $nb_cols) as $col) {
                $sheet->getColumnDimension($col)->setAutoSize(true);
            }
        }

        $filename = 'moyennes' . ($annee_filtre ? '_' . str_replace('-', '_', $annee_filtre) : '') . '.xlsx';

        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="' . $filename . '"');
        header('Cache-Control: max-age=0');

        $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);
        $writer->save('php://output');
        exit;
    }

    public function reset()
    {
        return redirect('/moyenne?affichage=cache')
            ->with('success', 'Affichage efface.');
    }

    public function resetTotal()
    {
        Moyenne::truncate();
        return redirect('/moyenne?affichage=cache')
            ->with('success', 'Toutes les donnees ont ete supprimees.');
    }
}