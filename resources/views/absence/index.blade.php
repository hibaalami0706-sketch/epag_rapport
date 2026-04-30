@extends('layouts.app')
@section('title', 'Absences')
@section('content')

@if(session('success'))
<div style="background:#f0fdf4;color:#16a34a;padding:12px 16px;border-radius:8px;margin-bottom:20px;font-size:13px;">
    {{ session('success') }}
</div>
@endif

@if(session('warnings'))
<div style="background:#fffbeb;border:1px solid #fbbf24;padding:12px 16px;border-radius:8px;margin-bottom:20px;">
    <div style="font-size:13px;font-weight:600;color:#d97706;margin-bottom:6px;">Avertissements :</div>
    @foreach(session('warnings') as $warning)
    <div style="font-size:12px;color:#92400e;margin-top:4px;">⚠ {{ $warning }}</div>
    @endforeach
    <div style="font-size:12px;color:#92400e;margin-top:8px;border-top:1px solid #fbbf24;padding-top:8px;">
        Conseil : saisissez d'abord la masse horaire avant d'importer les absences.
    </div>
</div>
@endif

@if($errors->any())
<div style="background:#fef2f2;color:#dc2626;padding:12px 16px;border-radius:8px;margin-bottom:20px;font-size:13px;">
    {{ $errors->first() }}
</div>
@endif

{{-- Messages d'etat — visible seulement sans filtre actif --}}
@if(!$etat['filtre_actif'])
    @if(!$etat['masse_importee'] || !$etat['absences_importees'] || !empty($etat['classes_sans_masse']))
    <div style="background:white;border-radius:12px;border:1px solid #e5e7eb;padding:16px;margin-bottom:24px;">
        <div style="font-size:13px;font-weight:600;color:#374151;margin-bottom:12px;">📋 Etat de l'importation</div>
        <div style="display:flex;flex-direction:column;gap:8px;">

            @if($etat['masse_importee'])
            <div style="display:flex;align-items:center;gap:8px;font-size:12px;color:#16a34a;">
                <span>✅</span>
                <span>Masse horaire importee — {{ $etat['nb_masse'] }} classe(s) :
                    <strong>{{ implode(', ', $etat['classes_masse']) }}</strong>
                </span>
            </div>
            @else
            <div style="display:flex;align-items:center;gap:8px;font-size:12px;color:#dc2626;">
                <span>❌</span>
                <span>Masse horaire non importee — saisissez ou importez la masse horaire</span>
            </div>
            @endif

            @if($etat['absences_importees'])
            <div style="display:flex;align-items:center;gap:8px;font-size:12px;color:#16a34a;">
                <span>✅</span>
                <span>Fichiers d'absences importes — {{ count($etat['classes_absence']) }} classe(s) :
                    <strong>{{ implode(', ', $etat['classes_absence']) }}</strong>
                </span>
            </div>
            @else
            <div style="display:flex;align-items:center;gap:8px;font-size:12px;color:#dc2626;">
                <span>❌</span>
                <span>Fichiers d'absences non importes — importez les fichiers Excel des absences</span>
            </div>
            @endif

            @if(!empty($etat['classes_sans_masse']))
            <div style="display:flex;align-items:start;gap:8px;font-size:12px;color:#d97706;">
                <span>⚠️</span>
                <span>Masse horaire manquante pour :
                    <strong>{{ implode(', ', $etat['classes_sans_masse']) }}</strong>
                </span>
            </div>
            @endif

            @if(!$etat['masse_importee'] && !$etat['absences_importees'])
            <div style="margin-top:8px;padding:10px 14px;background:#eff6ff;border-radius:8px;font-size:12px;color:#2563eb;">
                👉 Commencez par saisir la masse horaire, puis importez les fichiers d'absences.
            </div>
            @elseif(!$etat['masse_importee'])
            <div style="margin-top:8px;padding:10px 14px;background:#fef3c7;border-radius:8px;font-size:12px;color:#92400e;">
                👉 Saisissez ou importez la masse horaire pour obtenir le traitement complet.
            </div>
            @elseif(!$etat['absences_importees'])
            <div style="margin-top:8px;padding:10px 14px;background:#fef3c7;border-radius:8px;font-size:12px;color:#92400e;">
                👉 Importez maintenant les fichiers d'absences pour afficher le traitement.
            </div>
            @elseif(!empty($etat['classes_sans_masse']))
            <div style="margin-top:8px;padding:10px 14px;background:#fef3c7;border-radius:8px;font-size:12px;color:#92400e;">
                👉 Ajoutez la masse horaire pour les classes manquantes.
            </div>
            @endif
        </div>
    </div>
    @endif
@endif

<div style="display:grid;grid-template-columns:1fr 1fr;gap:16px;margin-bottom:24px;">

    {{-- Import absences + Filtre --}}
    <div style="background:white;padding:20px;border-radius:12px;border:1px solid #e5e7eb;">
        <h3 style="font-size:14px;font-weight:600;margin-bottom:12px;">Importer les absences</h3>
        <form method="POST" action="/absence/import" enctype="multipart/form-data" style="display:flex;align-items:center;gap:12px;flex-wrap:wrap;">
            @csrf
            <input type="file" name="fichiers[]" accept=".xlsx,.xls" multiple style="font-size:13px;border:1px solid #ddd;padding:8px;border-radius:8px;flex:1;">
            <button type="submit" style="padding:9px 20px;background:#2563eb;color:white;border:none;border-radius:8px;font-size:13px;cursor:pointer;">Importer</button>
        </form>
        <p style="font-size:12px;color:#888;margin-top:8px;">Plusieurs fichiers avec Ctrl+clic</p>

        {{-- Filtre recherche --}}
        <form method="GET" action="/absence" style="margin-top:16px;padding-top:16px;border-top:1px solid #e5e7eb;">
            <p style="font-size:12px;font-weight:600;color:#555;margin-bottom:8px;">Filtrer par periode :</p>
            <div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap;">
                <select name="annee_filtre" style="font-size:12px;border:1px solid #ddd;padding:7px 10px;border-radius:6px;flex:1;">
                    <option value="">-- Annee scolaire --</option>
                    @foreach(['2024-2025','2025-2026','2026-2027','2027-2028','2028-2029','2029-2030','2030-2031'] as $annee)
                    <option value="{{ $annee }}" {{ $annee_filtre == $annee ? 'selected' : '' }}>{{ $annee }}</option>
                    @endforeach
                </select>
                <select name="mois_filtre" style="font-size:12px;border:1px solid #ddd;padding:7px 10px;border-radius:6px;flex:1;">
                    <option value="">-- Mois --</option>
                    @foreach(['Octobre','Novembre','Decembre','Janvier','Fevrier','Mars','Avril','Mai','Juin','Juillet'] as $mois)
                    <option value="{{ $mois }}" {{ $mois_filtre == $mois ? 'selected' : '' }}>{{ $mois }}</option>
                    @endforeach
                </select>
                <button type="submit" style="padding:7px 16px;background:#2563eb;color:white;border:none;border-radius:6px;font-size:12px;cursor:pointer;font-weight:500;">
                    Chercher
                </button>
                @if($annee_filtre || $mois_filtre)
                <a href="/absence" style="padding:7px 12px;background:#f3f4f6;color:#555;border-radius:6px;font-size:12px;text-decoration:none;">
                    Effacer
                </a>
                @endif
            </div>
            @if($annee_filtre || $mois_filtre)
            <div style="margin-top:8px;font-size:12px;color:#2563eb;font-weight:500;">
                Affichage : {{ $annee_filtre ?: 'toutes les annees' }} — {{ $mois_filtre ?: 'tous les mois' }}
            </div>
            @endif
        </form>
    </div>

    {{-- Saisie masse horaire --}}
    <div style="background:white;padding:20px;border-radius:12px;border:1px solid #e5e7eb;">
        <h3 style="font-size:14px;font-weight:600;margin-bottom:12px;">Saisir la masse horaire</h3>

        <form method="POST" action="/absence/horaire-manuel" id="form-horaire">
            @csrf
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:8px;margin-bottom:12px;">
                <div>
                    <label style="font-size:11px;color:#555;display:block;margin-bottom:3px;">Annee scolaire</label>
                    <select id="global-annee" style="width:100%;font-size:12px;border:1px solid #ddd;padding:6px;border-radius:6px;">
                        @foreach(['2024-2025','2025-2026','2026-2027','2027-2028','2028-2029','2029-2030','2030-2031'] as $a)
                        <option value="{{ $a }}" {{ $a == '2025-2026' ? 'selected' : '' }}>{{ $a }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label style="font-size:11px;color:#555;display:block;margin-bottom:3px;">Mois</label>
                    <select id="global-mois" style="width:100%;font-size:12px;border:1px solid #ddd;padding:6px;border-radius:6px;">
                        @foreach(['Octobre','Novembre','Decembre','Janvier','Fevrier','Mars','Avril','Mai','Juin','Juillet'] as $m)
                        <option value="{{ $m }}">{{ $m }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div style="border:1px solid #e5e7eb;border-radius:8px;overflow:hidden;margin-bottom:10px;">
                <table id="tableau-horaire" style="width:100%;border-collapse:collapse;font-size:12px;">
                    <thead>
                        <tr style="background:#dbeafe;">
                            <th style="padding:8px 10px;text-align:left;font-weight:600;color:#1e40af;border-bottom:1px solid #e5e7eb;">Classe</th>
                            <th style="padding:8px 10px;text-align:left;font-weight:600;color:#1e40af;border-bottom:1px solid #e5e7eb;">Volume (h)</th>
                            <th style="padding:8px 10px;border-bottom:1px solid #e5e7eb;width:30px;"></th>
                        </tr>
                    </thead>
                    <tbody id="tbody-horaire">
                        <tr class="ligne-horaire">
                            <td style="padding:3px 6px;border-bottom:1px solid #f3f4f6;">
                                <input type="text" name="classe[]" placeholder="Ex: TSMD1" style="width:100%;border:none;outline:none;font-size:12px;padding:4px;background:transparent;">
                            </td>
                            <td style="padding:3px 6px;border-bottom:1px solid #f3f4f6;">
                                <input type="number" name="volume[]" placeholder="Ex: 480" style="width:100%;border:none;outline:none;font-size:12px;padding:4px;background:transparent;">
                            </td>
                            <td style="padding:3px 6px;border-bottom:1px solid #f3f4f6;text-align:center;">
                                <button type="button" onclick="supprimerLigne(this)" style="background:none;border:none;color:#dc2626;cursor:pointer;font-size:13px;">✕</button>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div id="hidden-inputs"></div>

            <div style="display:flex;justify-content:space-between;align-items:center;">
                <button type="button" onclick="ajouterLigne()" style="padding:6px 14px;background:#eff6ff;color:#2563eb;border:1px solid #bfdbfe;border-radius:6px;font-size:12px;cursor:pointer;">
                    + Ajouter ligne
                </button>
                <button type="button" onclick="verifierEtEnvoyer()" style="padding:8px 20px;background:#16a34a;color:white;border:none;border-radius:8px;font-size:12px;cursor:pointer;font-weight:500;">
                    Enregistrer
                </button>
            </div>
        </form>

        <div style="margin-top:14px;padding-top:14px;border-top:1px solid #e5e7eb;">
            <p style="font-size:11px;color:#888;margin-bottom:6px;">Ou importer un fichier Excel :</p>
            <form method="POST" action="/absence/horaire" enctype="multipart/form-data">
                @csrf
                <div style="display:grid;grid-template-columns:1fr 1fr;gap:8px;margin-bottom:8px;">
                    <select name="annee_horaire" style="width:100%;font-size:12px;border:1px solid #ddd;padding:6px;border-radius:6px;">
                        @foreach(['2024-2025','2025-2026','2026-2027','2027-2028','2028-2029','2029-2030','2030-2031'] as $a)
                        <option value="{{ $a }}" {{ $a == '2025-2026' ? 'selected' : '' }}>{{ $a }}</option>
                        @endforeach
                    </select>
                    <select name="mois_horaire" style="width:100%;font-size:12px;border:1px solid #ddd;padding:6px;border-radius:6px;">
                        @foreach(['Octobre','Novembre','Decembre','Janvier','Fevrier','Mars','Avril','Mai','Juin','Juillet'] as $m)
                        <option value="{{ $m }}">{{ $m }}</option>
                        @endforeach
                    </select>
                </div>
                <div style="display:flex;align-items:center;gap:8px;">
                    <input type="file" name="horaire" accept=".xlsx,.xls" style="font-size:11px;border:1px solid #ddd;padding:6px;border-radius:6px;flex:1;">
                    <button type="submit" style="padding:6px 14px;background:#16a34a;color:white;border:none;border-radius:6px;font-size:12px;cursor:pointer;">Importer</button>
                </div>
            </form>
        </div>

        @if($masseHoraires->count() > 0)
        <div style="margin-top:10px;display:flex;flex-wrap:wrap;gap:6px;">
            @foreach($masseHoraires as $cls => $vol)
            <span style="background:#f0fdf4;color:#16a34a;padding:2px 8px;border-radius:20px;font-size:11px;font-weight:500;">
                {{ $cls }} : {{ $vol }}h
            </span>
            @endforeach
        </div>
        @endif
    </div>

</div>

{{-- Boutons --}}
<div style="display:flex;justify-content:flex-end;gap:12px;margin-bottom:24px;">
    @if($absences->count() > 0)
    <a href="/absence/export"
       style="padding:10px 24px;background:#16a34a;color:white;border-radius:8px;font-size:13px;font-weight:500;text-decoration:none;">
        ⬇ Exporter en Excel
    </a>
    @endif
    <form method="POST" action="/absence/reset" style="margin:0;">
        @csrf
        <button type="submit"
                style="padding:10px 24px;background:#6b7280;color:white;border:none;border-radius:8px;font-size:13px;font-weight:500;cursor:pointer;">
            Effacer affichage
        </button>
    </form>
    <form method="POST" action="/absence/reset-total" style="margin:0;">
        @csrf
        <button type="submit"
                onclick="return confirm('Attention ! Cela supprimera TOUTES les donnees definitivement.')"
                style="padding:10px 24px;background:#dc2626;color:white;border:none;border-radius:8px;font-size:13px;font-weight:500;cursor:pointer;">
            Supprimer tout
        </button>
    </form>
</div>

@if($absences->count() > 0)

<div style="display:grid;grid-template-columns:repeat(3,1fr);gap:16px;margin-bottom:24px;">
    <div style="background:white;padding:16px;border-radius:12px;border:1px solid #e5e7eb;">
        <div style="font-size:12px;color:#888;margin-bottom:4px;">Total stagiaires</div>
        <div style="font-size:24px;font-weight:600;">{{ $absences->count() }}</div>
    </div>
    <div style="background:white;padding:16px;border-radius:12px;border:1px solid #e5e7eb;">
        <div style="font-size:12px;color:#888;margin-bottom:4px;">Moyenne heures absence</div>
        <div style="font-size:24px;font-weight:600;">{{ round($absences->avg('heures'),1) }}h</div>
    </div>
    <div style="background:white;padding:16px;border-radius:12px;border:1px solid #e5e7eb;">
        <div style="font-size:12px;color:#888;margin-bottom:4px;">Stagiaires a risque (+10%)</div>
        <div style="font-size:24px;font-weight:600;color:#dc2626;">{{ $absences->where('pourcentage', '>', 10)->count() }}</div>
    </div>
</div>

@php $grouped = $absences->groupBy('classe'); @endphp

@foreach($grouped as $classe => $stagiaires)
@php
    $chartId = 'chart_' . preg_replace('/[^a-z0-9]/', '_', strtolower($classe));
    $volume  = $masseHoraires[$classe] ?? 480;
@endphp
<div style="background:white;border-radius:12px;border:1px solid #e5e7eb;margin-bottom:24px;overflow:hidden;">
    <div style="background:#eff6ff;padding:12px 16px;border-bottom:1px solid #e5e7eb;display:flex;justify-content:space-between;align-items:center;">
        <span style="font-size:14px;font-weight:600;color:#2563eb;">Classe : {{ $classe }}</span>
        <span style="font-size:12px;color:#555;">
            {{ $stagiaires->count() }} stagiaires —
            Moy. : {{ round($stagiaires->avg('heures'),1) }}h /
            {{ $volume }}h total —
            ({{ round($stagiaires->avg('pourcentage'),2) }}%)
        </span>
    </div>
    <table style="width:100%;border-collapse:collapse;font-size:13px;">
        <thead>
            <tr style="background:#f9fafb;">
                <th style="padding:10px 16px;text-align:left;color:#555;font-weight:500;border-bottom:1px solid #e5e7eb;">Stagiaire</th>
                <th style="padding:10px 16px;text-align:center;color:#555;font-weight:500;border-bottom:1px solid #e5e7eb;">Seances</th>
                <th style="padding:10px 16px;text-align:center;color:#555;font-weight:500;border-bottom:1px solid #e5e7eb;">Heures</th>
                <th style="padding:10px 16px;text-align:center;color:#555;font-weight:500;border-bottom:1px solid #e5e7eb;">Masse horaire</th>
                <th style="padding:10px 16px;text-align:center;color:#555;font-weight:500;border-bottom:1px solid #e5e7eb;">%</th>
                <th style="padding:10px 16px;text-align:center;color:#555;font-weight:500;border-bottom:1px solid #e5e7eb;">Statut</th>
            </tr>
        </thead>
        <tbody>
            @foreach($stagiaires as $a)
            <tr style="border-bottom:1px solid #f3f4f6;">
                <td style="padding:10px 16px;">{{ $a->nom }}</td>
                <td style="padding:10px 16px;text-align:center;">{{ $a->seances }}</td>
                <td style="padding:10px 16px;text-align:center;">{{ $a->heures }}h</td>
                <td style="padding:10px 16px;text-align:center;">{{ $volume }}h</td>
                <td style="padding:10px 16px;text-align:center;">{{ $a->pourcentage }}%</td>
                <td style="padding:10px 16px;text-align:center;">
                    @if($a->pourcentage > 10)
                        <span style="background:#fef2f2;color:#dc2626;padding:3px 10px;border-radius:20px;font-size:11px;font-weight:500;">A risque</span>
                    @elseif($a->pourcentage > 7)
                        <span style="background:#fffbeb;color:#d97706;padding:3px 10px;border-radius:20px;font-size:11px;font-weight:500;">Attention</span>
                    @else
                        <span style="background:#f0fdf4;color:#16a34a;padding:3px 10px;border-radius:20px;font-size:11px;font-weight:500;">Normal</span>
                    @endif
                </td>
            </tr>
            @endforeach
        </tbody>
    </table>
    <div style="padding:16px;">
        <canvas id="{{ $chartId }}" height="80"></canvas>
    </div>
</div>
@endforeach

<div style="background:white;border-radius:12px;border:1px solid #e5e7eb;margin-bottom:24px;padding:20px;">
    <h3 style="font-size:14px;font-weight:600;margin-bottom:16px;">Comparaison du pourcentage d'absence par classe</h3>
    <div style="display:grid;grid-template-columns:2fr 1fr;gap:24px;align-items:start;">
        <div><canvas id="chart_global" height="100"></canvas></div>
        <div>
            <table style="width:100%;border-collapse:collapse;font-size:13px;">
                <thead>
                    <tr style="background:#f9fafb;">
                        <th style="padding:9px 12px;text-align:left;color:#555;font-weight:500;border-bottom:1px solid #e5e7eb;">Classe</th>
                        <th style="padding:9px 12px;text-align:center;color:#555;font-weight:500;border-bottom:1px solid #e5e7eb;">% Absence</th>
                        <th style="padding:9px 12px;text-align:center;color:#555;font-weight:500;border-bottom:1px solid #e5e7eb;">Statut</th>
                    </tr>
                </thead>
                <tbody>
                    @php $totalPct = 0; $nbClasses = 0; @endphp
                    @foreach($grouped as $classe => $stagiaires)
                    @php
                        $pctClasse = round($stagiaires->avg('pourcentage'), 2);
                        $totalPct += $pctClasse;
                        $nbClasses++;
                    @endphp
                    <tr style="border-bottom:1px solid #f3f4f6;">
                        <td style="padding:9px 12px;font-weight:500;">{{ $classe }}</td>
                        <td style="padding:9px 12px;text-align:center;">{{ $pctClasse }}%</td>
                        <td style="padding:9px 12px;text-align:center;">
                            @if($pctClasse > 10)
                                <span style="background:#fef2f2;color:#dc2626;padding:3px 10px;border-radius:20px;font-size:11px;font-weight:500;">A risque</span>
                            @elseif($pctClasse > 7)
                                <span style="background:#fffbeb;color:#d97706;padding:3px 10px;border-radius:20px;font-size:11px;font-weight:500;">Attention</span>
                            @else
                                <span style="background:#f0fdf4;color:#16a34a;padding:3px 10px;border-radius:20px;font-size:11px;font-weight:500;">Normal</span>
                            @endif
                        </td>
                    </tr>
                    @endforeach
                    @php $moyennePct = $nbClasses > 0 ? round($totalPct / $nbClasses, 2) : 0; @endphp
                    <tr style="background:#f9fafb;border-top:2px solid #e5e7eb;">
                        <td style="padding:9px 12px;font-weight:600;">Moyenne</td>
                        <td style="padding:9px 12px;text-align:center;font-weight:600;">{{ $moyennePct }}%</td>
                        <td style="padding:9px 12px;text-align:center;">
                            @if($moyennePct > 10)
                                <span style="background:#fef2f2;color:#dc2626;padding:3px 10px;border-radius:20px;font-size:11px;font-weight:500;">A risque</span>
                            @elseif($moyennePct > 7)
                                <span style="background:#fffbeb;color:#d97706;padding:3px 10px;border-radius:20px;font-size:11px;font-weight:500;">Attention</span>
                            @else
                                <span style="background:#f0fdf4;color:#16a34a;padding:3px 10px;border-radius:20px;font-size:11px;font-weight:500;">Normal</span>
                            @endif
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</div>

@foreach($grouped as $classe => $stagiaires)
@php
    $noms    = $stagiaires->pluck('nom')->toArray();
    $pcts    = $stagiaires->pluck('pourcentage')->toArray();
    $colors  = array_map(function($p) {
        if ($p > 10) return 'rgba(220,38,38,0.75)';
        if ($p > 7)  return 'rgba(217,119,6,0.75)';
        return 'rgba(37,99,235,0.7)';
    }, $pcts);
    $chartId = 'chart_' . preg_replace('/[^a-z0-9]/', '_', strtolower($classe));
@endphp
@push('scripts')
<script>
new Chart(document.getElementById('{!! $chartId !!}'), {
    type: 'bar',
    data: {
        labels: {!! json_encode($noms, JSON_UNESCAPED_UNICODE) !!},
        datasets: [{
            label: "% absence",
            data: {!! json_encode($pcts) !!},
            backgroundColor: {!! json_encode($colors) !!},
            borderRadius: 4
        }]
    },
    options: {
        responsive: true,
        plugins: { legend: { display: false } },
        scales: {
            y: { beginAtZero: true, ticks: { callback: function(val) { return val + '%'; } } },
            x: { ticks: { maxRotation: 45, font: { size: 11 } } }
        }
    }
});
</script>
@endpush
@endforeach

@php
    $classesLabels = $grouped->keys()->toArray();
    $classesPcts   = $grouped->map(function($s) {
        return round($s->avg('pourcentage'), 2);
    })->values()->toArray();
    $classesColors = array_map(function($p) {
        if ($p > 10) return 'rgba(220,38,38,0.75)';
        if ($p > 7)  return 'rgba(217,119,6,0.75)';
        return 'rgba(37,99,235,0.7)';
    }, $classesPcts);
@endphp
@push('scripts')
<script>
new Chart(document.getElementById('chart_global'), {
    type: 'bar',
    data: {
        labels: {!! json_encode($classesLabels, JSON_UNESCAPED_UNICODE) !!},
        datasets: [{
            label: "% absence moyen",
            data: {!! json_encode($classesPcts) !!},
            backgroundColor: {!! json_encode($classesColors) !!},
            borderRadius: 6
        }]
    },
    options: {
        responsive: true,
        plugins: {
            legend: { display: false },
            tooltip: { callbacks: { label: function(ctx) { return ctx.parsed.y + '%'; } } }
        },
        scales: {
            y: {
                beginAtZero: true,
                title: { display: true, text: "% d'absence" },
                ticks: { callback: function(val) { return val + '%'; } }
            },
            x: { title: { display: true, text: 'Classes' }, ticks: { font: { size: 12 } } }
        }
    }
});
</script>
@endpush

@else
<div style="background:white;padding:40px;border-radius:12px;border:1px solid #e5e7eb;text-align:center;color:#888;font-size:14px;">
    Aucune donnee — utilisez le filtre pour afficher les donnees.
</div>
@endif

@push('scripts')
<script>
function ajouterLigne() {
    const tbody = document.getElementById('tbody-horaire');
    const tr    = document.createElement('tr');
    tr.className = 'ligne-horaire';
    tr.innerHTML = `
        <td style="padding:3px 6px;border-bottom:1px solid #f3f4f6;">
            <input type="text" name="classe[]" placeholder="Ex: TSMD1" style="width:100%;border:none;outline:none;font-size:12px;padding:4px;background:transparent;">
        </td>
        <td style="padding:3px 6px;border-bottom:1px solid #f3f4f6;">
            <input type="number" name="volume[]" placeholder="Ex: 480" style="width:100%;border:none;outline:none;font-size:12px;padding:4px;background:transparent;">
        </td>
        <td style="padding:3px 6px;border-bottom:1px solid #f3f4f6;text-align:center;">
            <button type="button" onclick="supprimerLigne(this)" style="background:none;border:none;color:#dc2626;cursor:pointer;font-size:13px;">✕</button>
        </td>
    `;
    tbody.appendChild(tr);
    tr.querySelector('input[name="classe[]"]').focus();
}

function supprimerLigne(btn) {
    const lignes = document.querySelectorAll('.ligne-horaire');
    if (lignes.length > 1) btn.closest('tr').remove();
}

function preparerEnvoi() {
    const annee  = document.getElementById('global-annee').value;
    const mois   = document.getElementById('global-mois').value;
    const lignes = document.querySelectorAll('.ligne-horaire');
    const hidden = document.getElementById('hidden-inputs');
    hidden.innerHTML = '';

    lignes.forEach(function() {
        const a = document.createElement('input');
        a.type  = 'hidden';
        a.name  = 'annee[]';
        a.value = annee;
        hidden.appendChild(a);

        const m = document.createElement('input');
        m.type  = 'hidden';
        m.name  = 'mois[]';
        m.value = mois;
        hidden.appendChild(m);
    });
}

async function verifierEtEnvoyer() {
    preparerEnvoi();

    const annee   = document.getElementById('global-annee').value;
    const mois    = document.getElementById('global-mois').value;
    const classes = Array.from(document.querySelectorAll('input[name="classe[]"]')).map(i => i.value);
    const volumes = Array.from(document.querySelectorAll('input[name="volume[]"]')).map(i => i.value);

    const formData = new FormData();
    formData.append('_token', document.querySelector('#form-horaire input[name="_token"]').value);
    classes.forEach((c, i) => {
        formData.append('classe[]', c);
        formData.append('annee[]', annee);
        formData.append('mois[]', mois);
        formData.append('volume[]', volumes[i]);
    });

    try {
        const response = await fetch('/absence/horaire-check', {
            method: 'POST',
            body: formData
        });
        const data = await response.json();

        if (data.doublons && data.doublons.length > 0) {
            let message = 'Les classes suivantes existent deja :\n\n';
            data.doublons.forEach(d => {
                message += `• ${d.classe} (${d.mois} ${d.annee}) : ${d.ancien_volume}h → ${d.nouveau_volume}h\n`;
            });
            message += '\nVoulez-vous remplacer ces valeurs ?';

            if (confirm(message)) {
                document.getElementById('form-horaire').submit();
            }
        } else {
            document.getElementById('form-horaire').submit();
        }
    } catch (e) {
        document.getElementById('form-horaire').submit();
    }
}
</script>
@endpush

@endsection