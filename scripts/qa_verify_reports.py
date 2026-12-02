"""Compare generated/downloaded synthetic reports against the isolated QA database."""
import json
import re
import sqlite3
import sys
from pathlib import Path
from zipfile import ZipFile
from xml.etree import ElementTree as ET

from openpyxl import load_workbook
from pypdf import PdfReader

root = Path(__file__).resolve().parents[1]
qa = root / 'storage/framework/testing/pressure'
prefix = sys.argv[1] if len(sys.argv) > 1 else 'monthly'
db = sqlite3.connect(qa / 'database.sqlite')
expected = db.execute("""SELECT substr(d.date,1,10), d.sender, d.plate_number, d.request_type,
u.name, d.status, d.category, d.notes, d.reference_number FROM details d
LEFT JOIN users u ON u.id=d.user_id WHERE d.deleted_at IS NULL
AND d.date >= '2026-12-01' AND d.date <= '2026-12-31' ORDER BY d.date,d.id""").fetchall()
sheet = load_workbook(qa / f'{prefix}.xlsx').active
actual = list(sheet.iter_rows(min_row=2, max_row=1001, values_only=True))
assert actual == expected, 'Excel rows differ from the database'
assert sheet['B1003'].value == 1000
assert sheet.sheet_view.rightToLeft and sheet.freeze_panes == 'A2'
formula_cell = next(c for row in sheet for c in row if c.value == '=1+1')
assert formula_cell.data_type == 's'
assert any(r[7].endswith('END-NOTE-9900') for r in actual)

ns = {'w': 'http://schemas.openxmlformats.org/wordprocessingml/2006/main'}
w = '{' + ns['w'] + '}'
with ZipFile(qa / f'{prefix}.docx') as z:
    assert z.testzip() is None
    doc = ET.fromstring(z.read('word/document.xml'))
    texts = [t.text or '' for t in doc.findall('.//w:t', ns)]
    for row in expected:
        for value in row:
            assert value in texts, f'Word missing value: {value[:60]}'
    table_rows = doc.findall('.//w:tbl/w:tr', ns)
    assert len(table_rows) == 1001
    assert table_rows[0].find('w:trPr/w:tblHeader', ns) is not None
    widths = [int(c.get(w+'w')) for c in doc.findall('.//w:tblGrid/w:gridCol', ns)]
    section = doc.find('.//w:sectPr', ns)
    page_width = int(section.find('w:pgSz', ns).get(w+'w'))
    margin = section.find('w:pgMar', ns)
    available = page_width - int(margin.get(w+'left')) - int(margin.get(w+'right'))
    assert sum(widths) <= available, (sum(widths), available)

pdf = PdfReader(qa / f'{prefix}.pdf')
text = '\n'.join(page.extract_text() or '' for page in pdf.pages).replace('\u200b', '')
references = set(re.findall(r'QA-REF-\d+', text))
missing = {r[8] for r in expected} - references
assert not missing, f'PDF missing references: {sorted(missing)[:10]}'
assert 'END-NOTE-9900' in text, 'PDF lost the end of the longest note'
assert not any(int(ref.removeprefix('QA-REF-')) > 10000 for ref in references)
print(json.dumps({'excel_rows_exact': len(actual), 'word_rows': len(table_rows)-1,
                  'word_table_twips': sum(widths), 'word_available_twips': available,
                  'pdf_pages': len(pdf.pages), 'pdf_unique_references': len(references),
                  'longest_note_preserved': True, 'formula_cell_is_text': True}, indent=2))
