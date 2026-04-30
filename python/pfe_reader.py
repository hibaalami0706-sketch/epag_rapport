import sys
import json
import openpyxl

def lire_pfe(filepath):
    try:
        wb = openpyxl.load_workbook(filepath, data_only=True)
        classes = []

        sheets_ignorer = ['stages_2026', 'stages']

        for sheet_name in wb.sheetnames:
            if sheet_name.lower() in sheets_ignorer:
                continue

            ws = wb[sheet_name]

            # Type PFA ou PFE depuis ligne 1
            type_projet = 'PFA'
            for col in range(1, ws.max_column + 1):
                val = ws.cell(1, col).value
                if val and isinstance(val, str):
                    if 'PFE' in val.upper():
                        type_projet = 'PFE'
                    elif 'PFA' in val.upper():
                        type_projet = 'PFA'

            # Lire les headers ligne 3
            headers = {}
            for col in range(1, ws.max_column + 1):
                v = ws.cell(3, col).value
                if v:
                    headers[col] = str(v).strip()

            # Trouver colonnes cles
            col_nom = None
            col_sujet = None
            col_encadrant = None
            col_pct = None
            col_total = None  # colonne total etapes (ligne 2)
            col_debut_etapes = None

            for col, h in headers.items():
                hl = h.lower()
                if 'nom' in hl and 'pr' in hl:
                    col_nom = col
                elif h == '%' or h == 'pourcentage':
                    col_pct = col
                elif 'sujet' in hl:
                    col_sujet = col
                elif 'encadrant' in hl:
                    col_encadrant = col
                elif 'choix' in hl:
                    col_debut_etapes = col

            # Total etapes = valeur en ligne 2, colonne juste avant col_debut_etapes
            if col_debut_etapes:
                col_total = col_debut_etapes - 1
                total_etapes = ws.cell(2, col_total).value
                if not total_etapes:
                    total_etapes = ws.max_column - col_debut_etapes + 1
            else:
                total_etapes = 16

            try:
                total_etapes = int(float(total_etapes))
            except:
                total_etapes = 16

            # Nom de la classe
            nom_classe = sheet_name.upper()
            val_a4 = ws.cell(4, 1).value
            if val_a4 and isinstance(val_a4, str) and len(val_a4.strip()) > 0:
                nom_classe = val_a4.strip().upper()

            # Lire les etudiants
            etudiants = []
            for row in range(4, ws.max_row + 1):
                nom = ws.cell(row, col_nom).value if col_nom else None
                if not nom or not isinstance(nom, str) or len(nom.strip()) < 2:
                    continue

                sujet = ws.cell(row, col_sujet).value if col_sujet else None
                encadrant = ws.cell(row, col_encadrant).value if col_encadrant else None

                # Lire le pourcentage directement depuis la cellule
                pct_val = ws.cell(row, col_pct).value if col_pct else None
                if pct_val is not None:
                    try:
                        pct = round(float(pct_val) * 100, 1)
                        pct = min(pct, 100)
                    except:
                        pct = 0
                else:
                    pct = 0

                # Compter etapes depuis True/False
                etapes_faites = 0
                etapes_detail = []
                if col_debut_etapes:
                    for col in range(col_debut_etapes, ws.max_column + 1):
                        val = ws.cell(row, col).value
                        h = headers.get(col, f'Etape {col - col_debut_etapes + 1}')
                        fait = val is True or val == 1
                        if fait:
                            etapes_faites += 1
                        etapes_detail.append({
                            'etape': h,
                            'fait': fait
                        })

                # Si pct=0 mais etapes_faites > 0, recalculer
                if pct == 0 and etapes_faites > 0 and total_etapes > 0:
                    pct = round((etapes_faites / total_etapes) * 100, 1)

                etudiants.append({
                    'nom': nom.strip(),
                    'sujet': str(sujet).strip() if sujet else '',
                    'encadrant': str(encadrant).strip() if encadrant else '',
                    'etapes_faites': etapes_faites,
                    'total_etapes': total_etapes,
                    'avancement': pct,
                    'etapes': etapes_detail
                })

            if not etudiants:
                continue

            moy = round(sum(e['avancement'] for e in etudiants) / len(etudiants), 1)

            classes.append({
                'classe': nom_classe,
                'type': type_projet,
                'nb_etudiants': len(etudiants),
                'moyenne_avancement': moy,
                'etudiants': etudiants
            })

        classes.sort(key=lambda x: x['moyenne_avancement'], reverse=True)

        print(json.dumps({
            'succes': True,
            'classes': classes,
            'total_classes': len(classes),
            'total_etudiants': sum(c['nb_etudiants'] for c in classes)
        }, ensure_ascii=False))

    except Exception as e:
        print(json.dumps({'erreur': str(e)}))

if __name__ == '__main__':
    if len(sys.argv) < 2:
        print(json.dumps({'erreur': 'Fichier manquant'}))
    else:
        lire_pfe(sys.argv[1])