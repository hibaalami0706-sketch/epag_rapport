@extends('layouts.app')
@section('title', 'Dashboard')
@section('content')

<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:20px;">
    <div>
        <div style="font-size:18px;font-weight:600;color:#111827;">Tableau de bord</div>
        <div style="font-size:12px;color:#6b7280;margin-top:2px;">Vue globale de l'etablissement</div>
    </div>
    <form method="GET" action="/dashboard" style="margin:0;">
        <select name="annee_filtre" onchange="this.form.submit()"
            style="font-size:12px;padding:7px 12px;border-radius:8px;border:1px solid #ddd;background:white;color:#374151;cursor:pointer;">
            @foreach($annees as $annee)
            <option value="{{ $annee }}" {{ $annee_filtre == $annee ? 'selected' : '' }}>{{ $annee }}</option>
            @endforeach
        </select>
    </form>
</div>

{{-- 4 cartes metriques --}}
<div style="display:grid;grid-template-columns:repeat(4,1fr);gap:12px;margin-bottom:20px;">
    <div style="background:#eff6ff;padding:16px;border-radius:12px;">
        <div style="font-size:12px;color:#6b7280;margin-bottom:6px;">Total stagiaires</div>
        <div style="font-size:28px;font-weight:700;color:#2563eb;">{{ $total_stagiaires }}</div>
        <div style="font-size:12px;color:#6b7280;margin-top:4px;">{{ $moyennes_par_classe->count() }} classes</div>
    </div>
    <div style="background:#f0fdf4;padding:16px;border-radius:12px;">
        <div style="font-size:12px;color:#6b7280;margin-bottom:6px;">Taux de reussite</div>
        <div style="font-size:28px;font-weight:700;color:#16a34a;">{{ $taux_reussite }}%</div>
        <div style="font-size:12px;color:#6b7280;margin-top:4px;">Admis + Bien</div>
    </div>
    <div style="background:#eff6ff;padding:16px;border-radius:12px;">
        <div style="font-size:12px;color:#6b7280;margin-bottom:6px;">Moyenne generale</div>
        <div style="font-size:28px;font-weight:700;color:#2563eb;">{{ $moyenne_generale }}/20</div>
        <div style="font-size:12px;color:#6b7280;margin-top:4px;">Toutes classes</div>
    </div>
    <div style="background:#fffbeb;padding:16px;border-radius:12px;">
        <div style="font-size:12px;color:#6b7280;margin-bottom:6px;">Taux d'absence moy.</div>
        <div style="font-size:28px;font-weight:700;color:#d97706;">{{ $taux_absence_global }}%</div>
        <div style="font-size:12px;color:#6b7280;margin-top:4px;">{{ $annee_filtre }}</div>
    </div>
</div>

{{-- 2 graphiques --}}
<div style="display:grid;grid-template-columns:1fr 1fr;gap:16px;margin-bottom:20px;">

    {{-- Moyennes par classe --}}
    <div style="background:white;padding:20px;border-radius:12px;border:1px solid #e5e7eb;">
        <div style="font-size:13px;font-weight:600;margin-bottom:16px;">Moyennes par classe</div>
        @if($moyennes_par_classe->count() > 0)
        <div style="display:flex;flex-direction:column;gap:10px;">
            @foreach($moyennes_par_classe as $item)
            @php
                $pct = round($item['moyenne'] / 20 * 100);
                $color = $item['moyenne'] >= 12 ? '#16a34a' : ($item['moyenne'] >= 10 ? '#2563eb' : ($item['moyenne'] >= 8 ? '#d97706' : '#dc2626'));
                $bg    = $item['moyenne'] >= 12 ? '#16a34a' : ($item['moyenne'] >= 10 ? '#2563eb' : ($item['moyenne'] >= 8 ? '#d97706' : '#dc2626'));
            @endphp
            <div>
                <div style="display:flex;justify-content:space-between;font-size:12px;margin-bottom:5px;">
                    <span style="color:#374151;font-weight:500;">{{ $item['classe'] }}</span>
                    <span style="font-weight:600;color:{{ $color }};">{{ $item['moyenne'] }}/20</span>
                </div>
                <div style="background:#f3f4f6;border-radius:4px;height:8px;overflow:hidden;">
                    <div style="width:{{ $pct }}%;background:{{ $bg }};height:100%;border-radius:4px;"></div>
                </div>
            </div>
            @endforeach
        </div>
        @else
        <div style="text-align:center;color:#888;font-size:13px;padding:20px 0;">Aucune donnee de moyennes.</div>
        @endif
        <div style="margin-top:16px;"><canvas id="chart_moyennes" height="80"></canvas></div>
    </div>

    {{-- Absences par mois --}}
    <div style="background:white;padding:20px;border-radius:12px;border:1px solid #e5e7eb;">
        <div style="font-size:13px;font-weight:600;margin-bottom:16px;">Absences par mois (%)</div>
        @if($absences_par_mois->count() > 0)
        <div style="display:flex;flex-direction:column;gap:10px;">
            @foreach($absences_par_mois as $item)
            @php
                $pct_abs = min($item['taux'] * 4, 100);
                $color_abs = $item['taux'] <= 5 ? '#16a34a' : ($item['taux'] <= 10 ? '#d97706' : '#dc2626');
            @endphp
            <div>
                <div style="display:flex;justify-content:space-between;font-size:12px;margin-bottom:5px;">
                    <span style="color:#374151;font-weight:500;">{{ $item['mois'] }}</span>
                    <span style="font-weight:600;color:{{ $color_abs }};">{{ $item['taux'] }}%</span>
                </div>
                <div style="background:#f3f4f6;border-radius:4px;height:8px;overflow:hidden;">
                    <div style="width:{{ $pct_abs }}%;background:{{ $color_abs }};height:100%;border-radius:4px;"></div>
                </div>
            </div>
            @endforeach
        </div>
        @else
        <div style="text-align:center;color:#888;font-size:13px;padding:20px 0;">Aucune donnee d'absences.</div>
        @endif
        <div style="margin-top:16px;"><canvas id="chart_absences" height="80"></canvas></div>
    </div>

</div>

{{-- Tableau recapitulatif --}}
<div style="background:white;padding:20px;border-radius:12px;border:1px solid #e5e7eb;">
    <div style="font-size:13px;font-weight:600;margin-bottom:16px;">Recapitulatif par classe</div>
    @if($moyennes_par_classe->count() > 0)
    <div style="overflow-x:auto;">
    <table style="width:100%;border-collapse:collapse;font-size:12px;">
        <thead>
            <tr style="background:#f9fafb;">
                <th style="padding:10px 12px;text-align:left;color:#555;font-weight:500;border-bottom:1px solid #e5e7eb;">Classe</th>
                <th style="padding:10px 12px;text-align:center;color:#555;font-weight:500;border-bottom:1px solid #e5e7eb;">Stagiaires</th>
                <th style="padding:10px 12px;text-align:center;color:#555;font-weight:500;border-bottom:1px solid #e5e7eb;">Moyenne</th>
                <th style="padding:10px 12px;text-align:center;color:#555;font-weight:500;border-bottom:1px solid #e5e7eb;">Admis</th>
                <th style="padding:10px 12px;text-align:center;color:#555;font-weight:500;border-bottom:1px solid #e5e7eb;">Rattrapage</th>
                <th style="padding:10px 12px;text-align:center;color:#555;font-weight:500;border-bottom:1px solid #e5e7eb;">Echec</th>
                <th style="padding:10px 12px;text-align:center;color:#555;font-weight:500;border-bottom:1px solid #e5e7eb;">Absence moy.</th>
                <th style="padding:10px 12px;text-align:center;color:#555;font-weight:500;border-bottom:1px solid #e5e7eb;">Statut</th>
            </tr>
        </thead>
        <tbody>
            @foreach($moyennes_par_classe as $item)
            @php
                $abs_classe = $absences_par_classe[$item['classe']] ?? '--';
                $moy = $item['moyenne'];
                $color_moy = $moy >= 12 ? '#16a34a' : ($moy >= 10 ? '#2563eb' : ($moy >= 8 ? '#d97706' : '#dc2626'));
            @endphp
            <tr style="border-bottom:1px solid #f3f4f6;">
                <td style="padding:10px 12px;font-weight:500;">{{ $item['classe'] }}</td>
                <td style="padding:10px 12px;text-align:center;">{{ $item['nb'] }}</td>
                <td style="padding:10px 12px;text-align:center;font-weight:600;color:{{ $color_moy }};">{{ $moy }}/20</td>
                <td style="padding:10px 12px;text-align:center;">{{ $item['admis'] }}</td>
                <td style="padding:10px 12px;text-align:center;">{{ $item['rattrapage'] }}</td>
                <td style="padding:10px 12px;text-align:center;">{{ $item['echec'] }}</td>
                <td style="padding:10px 12px;text-align:center;">
                    @if(is_numeric($abs_classe))
                        <span style="color:{{ $abs_classe <= 5 ? '#16a34a' : ($abs_classe <= 10 ? '#d97706' : '#dc2626') }};font-weight:500;">
                            {{ $abs_classe }}%
                        </span>
                    @else
                        <span style="color:#9ca3af;">--</span>
                    @endif
                </td>
                <td style="padding:10px 12px;text-align:center;">
                    @if($moy >= 12)
                        <span style="background:#f0fdf4;color:#16a34a;padding:3px 10px;border-radius:20px;font-size:11px;font-weight:500;">Bien</span>
                    @elseif($moy >= 10)
                        <span style="background:#eff6ff;color:#2563eb;padding:3px 10px;border-radius:20px;font-size:11px;font-weight:500;">Admis</span>
                    @elseif($moy >= 8)
                        <span style="background:#fffbeb;color:#d97706;padding:3px 10px;border-radius:20px;font-size:11px;font-weight:500;">Rattrapage</span>
                    @else
                        <span style="background:#fef2f2;color:#dc2626;padding:3px 10px;border-radius:20px;font-size:11px;font-weight:500;">Echec</span>
                    @endif
                </td>
            </tr>
            @endforeach
        </tbody>
    </table>
    </div>
    @else
    <div style="text-align:center;color:#888;font-size:13px;padding:20px 0;">
        Aucune donnee — importez des notes pour voir le tableau.
    </div>
    @endif
</div>

@push('scripts')
@if($moyennes_par_classe->count() > 0)
@php
    $classes  = $moyennes_par_classe->pluck('classe')->toArray();
    $moyennes_vals = $moyennes_par_classe->pluck('moyenne')->toArray();
    $colors_moy = array_map(function($m) {
        if ($m >= 12) return 'rgba(22,163,74,0.75)';
        if ($m >= 10) return 'rgba(37,99,235,0.7)';
        if ($m >= 8)  return 'rgba(217,119,6,0.75)';
        return 'rgba(220,38,38,0.75)';
    }, $moyennes_vals);
@endphp
<script>
new Chart(document.getElementById('chart_moyennes'), {
    type: 'bar',
    data: {
        labels: {!! json_encode($classes, JSON_UNESCAPED_UNICODE) !!},
        datasets: [{
            label: 'Moyenne',
            data: {!! json_encode($moyennes_vals) !!},
            backgroundColor: {!! json_encode($colors_moy) !!},
            borderRadius: 4
        }]
    },
    options: {
        responsive: true,
        plugins: { legend: { display: false } },
        scales: {
            y: { beginAtZero: true, max: 20, ticks: { callback: function(v) { return v + '/20'; } } },
            x: { ticks: { font: { size: 11 } } }
        }
    }
});
</script>
@endif

@if($absences_par_mois->count() > 0)
@php
    $mois_labels = $absences_par_mois->pluck('mois')->toArray();
    $taux_vals   = $absences_par_mois->pluck('taux')->toArray();
    $colors_abs  = array_map(function($t) {
        if ($t <= 5)  return 'rgba(22,163,74,0.75)';
        if ($t <= 10) return 'rgba(217,119,6,0.75)';
        return 'rgba(220,38,38,0.75)';
    }, $taux_vals);
@endphp
<script>
new Chart(document.getElementById('chart_absences'), {
    type: 'bar',
    data: {
        labels: {!! json_encode($mois_labels, JSON_UNESCAPED_UNICODE) !!},
        datasets: [{
            label: 'Taux absence %',
            data: {!! json_encode($taux_vals) !!},
            backgroundColor: {!! json_encode($colors_abs) !!},
            borderRadius: 4
        }]
    },
    options: {
        responsive: true,
        plugins: { legend: { display: false } },
        scales: {
            y: { beginAtZero: true, ticks: { callback: function(v) { return v + '%'; } } },
            x: { ticks: { font: { size: 11 } } }
        }
    }
});
</script>
@endif
@endpush

@endsection