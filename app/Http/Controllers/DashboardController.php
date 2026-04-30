<?php
namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Moyenne;
use App\Models\Absence;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $annee_filtre = $request->input('annee_filtre', '2025-2026');

        // ---- MOYENNES ----
        $moyennes = Moyenne::where('annee_scolaire', $annee_filtre)->get();

        $total_stagiaires = $moyennes->count();
        $taux_reussite    = $total_stagiaires > 0
            ? round($moyennes->whereIn('statut', ['Bien', 'Admis'])->count() / $total_stagiaires * 100)
            : 0;
        $moyenne_generale = $total_stagiaires > 0
            ? round($moyennes->avg('moyenne_generale'), 2)
            : 0;

        // Moyennes par classe
        $moyennes_par_classe = $moyennes->groupBy('classe')->map(function($items, $classe) {
            return [
                'classe'     => $classe,
                'nb'         => $items->count(),
                'moyenne'    => round($items->avg('moyenne_generale'), 2),
                'admis'      => $items->whereIn('statut', ['Bien', 'Admis'])->count(),
                'rattrapage' => $items->where('statut', 'Rattrapage')->count(),
                'echec'      => $items->where('statut', 'Echec')->count(),
            ];
        })->sortByDesc('moyenne')->values();

        // ---- ABSENCES ----
        $absences = Absence::where('annee_scolaire', $annee_filtre)->get();

        // Taux absence moyen global
        $taux_absence_global = $absences->count() > 0
            ? round($absences->avg('pourcentage'), 1)
            : 0;

        // Absences par mois
        $absences_par_mois = $absences->groupBy('mois')->map(function($items, $mois) {
            return [
                'mois'  => $mois,
                'taux'  => round($items->avg('pourcentage'), 1),
            ];
        })->values();

        // Absence par classe (pour le tableau)
        $absences_par_classe = $absences->groupBy('classe')->map(function($items) {
            return round($items->avg('pourcentage'), 1);
        });

        // Annees disponibles
        $annees = collect(['2024-2025','2025-2026','2026-2027','2027-2028','2028-2029','2029-2030','2030-2031']);

        return view('dashboard', compact(
            'annee_filtre',
            'annees',
            'total_stagiaires',
            'taux_reussite',
            'moyenne_generale',
            'taux_absence_global',
            'moyennes_par_classe',
            'absences_par_mois',
            'absences_par_classe'
        ));
    }
}