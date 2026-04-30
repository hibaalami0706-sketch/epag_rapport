import sys
import io
sys.stdout = io.TextIOWrapper(sys.stdout.buffer, encoding='utf-8')
import json
import os

def read_horaire(filepath):
    try:
        import openpyxl
        wb = openpyxl.load_workbook(filepath)
        ws = wb.active

        rows = []
        first_row = True
        for row in ws.iter_rows(values_only=True):
            # Ignorer la premiere ligne (en-tete)
            if first_row:
                first_row = False
                continue

            if row[0] is None or row[1] is None:
                continue

            classe = str(row[0]).strip()
            try:
                volume = float(row[1])
            except:
                continue

            if not classe or classe == 'nan' or volume <= 0:
                continue

            rows.append({
                'classe':         classe,
                'annee_scolaire': '',
                'mois':           '',
                'volume_horaire': volume
            })

        print(json.dumps(rows, ensure_ascii=False))

    except Exception as e:
        sys.stderr.write(str(e) + '\n')
        print(json.dumps([]))

if __name__ == '__main__':
    read_horaire(sys.argv[1])