@extends('layouts.app')
@section('title', 'Moyennes')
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

@if($errors->any())
<div style="background:#fef2f2;color:#dc2626;padding:12px 16px;border-radius:8px;margin-bottom:20px;font-size:13px;">
    {{ $errors->first() }}
</div>
@endif

<div style="display:grid;grid-template-columns:1fr 1fr;gap:16px;margin-bottom:24px;">

    {{-- Import notes --}}
    <div style="background:white;padding:20px;border-radius:12px;border:1px solid #e5e7eb;">
        <h3 style="font-size:14px;font-weight:600;margin-bottom:12px;">Importer les notes</h3>
        <form method="POST" action="/moyenne/import" enctype="multipart/form-data">
            @csrf
            <input type="hidden" name="mois_import" value="Annuel">
            <div style="margin-bottom:10px;">
                <label style="font-size:11px;color:#555;display:block;margin-bottom:3px;">Annee scolaire</label>
                <select name="annee_import" style="width:100%;font-size:12px;border:1px solid #ddd;padding:6px;border-radius:6px;">
                    @foreach(['2024-2025','2025-2026','2026-2027','2027-2028','2028-2029','2029-2030','2030-2031'] as $a)
                    <option value="{{ $a }}" {{ $a == '2025-2026' ? 'selected' : '' }}>{{ $a }}</option>
                    @endforeach
                </select>
            </div>
            <div style="display:flex;align-items:center;gap:12px;flex-wrap:wrap;">
                <input type="file" name="fichiers[]" accept=".xlsx,.xls" multiple style="font-size:13px;border:1px solid #ddd;padding:8px;border-radius:8px;flex:1;">
                <button type="submit" style="padding:9px 20px;background:#2563eb;color:white;border:none;border-radius:8px;font-size:13px;cursor:pointer;">Importer</button>
            </div>
            <p style="font-size:12px;color:#888;margin-top:8px;">Plusieurs fichiers avec Ctrl+clic</p>
        </form>

        {{-- Filtre --}}
        <form method="GET" action="/moyenne" style="margin-top:16px;padding-top:16px;border-top:1px solid #e5e7eb;">
            <p style="font-size:12px;font-weight:600;color:#555;margin-bottom:8px;">Filtrer par annee scolaire :</p>
            <div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap;">
                <select name="annee_filtre" style="font-size:12px;border:1px solid #ddd;padding:7px 10px;border-radius:6px;flex:1;">
                    <option value="">-- Annee scolaire --</option>
                    @foreach(['2024-2025','2025-2026','2026-2027','2027-2028','2028-2029','2029-2030','2030-2031'] as $annee)
                    <option value="{{ $annee }}" {{ $annee_filtre == $annee ? 'selected' : '' }}>{{ $annee }}</option>
                    @endforeach
                </select>
                <button type="submit" style="padding:7px 16px;background:#2563eb;color:white;border:none;border-radius:6px;font-size:12px;cursor:pointer;font-weight:500;">
                    Chercher
                </button>
                @if($annee_filtre)
                <a href="/moyenne" style="padding:7px 12px;background:#f3f4f6;color:#555;border-radius:6px;font-size:12px;text-decoration:none;">Effacer</a>
                @endif
            </div>
            @if($annee_filtre)
            <div style="margin-top:8px;font-size:12px;color:#2563eb;font-weight:500;">
                Affichage : {{ $annee_filtre }}
            </div>
            @endif
        </form>
    </div>

    {{-- Stats rapides --}}
    <div style="background:white;padding:20px;border-radius:12px;border:1px solid #e5e7eb;">
        <h3 style="font-size:14px;font-weight:600;margin-bottom:16px;">Statistiques</h3>
        @if($moyennes->count() > 0)
        @php
            $total      = $moyennes->count();
            $admis      = $moyennes->where('statut', 'Admis')->count() + $moyennes->where('statut', 'Bien')->count();
            $rattrapage = $moyennes->where('statut', 'Rattrapage')->count();
            $echec      = $moyennes->where('statut', 'Echec')->count();
            $moy_gen    = round($moyennes->avg('moyenne_generale'), 2);
        @endphp
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;">
            <div style="background:#eff6ff;padding:12px;border-radius:8px;text-align:center;">
                <div style="font-size:22px;font-weight:700;color:#2563eb;">{{ $total }}</div>
                <div style="font-size:11px;color:#555;">Total stagiaires</div>
            </div>
            <div style="background:#f0fdf4;padding:12px;border-radius:8px;text-align:center;">
                <div style="font-size:22px;font-weight:700;color:#16a34a;">{{ $admis }}</div>
                <div style="font-size:11px;color:#555;">Admis / Bien</div>
            </div>
            <div style="background:#fffbeb;padding:12px;border-radius:8px;text-align:center;">
                <div style="font-size:22px;font-weight:700;color:#d97706;">{{ $rattrapage }}</div>
                <div style="font-size:11px;color:#555;">Rattrapage</div>
            </div>
            <div style="background:#fef2f2;padding:12px;border-radius:8px;text-align:center;">
                <div style="font-size:22px;font-weight:700;color:#dc2626;">{{ $echec }}</div>
                <div style="font-size:11px;color:#555;">Echec</div>
            </div>
        </div>
        <div style="margin-top:12px;padding:12px;background:#f9fafb;border-radius:8px;text-align:center;">
            <div style="font-size:20px;font-weight:700;color:#374151;">{{ $moy_gen }}/20</div>
            <div style="font-size:11px;color:#555;">Moyenne generale de la classe</div>
        </div>
        @else
        <div style="text-align:center;color:#888;font-size:13px;padding:20px 0;">
            Importez des notes pour voir les statistiques.
        </div>
        @endif
    </div>

</div>

{{-- Choix des colonnes --}}
@if($moyennes->count() > 0)
<div style="background:white;border-radius:12px;border:1px solid #e5e7eb;padding:16px;margin-bottom:24px;">
    <div style="font-size:13px;font-weight:600;color:#374151;margin-bottom:12px;">📊 Colonnes a afficher / exporter</div>
    <div style="display:flex;flex-wrap:wrap;gap:10px;">
        @foreach([
            'moyenne'    => 'Moyenne Generale',
            'soutenance' => 'Soutenance',
            'stage'      => 'Stage',
            'statut'     => 'Statut',
            'cc'         => 'Controles Continus (CC)',
            'efmt'       => 'EFMT',
            'efmp'       => 'EFMP',
        ] as $key => $label)
        <label style="display:flex;align-items:center;gap:6px;font-size:12px;cursor:pointer;padding:6px 14px;background:#f3f4f6;border-radius:20px;border:2px solid #e5e7eb;user-select:none;">
            <input type="checkbox" {{ in_array($key, ['moyenne','statut']) ? 'checked' : '' }}
                   onchange="toggleColonne('{{ $key }}')" id="chk_{{ $key }}" style="cursor:pointer;">
            {{ $label }}
        </label>
        @endforeach
    </div>
</div>
@endif

{{-- Boutons --}}
<div style="display:flex;justify-content:flex-end;gap:12px;margin-bottom:24px;">
    @if($moyennes->count() > 0)
    <button type="button" onclick="exporterAvecColonnes()"
        style="padding:10px 24px;background:#16a34a;color:white;border:none;border-radius:8px;font-size:13px;font-weight:500;cursor:pointer;">
        ⬇ Exporter en Excel
    </button>
    @endif
    <form method="POST" action="/moyenne/reset" style="margin:0;">
        @csrf
        <button type="submit" style="padding:10px 24px;background:#6b7280;color:white;border:none;border-radius:8px;font-size:13px;font-weight:500;cursor:pointer;">
            Effacer affichage
        </button>
    </form>
    <form method="POST" action="/moyenne/reset-total" style="margin:0;">
        @csrf
        <button type="submit"
                onclick="return confirm('Supprimer TOUTES les notes definitivement ?')"
                style="padding:10px 24px;background:#dc2626;color:white;border:none;border-radius:8px;font-size:13px;font-weight:500;cursor:pointer;">
            Supprimer tout
        </button>
    </form>
</div>

@if($moyennes->count() > 0)

@php $grouped = $moyennes->groupBy('classe'); @endphp

@foreach($grouped as $classe => $stagiaires)
@php
    $chartId    = 'chart_' . preg_replace('/[^a-z0-9]/', '_', strtolower($classe));
    $moy_classe = round($stagiaires->avg('moyenne_generale'), 2);
@endphp

<div style="background:white;border-radius:12px;border:1px solid #e5e7eb;margin-bottom:24px;overflow:hidden;">
    <div style="background:#eff6ff;padding:12px 16px;border-bottom:1px solid #e5e7eb;display:flex;justify-content:space-between;align-items:center;">
        <span style="font-size:14px;font-weight:600;color:#2563eb;">Classe : {{ $classe }}</span>
        <span style="font-size:12px;color:#555;">
            {{ $stagiaires->count() }} stagiaires — Moyenne : {{ $moy_classe }}/20
        </span>
    </div>

    <div style="overflow-x:auto;">
    <table style="width:100%;border-collapse:collapse;font-size:12px;">
        <thead>
            <tr style="background:#f9fafb;">
                <th style="padding:10px 12px;text-align:center;color:#555;font-weight:500;border-bottom:1px solid #e5e7eb;white-space:nowrap;">Rang</th>
                <th style="padding:10px 12px;text-align:left;color:#555;font-weight:500;border-bottom:1px solid #e5e7eb;white-space:nowrap;">Stagiaire</th>
                <th class="col-moyenne" style="padding:10px 12px;text-align:center;color:#555;font-weight:500;border-bottom:1px solid #e5e7eb;white-space:nowrap;">Moyenne</th>
                <th class="col-soutenance" style="padding:10px 12px;text-align:center;color:#555;font-weight:500;border-bottom:1px solid #e5e7eb;white-space:nowrap;display:none;">Soutenance</th>
                <th class="col-stage" style="padding:10px 12px;text-align:center;color:#555;font-weight:500;border-bottom:1px solid #e5e7eb;white-space:nowrap;display:none;">Stage</th>
                <th class="col-statut" style="padding:10px 12px;text-align:center;color:#555;font-weight:500;border-bottom:1px solid #e5e7eb;white-space:nowrap;">Statut</th>
                <th class="col-cc" style="padding:10px 12px;text-align:left;color:#555;font-weight:500;border-bottom:1px solid #e5e7eb;min-width:340px;display:none;">CC par matiere</th>
                <th class="col-efmt" style="padding:10px 12px;text-align:left;color:#555;font-weight:500;border-bottom:1px solid #e5e7eb;min-width:260px;display:none;">EFMT par matiere</th>
                <th class="col-efmp" style="padding:10px 12px;text-align:left;color:#555;font-weight:500;border-bottom:1px solid #e5e7eb;min-width:260px;display:none;">EFMP par matiere</th>
            </tr>
        </thead>
        <tbody>
            @foreach($stagiaires->sortBy('rang') as $s)
            @php $notes_data = is_array($s->notes) ? $s->notes : json_decode($s->notes, true); @endphp
            <tr style="border-bottom:1px solid #f3f4f6;vertical-align:top;">
                <td style="padding:10px 12px;text-align:center;font-weight:600;color:#6b7280;">{{ $s->rang }}</td>
                <td style="padding:10px 12px;">
                    <div style="font-weight:500;">{{ $s->nom }}</div>
                    @if($s->matricule)
                    <div style="font-size:11px;color:#888;">{{ $s->matricule }}</div>
                    @endif
                </td>
                <td class="col-moyenne" style="padding:10px 12px;text-align:center;font-weight:700;font-size:13px;
                    color:{{ $s->moyenne_generale >= 12 ? '#16a34a' : ($s->moyenne_generale >= 10 ? '#2563eb' : ($s->moyenne_generale >= 8 ? '#d97706' : '#dc2626')) }}">
                    {{ $s->moyenne_generale ?? '--' }}/20
                </td>
                <td class="col-soutenance" style="padding:10px 12px;text-align:center;display:none;">{{ $s->soutenance ?? '--' }}</td>
                <td class="col-stage" style="padding:10px 12px;text-align:center;display:none;">{{ $s->stage ?? '--' }}</td>
                <td class="col-statut" style="padding:10px 12px;text-align:center;">
                    @if($s->statut == 'Bien')
                        <span style="background:#f0fdf4;color:#16a34a;padding:3px 10px;border-radius:20px;font-size:11px;font-weight:500;">Bien</span>
                    @elseif($s->statut == 'Admis')
                        <span style="background:#eff6ff;color:#2563eb;padding:3px 10px;border-radius:20px;font-size:11px;font-weight:500;">Admis</span>
                    @elseif($s->statut == 'Rattrapage')
                        <span style="background:#fffbeb;color:#d97706;padding:3px 10px;border-radius:20px;font-size:11px;font-weight:500;">Rattrapage</span>
                    @elseif($s->statut == 'Echec')
                        <span style="background:#fef2f2;color:#dc2626;padding:3px 10px;border-radius:20px;font-size:11px;font-weight:500;">Echec</span>
                    @else
                        <span style="background:#f3f4f6;color:#6b7280;padding:3px 10px;border-radius:20px;font-size:11px;font-weight:500;">{{ $s->statut }}</span>
                    @endif
                </td>

                {{-- CC par matiere --}}
                <td class="col-cc" style="padding:10px 12px;display:none;">
                    @if($notes_data)
                    <div style="display:flex;flex-direction:column;gap:5px;">
                        @foreach($notes_data as $mat)
                        @if(!in_array(trim($mat['matiere']), ['Soutenance', 'Stage en entreprise']))
                        @php
                            $cc_list = $mat['cc'] ?? [];
                            $cc_vals = array_values(array_filter($cc_list, fn($v) => $v !== null && $v !== '--' && $v !== ''));
                            $moy_cc  = count($cc_vals) > 0 ? round(array_sum($cc_vals) / count($cc_vals), 2) : null;
                        @endphp
                        <div style="display:flex;align-items:center;gap:5px;flex-wrap:wrap;">
                            <span style="color:#374151;font-size:10px;min-width:160px;max-width:160px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;"
                                  title="{{ $mat['matiere'] }} (coeff {{ $mat['coeff'] }})">
                                {{ Str::limit($mat['matiere'], 22) }} (c{{ $mat['coeff'] }})
                            </span>
                            @if(!empty($cc_list))
                                @foreach($cc_list as $i => $cc_val)
                                <span style="background:#eff6ff;color:#2563eb;padding:2px 6px;border-radius:4px;font-size:10px;white-space:nowrap;">
                                    CC{{ $i+1 }}: {{ $cc_val ?? '--' }}
                                </span>
                                @endforeach
                                @if($moy_cc !== null)
                                <span style="padding:2px 7px;border-radius:4px;font-size:10px;font-weight:700;white-space:nowrap;
                                    background:{{ $moy_cc >= 10 ? '#f0fdf4' : '#fef2f2' }};
                                    color:{{ $moy_cc >= 10 ? '#16a34a' : '#dc2626' }};">
                                    Moy: {{ $moy_cc }}
                                </span>
                                @endif
                            @else
                            <span style="padding:2px 8px;border-radius:4px;font-size:10px;background:#f3f4f6;color:#9ca3af;">--</span>
                            @endif
                        </div>
                        @endif
                        @endforeach
                    </div>
                    @endif
                </td>

                {{-- EFMT par matiere --}}
                <td class="col-efmt" style="padding:10px 12px;display:none;">
                    @if($notes_data)
                    <div style="display:flex;flex-direction:column;gap:5px;">
                        @foreach($notes_data as $mat)
                        @if(!in_array(trim($mat['matiere']), ['Soutenance', 'Stage en entreprise']))
                        <div style="display:flex;align-items:center;gap:5px;">
                            <span style="color:#374151;font-size:10px;min-width:160px;max-width:160px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;"
                                  title="{{ $mat['matiere'] }} (coeff {{ $mat['coeff'] }})">
                                {{ Str::limit($mat['matiere'], 22) }} (c{{ $mat['coeff'] }})
                            </span>
                            @if(isset($mat['efmt']) && $mat['efmt'] !== null)
                            <span style="padding:2px 8px;border-radius:4px;font-size:10px;font-weight:600;white-space:nowrap;
                                background:{{ $mat['efmt'] >= 10 ? '#f0fdf4' : '#fef2f2' }};
                                color:{{ $mat['efmt'] >= 10 ? '#16a34a' : '#dc2626' }};">
                                {{ $mat['efmt'] }}
                            </span>
                            @else
                            <span style="padding:2px 8px;border-radius:4px;font-size:10px;background:#f3f4f6;color:#9ca3af;">--</span>
                            @endif
                        </div>
                        @endif
                        @endforeach
                    </div>
                    @endif
                </td>

                {{-- EFMP par matiere --}}
                <td class="col-efmp" style="padding:10px 12px;display:none;">
                    @if($notes_data)
                    <div style="display:flex;flex-direction:column;gap:5px;">
                        @foreach($notes_data as $mat)
                        @if(!in_array(trim($mat['matiere']), ['Soutenance', 'Stage en entreprise']))
                        <div style="display:flex;align-items:center;gap:5px;">
                            <span style="color:#374151;font-size:10px;min-width:160px;max-width:160px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;"
                                  title="{{ $mat['matiere'] }} (coeff {{ $mat['coeff'] }})">
                                {{ Str::limit($mat['matiere'], 22) }} (c{{ $mat['coeff'] }})
                            </span>
                            @if(isset($mat['efmp']) && $mat['efmp'] !== null)
                            <span style="padding:2px 8px;border-radius:4px;font-size:10px;font-weight:600;white-space:nowrap;
                                background:{{ $mat['efmp'] >= 10 ? '#f0fdf4' : '#fef2f2' }};
                                color:{{ $mat['efmp'] >= 10 ? '#16a34a' : '#dc2626' }};">
                                {{ $mat['efmp'] }}
                            </span>
                            @else
                            <span style="padding:2px 8px;border-radius:4px;font-size:10px;background:#f3f4f6;color:#9ca3af;">--</span>
                            @endif
                        </div>
                        @endif
                        @endforeach
                    </div>
                    @endif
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

{{-- Tableau comparatif global des classes --}}
@if($grouped->count() > 1)
<div style="background:white;border-radius:12px;border:1px solid #e5e7eb;margin-bottom:24px;padding:20px;">
    <h3 style="font-size:14px;font-weight:600;margin-bottom:16px;">Comparaison des moyennes par classe</h3>
    <div style="display:grid;grid-template-columns:2fr 1fr;gap:24px;align-items:start;">
        <div><canvas id="chart_comparaison" height="100"></canvas></div>
        <div>
            <table style="width:100%;border-collapse:collapse;font-size:13px;">
                <thead>
                    <tr style="background:#f9fafb;">
                        <th style="padding:9px 12px;text-align:left;color:#555;font-weight:500;border-bottom:1px solid #e5e7eb;">Classe</th>
                        <th style="padding:9px 12px;text-align:center;color:#555;font-weight:500;border-bottom:1px solid #e5e7eb;">Stagiaires</th>
                        <th style="padding:9px 12px;text-align:center;color:#555;font-weight:500;border-bottom:1px solid #e5e7eb;">Moyenne</th>
                        <th style="padding:9px 12px;text-align:center;color:#555;font-weight:500;border-bottom:1px solid #e5e7eb;">Admis</th>
                        <th style="padding:9px 12px;text-align:center;color:#555;font-weight:500;border-bottom:1px solid #e5e7eb;">Statut</th>
                    </tr>
                </thead>
                <tbody>
                    @php $total_moy = 0; $nb_classes = 0; @endphp
                    @foreach($grouped as $cl => $sts)
                    @php
                        $moy_cl   = round($sts->avg('moyenne_generale'), 2);
                        $admis_cl = $sts->whereIn('statut', ['Bien', 'Admis'])->count();
                        $total_moy += $moy_cl;
                        $nb_classes++;
                    @endphp
                    <tr style="border-bottom:1px solid #f3f4f6;">
                        <td style="padding:9px 12px;font-weight:500;">{{ $cl }}</td>
                        <td style="padding:9px 12px;text-align:center;">{{ $sts->count() }}</td>
                        <td style="padding:9px 12px;text-align:center;font-weight:600;
                            color:{{ $moy_cl >= 12 ? '#16a34a' : ($moy_cl >= 10 ? '#2563eb' : ($moy_cl >= 8 ? '#d97706' : '#dc2626')) }}">
                            {{ $moy_cl }}/20
                        </td>
                        <td style="padding:9px 12px;text-align:center;">
                            {{ $admis_cl }}/{{ $sts->count() }}
                        </td>
                        <td style="padding:9px 12px;text-align:center;">
                            @if($moy_cl >= 12)
                                <span style="background:#f0fdf4;color:#16a34a;padding:3px 10px;border-radius:20px;font-size:11px;font-weight:500;">Bien</span>
                            @elseif($moy_cl >= 10)
                                <span style="background:#eff6ff;color:#2563eb;padding:3px 10px;border-radius:20px;font-size:11px;font-weight:500;">Admis</span>
                            @elseif($moy_cl >= 8)
                                <span style="background:#fffbeb;color:#d97706;padding:3px 10px;border-radius:20px;font-size:11px;font-weight:500;">Rattrapage</span>
                            @else
                                <span style="background:#fef2f2;color:#dc2626;padding:3px 10px;border-radius:20px;font-size:11px;font-weight:500;">Echec</span>
                            @endif
                        </td>
                    </tr>
                    @endforeach
                    @php $moy_globale = $nb_classes > 0 ? round($total_moy / $nb_classes, 2) : 0; @endphp
                    <tr style="background:#f9fafb;border-top:2px solid #e5e7eb;">
                        <td style="padding:9px 12px;font-weight:600;">Moyenne globale</td>
                        <td style="padding:9px 12px;text-align:center;font-weight:600;">{{ $moyennes->count() }}</td>
                        <td style="padding:9px 12px;text-align:center;font-weight:600;
                            color:{{ $moy_globale >= 12 ? '#16a34a' : ($moy_globale >= 10 ? '#2563eb' : ($moy_globale >= 8 ? '#d97706' : '#dc2626')) }}">
                            {{ $moy_globale }}/20
                        </td>
                        <td style="padding:9px 12px;text-align:center;font-weight:600;">
                            {{ $moyennes->whereIn('statut', ['Bien','Admis'])->count() }}/{{ $moyennes->count() }}
                        </td>
                        <td></td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</div>
@endif

@else
<div style="background:white;padding:40px;border-radius:12px;border:1px solid #e5e7eb;text-align:center;color:#888;font-size:14px;">
    Aucune donnee — importez un fichier Excel de notes ou utilisez le filtre.
</div>
@endif

@push('scripts')
@if($moyennes->count() > 0)
@php $grouped2 = $moyennes->groupBy('classe'); @endphp
@foreach($grouped2 as $classe => $stagiaires)
@php
    $noms    = $stagiaires->sortBy('rang')->pluck('nom')->toArray();
    $notes   = $stagiaires->sortBy('rang')->pluck('moyenne_generale')->toArray();
    $colors  = array_map(function($n) {
        if ($n >= 12) return 'rgba(22,163,74,0.75)';
        if ($n >= 10) return 'rgba(37,99,235,0.7)';
        if ($n >= 8)  return 'rgba(217,119,6,0.75)';
        return 'rgba(220,38,38,0.75)';
    }, $notes);
    $chartId = 'chart_' . preg_replace('/[^a-z0-9]/', '_', strtolower($classe));
@endphp
<script>
new Chart(document.getElementById('{!! $chartId !!}'), {
    type: 'bar',
    data: {
        labels: {!! json_encode($noms, JSON_UNESCAPED_UNICODE) !!},
        datasets: [{
            label: 'Moyenne',
            data: {!! json_encode($notes) !!},
            backgroundColor: {!! json_encode($colors) !!},
            borderRadius: 4
        }]
    },
    options: {
        responsive: true,
        plugins: { legend: { display: false } },
        scales: {
            y: { beginAtZero: true, max: 20, ticks: { callback: function(v) { return v + '/20'; } } },
            x: { ticks: { maxRotation: 45, font: { size: 11 } } }
        }
    }
});
</script>
@endforeach

{{-- Graphique comparaison classes --}}
@if($grouped2->count() > 1)
@php
    $classes_labels   = $grouped2->keys()->toArray();
    $classes_moyennes = $grouped2->map(fn($s) => round($s->avg('moyenne_generale'), 2))->values()->toArray();
    $classes_colors   = array_map(function($m) {
        if ($m >= 12) return 'rgba(22,163,74,0.75)';
        if ($m >= 10) return 'rgba(37,99,235,0.7)';
        if ($m >= 8)  return 'rgba(217,119,6,0.75)';
        return 'rgba(220,38,38,0.75)';
    }, $classes_moyennes);
@endphp
<script>
new Chart(document.getElementById('chart_comparaison'), {
    type: 'bar',
    data: {
        labels: {!! json_encode($classes_labels, JSON_UNESCAPED_UNICODE) !!},
        datasets: [{
            label: 'Moyenne generale',
            data: {!! json_encode($classes_moyennes) !!},
            backgroundColor: {!! json_encode($classes_colors) !!},
            borderRadius: 6
        }]
    },
    options: {
        responsive: true,
        plugins: {
            legend: { display: false },
            tooltip: { callbacks: { label: function(ctx) { return ctx.parsed.y + '/20'; } } }
        },
        scales: {
            y: {
                beginAtZero: true,
                max: 20,
                title: { display: true, text: 'Moyenne /20' },
                ticks: { callback: function(v) { return v + '/20'; } }
            },
            x: { title: { display: true, text: 'Classes' } }
        }
    }
});
</script>
@endif
@endif

<script>
function toggleColonne(col) {
    const chk = document.getElementById('chk_' + col);
    const els = document.querySelectorAll('.col-' + col);
    els.forEach(function(el) {
        el.style.display = chk.checked ? '' : 'none';
    });
}

document.addEventListener('DOMContentLoaded', function() {
    ['moyenne','soutenance','stage','statut','cc','efmt','efmp'].forEach(function(col) {
        const chk = document.getElementById('chk_' + col);
        if (chk) toggleColonne(col);
    });
});

function exporterAvecColonnes() {
    const colonnes = ['moyenne','soutenance','stage','statut','cc','efmt','efmp'];
    const selectionnees = colonnes.filter(function(c) {
        const chk = document.getElementById('chk_' + c);
        return chk && chk.checked;
    });
    const params = new URLSearchParams();
    @if($annee_filtre)
    params.set('annee_filtre', '{{ $annee_filtre }}');
    @endif
    selectionnees.forEach(function(c) { params.append('colonnes[]', c); });
    window.location.href = '/moyenne/export?' + params.toString();
}
</script>
@endpush

@endsection