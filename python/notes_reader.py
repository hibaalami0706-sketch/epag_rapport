import sys
import io
sys.stdout = io.TextIOWrapper(sys.stdout.buffer, encoding='utf-8')
import json
import os
import openpyxl

def is_valid_note(val):
    """Vérifie si une valeur est une note valide (pas vide, pas --, pas None)"""
    if val is None:
        return False
    if isinstance(val, str):
        v = val.strip()
        if v in ['', '--', '-', 'ABS', 'abs', 'N/A', 'n/a', 'na', 'NA']:
            return False
        try:
            float(v)
            return True
        except:
            return False
    if isinstance(val, (int, float)):
        return True
    return False

def to_float(val):
    try:
        return float(val)
    except:
        return None

def read_notes(filepath):
    try:
        wb = openpyxl.load_workbook(filepath, data_only=True)
        ws = wb.active

        # Lire les lignes importantes
        row8  = list(ws.iter_rows(min_row=8,  max_row=8,  values_only=True))[0]
        row10 = list(ws.iter_rows(min_row=10, max_row=10, values_only=True))[0]
        row12 = list(ws.iter_rows(min_row=12, max_row=12, values_only=True))[0]
        row13 = list(ws.iter_rows(min_row=13, max_row=13, values_only=True))[0]

        # Classe (ligne 8, colonne 1)
        classe = str(row8[1]).strip() if row8[1] else 'INCONNUE'

        # Annee scolaire (ligne 6, colonne 2)
        row6 = list(ws.iter_rows(min_row=6, max_row=6, values_only=True))[0]
        annee_scolaire = '2024-2025'
        if row6[2] and 'Année' in str(row6[2]):
            import re
            m = re.search(r'(\d{4}/\d{4})', str(row6[2]))
            if m:
                annee_scolaire = m.group(1).replace('/', '-')

        # Détecter les matières (ligne 10 - non None sauf entetes)
        matieres = []
        skip_vals = {'Unités de Formation', 'Coefficient', 'Nom & Prénom', None}
        for i, v in enumerate(row10):
            if v and v not in skip_vals:
                coeff = to_float(row12[i]) if i < len(row12) else 1
                matieres.append({
                    'col':   i,
                    'nom':   str(v).strip(),
                    'coeff': coeff if coeff else 1,
                })

        # Pour chaque matière, trouver les sous-colonnes
        for mat in matieres:
            col = mat['col']
            # CG est à col + 7
            mat['col_cg'] = col + 7
            # CC columns
            cc_cols = []
            for offset in range(8):
                if (col + offset) < len(row13):
                    sub_header = row13[col + offset]
                    if sub_header and str(sub_header).strip().startswith('CC'):
                        cc_cols.append(col + offset)
            mat['cc_cols'] = cc_cols
            # EFMT, EFMP
            mat['col_efmt'] = (col + 3) if (col + 3) < len(row13) and row13[col+3] and 'EFMT' in str(row13[col+3]) else None
            mat['col_efmp'] = (col + 4) if (col + 4) < len(row13) and row13[col+4] and 'EFMP' in str(row13[col+4]) else None

        # Soutenance et Stage
        col_soutenance_cg = None
        col_stage_cg      = None
        for mat in matieres:
            if 'Soutenance' in mat['nom']:
                col_soutenance_cg = mat['col_cg']
            if 'Stage' in mat['nom']:
                col_stage_cg = mat['col_cg']

        # Lire les stagiaires (ligne 14 à fin)
        stagiaires = []
        for row in ws.iter_rows(min_row=14, max_row=ws.max_row, values_only=True):
            # Ignorer les lignes vides
            if not row[1] or str(row[1]).strip() == '':
                continue

            matricule = str(row[0]).strip() if row[0] else ''
            nom       = str(row[1]).strip()

            # Notes par matière
            notes_matieres = []
            total_points   = 0.0
            total_coeffs   = 0.0

            for mat in matieres:
                # Lire la note CG de cette matière
                cg_val = row[mat['col_cg']] if mat['col_cg'] < len(row) else None
                note   = to_float(cg_val) if is_valid_note(cg_val) else None

                # CC notes — ignorer les cases vides
                cc_notes = []
                for cc_col in mat['cc_cols']:
                    if cc_col < len(row):
                        val = row[cc_col]
                        if is_valid_note(val):
                            cc_notes.append(to_float(val))
                        # Si vide/-- on ne l'ajoute pas

                # EFMT — ignorer si vide
                efmt = None
                if mat['col_efmt'] and mat['col_efmt'] < len(row):
                    val = row[mat['col_efmt']]
                    efmt = to_float(val) if is_valid_note(val) else None

                # EFMP — ignorer si vide
                efmp = None
                if mat['col_efmp'] and mat['col_efmp'] < len(row):
                    val = row[mat['col_efmp']]
                    efmp = to_float(val) if is_valid_note(val) else None

                notes_matieres.append({
                    'matiere': mat['nom'],
                    'coeff':   mat['coeff'],
                    'note_cg': round(note, 2) if note is not None else None,
                    'cc':      cc_notes,
                    'efmt':    efmt,
                    'efmp':    efmp,
                })

                # Ajouter au calcul de la moyenne seulement si note valide
                # Les cases vides sont completement ignorees
                if note is not None:
                    total_points += note * mat['coeff']
                    total_coeffs += mat['coeff']
                # Si note est None (vide, --, ABS...) -> matiere ignoree du calcul

            # Moyenne générale pondérée — seulement sur les matieres non vides
            moyenne_generale = round(total_points / total_coeffs, 2) if total_coeffs > 0 else None

            # Soutenance et stage séparément
            soutenance = None
            stage      = None
            if col_soutenance_cg and col_soutenance_cg < len(row):
                val = row[col_soutenance_cg]
                soutenance = to_float(val) if is_valid_note(val) else None
            if col_stage_cg and col_stage_cg < len(row):
                val = row[col_stage_cg]
                stage = to_float(val) if is_valid_note(val) else None

            # Statut
            if moyenne_generale is None:
                statut = 'Non evalue'
            elif moyenne_generale >= 12:
                statut = 'Bien'
            elif moyenne_generale >= 10:
                statut = 'Admis'
            elif moyenne_generale >= 8:
                statut = 'Rattrapage'
            else:
                statut = 'Echec'

            stagiaires.append({
                'matricule':        matricule,
                'nom':              nom,
                'classe':           classe,
                'annee_scolaire':   annee_scolaire,
                'moyenne_generale': moyenne_generale,
                'soutenance':       soutenance,
                'stage':            stage,
                'statut':           statut,
                'notes':            notes_matieres,
            })

        # Trier par moyenne décroissante et ajouter le rang
        stagiaires.sort(key=lambda x: x['moyenne_generale'] or 0, reverse=True)
        for i, s in enumerate(stagiaires):
            s['rang'] = i + 1

        result = {
            'classe':         classe,
            'annee_scolaire': annee_scolaire,
            'stagiaires':     stagiaires,
            'matieres':       [m['nom'] for m in matieres],
        }

        print(json.dumps(result, ensure_ascii=False))

    except Exception as e:
        sys.stderr.write(str(e) + '\n')
        print(json.dumps({'erreur': str(e)}))

if __name__ == '__main__':
    read_notes(sys.argv[1])