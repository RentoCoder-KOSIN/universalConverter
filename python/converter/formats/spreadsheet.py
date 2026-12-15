import csv
import json
import zipfile
from pathlib import Path


def csv_to_xlsx(input_path, output_path):
    from openpyxl import Workbook

    with open(input_path, encoding="utf-8-sig", newline="") as source:
        rows = list(csv.reader(source))
    workbook = Workbook()
    sheet = workbook.active
    for row in rows:
        _append_row(sheet, row)
    workbook.save(output_path)


def json_to_xlsx(input_path, output_path):
    from openpyxl import Workbook

    data = json.loads(Path(input_path).read_text(encoding="utf-8-sig"))
    if not isinstance(data, list) or not all(isinstance(row, dict) for row in data):
        raise ValueError("JSON の最上位はオブジェクトの配列である必要があります")
    headers = list(dict.fromkeys(key for row in data for key in row))
    workbook = Workbook()
    sheet = workbook.active
    if headers:
        _append_row(sheet, headers)
        for row in data:
            _append_row(sheet, [_cell(row.get(key)) for key in headers])
    workbook.save(output_path)


def xlsx_to_csv(input_path, output_path):
    from openpyxl import load_workbook

    _validate_xlsx(input_path)
    workbook = load_workbook(input_path, read_only=True, data_only=True)
    try:
        with open(output_path, "w", encoding="utf-8", newline="") as target:
            csv.writer(target).writerows(workbook.active.iter_rows(values_only=True))
    finally:
        workbook.close()


def xlsx_to_json(input_path, output_path):
    from openpyxl import load_workbook

    _validate_xlsx(input_path)
    workbook = load_workbook(input_path, read_only=True, data_only=True)
    try:
        rows = workbook.active.iter_rows(values_only=True)
        headers = next(rows, ())
        names = [str(value) if value is not None else "" for value in headers]
        result = [dict(zip(names, row)) for row in rows]
    finally:
        workbook.close()
    Path(output_path).write_text(json.dumps(result, ensure_ascii=False, indent=2, default=str) + "\n", encoding="utf-8")


def _cell(value):
    if isinstance(value, (dict, list)):
        return json.dumps(value, ensure_ascii=False)
    return value


def _append_row(sheet, values):
    sheet.append(values)
    for cell in sheet[sheet.max_row]:
        if isinstance(cell.value, str):
            cell.data_type = "s"


def _validate_xlsx(input_path):
    try:
        with zipfile.ZipFile(input_path) as archive:
            entries = archive.infolist()
            if len(entries) > 1000 or sum(entry.file_size for entry in entries) > 100 * 1024 * 1024:
                raise ValueError("Excel ファイルの展開後サイズが上限を超えています")
    except zipfile.BadZipFile:
        raise ValueError("Excel ファイルが壊れているか、対応形式ではありません") from None
