@extends('layouts.app')
@section('title', 'Suivi PFE / PFA')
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
</div>
@endif

<div style="display:grid;grid-template-columns:1fr 1fr;gap:16px;margin-bottom:24px;">

    {{-- Import --}}
    <div style="background:white;padding:20px;border-radius:12px;border:1px solid #e5e7eb;">
        <h3 style="font-size:14px;font-weight:600;margin-bottom:12px;">Importer le suivi PFE / PFA</h3>
        <form method="POST" action="/pfe/import" enctype="multipart/form-data">
            @csrf
            <div style="margin-bottom:10px;">
                <label style="font-size:11px;color:#555;display:block;margin-bottom:3px;">Annee scolaire</label>
                <select name="annee_import" style="width:100%;font-size:12px;border:1px solid #ddd;padding:6px;border-radius:6px;">
                    @foreach(['2024-2025','2025-2026','2026-2027','2027-2028'] as $a)
                    <option value="{{ $a }}" {{ $a == '2025-2026' ? 'selected' : '' }}>{{ $a }}</option>
                    @endforeach
                </select>
            </div>
            <div style="display:flex;align-items:center;gap:12px;flex-wrap:wrap;">
                <input type="file" name="fichier" accept=".xlsx,.xls"
                    style="font-size:13px;border:1px solid #ddd;padding:8px;border-radius:8px;flex:1;">
                <button type="submit"
                    style="padding:9px 20px;background:#e0185e;color:white;border:none;border-radius:8px;font-size:13px;cursor:pointer;">
                    Importer
                </button>
            </div>
        </form>

        {{-- Filtre --}}
        <form method="GET" action="/pfe" style="margin-top:16px;padding-top:16px;border-top:1px solid #e5e7eb;">
            <p style="font-size:12px;font-weight:600;color:#555;margin-bottom:8px;">Filtrer :</p>
            <div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap;">
                <select name="annee_filtre" style="font-size:12px;border:1px solid #ddd;padding:7px 10px;border-radius:6px;flex:1;">
                    <option value="">-- Annee scolaire --</option>
                    @foreach(['2024-2025','2025-2026','2026-2027','2027-2028'] as $annee)
                    <option value="{{ $annee }}" {{ $annee_filtre == $annee ? 'selected' : '' }}>{{ $annee }}</option>
                    @endforeach
                </select>
                <select name="classe_filtre" style="font-size:12px;border:1px solid #ddd;padding:7px 10px;border-radius:6px;flex:1;">
                    <option value="">-- Classe --</option>
                    @foreach($classesDisponibles as $cl)
                    <option value="{{ $cl }}" {{ $classe_filtre == $cl ? 'selected' : '' }}>{{ $cl }}</option>
                    @endforeach
                </select>
                <button type="submit"
                    style="padding:7px 16px;background:#e0185e;color:white;border:none;border-radius:6px;font-size:12px;cursor:pointer;font-weight:500;">
                    Chercher
                </button>
                @if($annee_filtre)
                <a href="/pfe" style="padding:7px 12px;background:#f3f4f6;color:#555;border-radius:6px;font-size:12px;text-decoration:none;">Effacer</a>
                @endif
            </div>
        </form>
    </div>

    {{-- Stats --}}
    <div style="background:white;padding:20px;border-radius:12px;border:1px solid #e5e7eb;">
        <h3 style="font-size:14px;font-weight:600;margin-bottom:16px;">Statistiques globales</h3>
        @if($pfes->count() > 0)
        @php
            $moy_globale = round($pfes->avg('avancement'), 1);
            $total_etu   = $pfes->count();
            $avances     = $pfes->where('avancement', '>=', 50)->count();
            $en_retard   = $pfes->where('avancement', '<', 25)->count();
        @endphp
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;">
            <div style="background:#fff0f5;padding:12px;border-radius:8px;text-align:center;">
                <div style="font-size:22px;font-weight:700;color:#e0185e;">{{ $total_etu }}</div>
                <div style="font-size:11px;color:#555;">Total etudiants</div>
            </div>
            <div style="background:#f0fdf4;padding:12px;border-radius:8px;text-align:center;">
                <div style="font-size:22px;font-weight:700;color:#16a34a;">{{ $moy_globale }}%</div>
                <div style="font-size:11px;color:#555;">Avancement moyen</div>
            </div>
            <div style="background:#eff6ff;padding:12px;border-radius:8px;text-align:center;">
                <div style="font-size:22px;font-weight:700;color:#2563eb;">{{ $avances }}</div>
                <div style="font-size:11px;color:#555;">Avances (≥50%)</div>
            </div>
            <div style="background:#fef2f2;padding:12px;border-radius:8px;text-align:center;">
                <div style="font-size:22px;font-weight:700;color:#dc2626;">{{ $en_retard }}</div>
                <div style="font-size:11px;color:#555;">En retard (&lt;25%)</div>
            </div>
        </div>
        @else
        <div style="text-align:center;color:#888;font-size:13px;padding:20px 0;">
            Importez un fichier pour voir les statistiques.
        </div>
        @endif
    </div>

</div>

{{-- Boutons --}}
<div style="display:flex;justify-content:flex-end;gap:12px;margin-bottom:24px;">
    @if($pfes->count() > 0)
    <button type="button" onclick="exporterPfe()"
        style="padding:10px 24px;background:#16a34a;color:white;border:none;border-radius:8px;font-size:13px;font-weight:500;cursor:pointer;">
        ⬇ Exporter en Excel
    </button>
    @endif
    <form method="POST" action="/pfe/reset" style="margin:0;">
        @csrf
        <button type="submit"
            style="padding:10px 24px;background:#6b7280;color:white;border:none;border-radius:8px;font-size:13px;font-weight:500;cursor:pointer;">
            Effacer affichage
        </button>
    </form>
    <form method="POST" action="/pfe/reset-total" style="margin:0;">
        @csrf
        <button type="submit"
            onclick="return confirm('Supprimer TOUTES les donnees PFE/PFA ?')"
            style="padding:10px 24px;background:#dc2626;color:white;border:none;border-radius:8px;font-size:13px;font-weight:500;cursor:pointer;">
            Supprimer tout
        </button>
    </form>
</div>

@if($pfes->count() > 0)
@php
    // Trier les classes par avancement croissant
    $grouped = $pfes->groupBy('classe');
    $grouped = $grouped->sortBy(fn($items) => $items->avg('avancement'));
@endphp

{{-- Graphique comparaison classes --}}
@if($grouped->count() > 0)
<div style="background:white;border-radius:12px;border:1px solid #e5e7eb;padding:20px;margin-bottom:24px;">
    <h3 style="font-size:14px;font-weight:600;margin-bottom:16px;">Comparaison avancement par classe</h3>
    <div style="display:grid;grid-template-columns:2fr 1fr;gap:24px;align-items:start;">
        <div><canvas id="chart_global" height="80"></canvas></div>
        <div>
            <table style="width:100%;border-collapse:collapse;font-size:12px;">
                <thead>
                    <tr style="background:#f9fafb;">
                        <th style="padding:8px 10px;text-align:left;color:#555;font-weight:500;border-bottom:1px solid #e5e7eb;">Classe</th>
                        <th style="padding:8px 10px;text-align:center;color:#555;font-weight:500;border-bottom:1px solid #e5e7eb;">Type</th>
                        <th style="padding:8px 10px;text-align:center;color:#555;font-weight:500;border-bottom:1px solid #e5e7eb;">Etudiants</th>
                        <th style="padding:8px 10px;text-align:center;color:#555;font-weight:500;border-bottom:1px solid #e5e7eb;">Avancement</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($grouped as $cl => $items)
                    @php $moy_cl = round($items->avg('avancement'), 1); @endphp
                    <tr style="border-bottom:1px solid #f3f4f6;">
                        <td style="padding:8px 10px;font-weight:500;">{{ $cl }}</td>
                        <td style="padding:8px 10px;text-align:center;">
                            <span style="background:{{ $items->first()->type == 'PFE' ? '#eff6ff' : '#fff0f5' }};
                                color:{{ $items->first()->type == 'PFE' ? '#2563eb' : '#e0185e' }};
                                padding:2px 8px;border-radius:20px;font-size:11px;font-weight:500;">
                                {{ $items->first()->type }}
                            </span>
                        </td>
                        <td style="padding:8px 10px;text-align:center;">{{ $items->count() }}</td>
                        <td style="padding:8px 10px;text-align:center;">
                            <div style="display:flex;align-items:center;gap:6px;">
                                <div style="flex:1;background:#f3f4f6;border-radius:4px;height:6px;">
                                    <div style="width:{{ $moy_cl }}%;background:{{ $moy_cl >= 75 ? '#16a34a' : ($moy_cl >= 50 ? '#2563eb' : ($moy_cl >= 25 ? '#d97706' : '#dc2626')) }};height:100%;border-radius:4px;"></div>
                                </div>
                                <span style="font-weight:600;font-size:11px;color:{{ $moy_cl >= 75 ? '#16a34a' : ($moy_cl >= 50 ? '#2563eb' : ($moy_cl >= 25 ? '#d97706' : '#dc2626')) }};">
                                    {{ $moy_cl }}%
                                </span>
                            </div>
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>
@endif

{{-- Tableau par classe --}}
@foreach($grouped as $classe => $etudiants)
@php
    $moy_classe  = round($etudiants->avg('avancement'), 1);
    $chartId     = 'chart_' . preg_replace('/[^a-z0-9]/', '_', strtolower($classe));
    $type_projet = $etudiants->first()->type;
    $etudiants_sorted = $etudiants->sortBy('avancement')->values();
@endphp
<div style="background:white;border-radius:12px;border:1px solid #e5e7eb;margin-bottom:24px;overflow:hidden;">
    <div style="background:#fff0f5;padding:12px 16px;border-bottom:1px solid #e5e7eb;display:flex;justify-content:space-between;align-items:center;">
        <div style="display:flex;align-items:center;gap:10px;">
            <span style="font-size:14px;font-weight:600;color:#e0185e;">{{ $classe }}</span>
            <span style="background:{{ $type_projet == 'PFE' ? '#eff6ff' : '#fff0f5' }};
                color:{{ $type_projet == 'PFE' ? '#2563eb' : '#e0185e' }};
                padding:3px 10px;border-radius:20px;font-size:11px;font-weight:500;
                border:1px solid {{ $type_projet == 'PFE' ? '#bfdbfe' : '#fecdd3' }};">
                {{ $type_projet }}
            </span>
        </div>
        <span style="font-size:12px;color:#555;">
            {{ $etudiants->count() }} etudiants — Avancement moyen :
            <strong style="color:{{ $moy_classe >= 75 ? '#16a34a' : ($moy_classe >= 50 ? '#2563eb' : ($moy_classe >= 25 ? '#d97706' : '#dc2626')) }};">
                {{ $moy_classe }}%
            </strong>
        </span>
    </div>

    <div style="overflow-x:auto;">
    <table style="width:100%;border-collapse:collapse;font-size:12px;">
        <thead>
            <tr style="background:#f9fafb;">
                <th style="padding:10px 12px;text-align:left;color:#555;font-weight:500;border-bottom:1px solid #e5e7eb;">Etudiant</th>
                <th style="padding:10px 12px;text-align:left;color:#555;font-weight:500;border-bottom:1px solid #e5e7eb;">Sujet</th>
                <th style="padding:10px 12px;text-align:left;color:#555;font-weight:500;border-bottom:1px solid #e5e7eb;">Encadrant</th>
                <th style="padding:10px 12px;text-align:center;color:#555;font-weight:500;border-bottom:1px solid #e5e7eb;min-width:180px;">Avancement</th>
                <th style="padding:10px 12px;text-align:center;color:#555;font-weight:500;border-bottom:1px solid #e5e7eb;">Etapes</th>
                <th style="padding:10px 12px;text-align:center;color:#555;font-weight:500;border-bottom:1px solid #e5e7eb;">Statut</th>
            </tr>
        </thead>
        <tbody>
            @foreach($etudiants_sorted as $e)
            @php
                $pct   = $e->avancement;
                $color = $pct >= 75 ? '#16a34a' : ($pct >= 50 ? '#2563eb' : ($pct >= 25 ? '#d97706' : '#dc2626'));
                $bg    = $pct >= 75 ? '#f0fdf4' : ($pct >= 50 ? '#eff6ff' : ($pct >= 25 ? '#fffbeb' : '#fef2f2'));
            @endphp
            <tr style="border-bottom:1px solid #f3f4f6;">
                <td style="padding:10px 12px;font-weight:500;">{{ $e->nom }}</td>
                <td style="padding:10px 12px;color:#555;font-size:11px;max-width:200px;">
                    {{ Str::limit($e->sujet, 50) ?: '--' }}
                </td>
                <td style="padding:10px 12px;color:#555;font-size:11px;">{{ $e->encadrant ?: '--' }}</td>
                <td style="padding:10px 12px;">
                    <div style="display:flex;align-items:center;gap:8px;">
                        <div style="flex:1;background:#f3f4f6;border-radius:4px;height:8px;overflow:hidden;">
                            <div style="width:{{ $pct }}%;background:{{ $color }};height:100%;border-radius:4px;"></div>
                        </div>
                        <span style="font-weight:600;font-size:12px;color:{{ $color }};min-width:38px;">{{ $pct }}%</span>
                    </div>
                </td>
                <td style="padding:10px 12px;text-align:center;font-size:12px;color:#555;">
                    {{ $e->etapes_faites }}/{{ $e->total_etapes }}
                </td>
                <td style="padding:10px 12px;text-align:center;">
                    <span style="background:{{ $bg }};color:{{ $color }};padding:3px 10px;border-radius:20px;font-size:11px;font-weight:500;">
                        @if($pct >= 75) Avance
                        @elseif($pct >= 50) En cours
                        @elseif($pct >= 25) Debutant
                        @else En retard
                        @endif
                    </span>
                </td>
            </tr>
            @endforeach
        </tbody>
    </table>
    </div>

    {{-- Graphique par classe --}}
    <div style="padding:16px;">
        <canvas id="{{ $chartId }}" height="60"></canvas>
    </div>
</div>
@endforeach

@else
<div style="background:white;padding:40px;border-radius:12px;border:1px solid #e5e7eb;text-align:center;color:#888;font-size:14px;">
    Aucune donnee — importez un fichier Excel de suivi PFE/PFA.
</div>
@endif

@push('scripts')
@if($pfes->count() > 0)

{{-- Graphique global trié par avancement croissant --}}
@php
    $grouped_sorted = $pfes->groupBy('classe')->sortBy(fn($i) => $i->avg('avancement'));
    $cls_labels = $grouped_sorted->keys()->toArray();
    $cls_avance = $grouped_sorted->map(fn($i) => round($i->avg('avancement'), 1))->values()->toArray();
    $cls_colors = array_map(function($v) {
        if ($v >= 75) return 'rgba(22,163,74,0.75)';
        if ($v >= 50) return 'rgba(37,99,235,0.7)';
        if ($v >= 25) return 'rgba(217,119,6,0.75)';
        return 'rgba(220,38,38,0.75)';
    }, $cls_avance);
@endphp
<script>
new Chart(document.getElementById('chart_global'), {
    type: 'bar',
    data: {
        labels: {!! json_encode($cls_labels, JSON_UNESCAPED_UNICODE) !!},
        datasets: [{
            label: 'Avancement moyen %',
            data: {!! json_encode($cls_avance) !!},
            backgroundColor: {!! json_encode($cls_colors) !!},
            borderRadius: 6
        }]
    },
    options: {
        responsive: true,
        plugins: { legend: { display: false } },
        scales: {
            y: { beginAtZero: true, max: 100, ticks: { callback: function(v) { return v + '%'; } } },
            x: { ticks: { font: { size: 11 } } }
        }
    }
});
</script>

{{-- Graphiques par classe triés croissant --}}
@php $grouped2 = $pfes->groupBy('classe'); @endphp
@foreach($grouped2 as $classe => $etudiants)
@php
    $sorted_etu = $etudiants->sortBy('avancement')->values();
    $noms2      = $sorted_etu->pluck('nom')->toArray();
    $avances2   = $sorted_etu->pluck('avancement')->toArray();
    $colors2    = array_map(function($v) {
        if ($v >= 75) return 'rgba(22,163,74,0.75)';
        if ($v >= 50) return 'rgba(37,99,235,0.7)';
        if ($v >= 25) return 'rgba(217,119,6,0.75)';
        return 'rgba(220,38,38,0.75)';
    }, $avances2);
    $chartId2 = 'chart_' . preg_replace('/[^a-z0-9]/', '_', strtolower($classe));
@endphp
<script>
new Chart(document.getElementById('{!! $chartId2 !!}'), {
    type: 'bar',
    data: {
        labels: {!! json_encode($noms2, JSON_UNESCAPED_UNICODE) !!},
        datasets: [{
            label: 'Avancement %',
            data: {!! json_encode($avances2) !!},
            backgroundColor: {!! json_encode($colors2) !!},
            borderRadius: 4
        }]
    },
    options: {
        responsive: true,
        plugins: { legend: { display: false } },
        scales: {
            y: { beginAtZero: true, max: 100, ticks: { callback: function(v) { return v + '%'; } } },
            x: { ticks: { maxRotation: 45, font: { size: 11 } } }
        }
    }
});
</script>
@endforeach
@endif

<script>
function exporterPfe() {
    const params = new URLSearchParams();
    @if($annee_filtre)
    params.set('annee_filtre', '{{ $annee_filtre }}');
    @endif
    @if($classe_filtre)
    params.set('classe_filtre', '{{ $classe_filtre }}');
    @endif
    window.location.href = '/pfe/export?' + params.toString();
}
</script>
@endpush

@endsection