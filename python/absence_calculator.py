import sys
import io
sys.stdout = io.TextIOWrapper(sys.stdout.buffer, encoding='utf-8')
import json
import os
import pandas as pd

def calculate_absences(filepath, classe):
    ext = os.path.splitext(filepath)[1].lower()

    try:
        if ext == '.xls':
            try:
                df = pd.read_excel(filepath, engine='xlrd', header=None)
                is_html = False
            except Exception:
                tables = pd.read_html(filepath, header=None)
                df = tables[0]
                # Reset index et colonnes pour avoir des entiers
                df = df.reset_index(drop=True)
                df.columns = range(len(df.columns))
                is_html = True
        else:
            df = pd.read_excel(filepath, engine='openpyxl', header=None)
            is_html = False
    except Exception as e:
        print(json.dumps({'error': str(e)}))
        return

    stagiaires = []

    if is_html:
        for idx in range(0, len(df)):
            row = df.iloc[idx]
            nom = row.iloc[0]

            if pd.isna(nom) or str(nom).strip() in ['', 'nan']:
                continue

            # Total = derniere valeur numerique de la ligne
            total_seances = 0
            for col_idx in range(len(row) - 1, -1, -1):
                val = row.iloc[col_idx]
                if pd.notna(val) and str(val).strip() not in ['-', '', 'nan']:
                    try:
                        total_seances = int(float(val))
                        break
                    except:
                        continue

            heures      = round(total_seances * 1.5, 1)
            pourcentage = round((heures / 480) * 100, 2)

            stagiaires.append({
                'nom':         str(nom).strip(),
                'classe':      classe,
                'seances':     total_seances,
                'heures':      heures,
                'pourcentage': pourcentage
            })

    else:
        # Format xlsx
        col_total = None
        for i, val in enumerate(df.iloc[0]):
            if str(val).strip() == 'Total':
                col_total = i + 1
                break

        if col_total is None:
            print(json.dumps({'error': 'Colonne Total introuvable'}))
            return

        for idx in range(3, len(df)):
            row = df.iloc[idx]
            nom = row.iloc[0]

            if pd.isna(nom) or str(nom).strip() in ['', 'nan']:
                continue

            total_seances = 0
            if col_total < len(row):
                val = row.iloc[col_total]
                if pd.notna(val) and str(val).strip() not in ['-', '', 'nan']:
                    try:
                        total_seances = int(float(val))
                    except:
                        total_seances = 0

            heures      = round(total_seances * 1.5, 1)
            pourcentage = round((heures / 480) * 100, 2)

            stagiaires.append({
                'nom':         str(nom).strip(),
                'classe':      classe,
                'seances':     total_seances,
                'heures':      heures,
                'pourcentage': pourcentage
            })

    if stagiaires:
        moyenne_heures = round(sum(s['heures'] for s in stagiaires) / len(stagiaires), 1)
        moy_pct        = round((moyenne_heures / 480) * 100, 1)
    else:
        moyenne_heures = 0
        moy_pct        = 0

    result = {
        'stagiaires': stagiaires,
        'stats': {
            classe: {
                'moyenne_heures':    moyenne_heures,
                'pourcentage_moyen': moy_pct,
                'effectif':          len(stagiaires)
            }
        }
    }

    print(json.dumps(result, ensure_ascii=False))

if __name__ == '__main__':
    calculate_absences(sys.argv[1], sys.argv[2])