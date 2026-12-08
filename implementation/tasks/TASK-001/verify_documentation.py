"""Pemeriksaan hanya-baca atas pelestarian kontrak dokumentasi TASK-001."""

import argparse
import json
import re
import sys
import xml.etree.ElementTree as ET
from pathlib import Path
from zipfile import ZipFile


def main():
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument('--baseline', type=Path, help='Salinan ZIP sebelum revisi')
    parser.add_argument('--expect-clean', action='store_true', help='Wajib tanpa folder versi lama')
    args = parser.parse_args()
    root = Path(__file__).resolve().parents[3]
    results = []

    def check(name, condition):
        results.append({'pemeriksaan': name, 'hasil': 'LULUS' if condition else 'GAGAL'})

    def read(name):
        return (root / name).read_text(encoding='utf-8')

    def ids(text, prefix, headings=False):
        pattern = (r'^#{2,3} (' if headings else r'^\| (') + re.escape(prefix) + r'-\d{3})\b'
        return re.findall(pattern, text, re.M)

    definitions = [
        ('docs/blueprint/requirements/REQUIREMENT_REGISTER.md', 'BR', 130, False),
        ('docs/blueprint/requirements/REQUIREMENT_REGISTER.md', 'NFR', 28, False),
        ('docs/blueprint/contracts/COMMAND_CONTRACTS.md', 'CT', 27, True),
        ('docs/blueprint/adr/ADR_REGISTER.md', 'ADR', 28, False),
        ('docs/blueprint/vertical-slices/VS_CATALOG.md', 'VS', 16, False),
        ('docs/blueprint/ui-ux/COMPONENT_CONTRACT.md', 'NC-UI', 15, False),
    ]
    for name, prefix, count, headings in definitions:
        found = ids(read(name), prefix, headings)
        expected = {f'{prefix}-{i:03}' for i in range(1, count + 1)}
        check(f'{prefix}: {count} ID utuh, unik dan berurutan', len(found) == count and set(found) == expected)

    def operations(text):
        output = []
        path = None
        for line in text.splitlines():
            if re.match(r'^  /[^ ]+:$', line):
                path = line.strip()[:-1]
            elif path and re.match(r'^    (get|post|patch|put|delete):$', line):
                output.append((path, line.strip()[:-1]))
        return output

    def machine_yaml(text):
        # Kerangka ini memakai nilai judul/deskripsi/ringkasan sebaris.
        # Semua bagian lain, termasuk skema dan operationId, harus tetap sama.
        text = re.sub(r'^(\s*(?:title|description|summary):).*$', r'\1 <narasi>', text, flags=re.M)
        return re.sub(r'\b(title|description|summary):[^\n},]*', r'\1: <narasi>', text)

    api = read('docs/blueprint/api/openapi.yaml')
    check('20 operasi API tanpa duplikasi', len(operations(api)) == len(set(operations(api))) == 20)
    schema = read('docs/blueprint/database/DATABASE_CONTRACT.md')
    settings = re.findall(r'^\| `(ui\.[^`]+|security\.[^`]+|logs\.[^`]+)` \| `([^`]+)`', schema, re.M)
    check('Delapan kunci dan nilai awal pengaturan', dict(settings) == {
        'ui.table.search_min_chars': '3', 'ui.table.search_debounce_ms': '350',
        'ui.table.page_size_default': '10', 'ui.table.page_size_options': '[10,25,50,100]',
        'ui.table.show_total_records': 'true', 'security.impersonation.max_minutes': '15',
        'logs.audit.retention_days': '365', 'logs.login.retention_days': '180',
    })

    documents = [p for p in root.rglob('*') if p.is_file()
                 and '.git' not in p.parts
                 and (p.suffix in {'.md', '.json', '.yaml', '.svg', '.py'} or p.name in {'.gitignore', '.gitattributes', 'check-plan', 'check-report'})
                 and not any(part.startswith('NusaCore_Blueprint_v') for part in p.parts)]
    check('UTF-8 tanpa karakter pengganti', all('\ufffd' not in p.read_text(encoding='utf-8') for p in documents))
    links = []
    missing = []
    for p in documents:
        if p.suffix != '.md':
            continue
        for link in re.findall(r'!?\[[^\]]*\]\(([^)]+)\)', p.read_text(encoding='utf-8')):
            if '://' in link or link.startswith('#'):
                continue
            links.append(link)
            if not (p.parent / link.split('#')[0]).exists():
                missing.append(str(p.relative_to(root)) + ': ' + link)
    check(f'{len(links)} tautan Markdown lokal tersedia', not missing)
    if missing:
        results.append({'tautan_hilang': missing})

    svg = ET.fromstring(read('agent/workflow/nusacore-workflow-16x9.svg'))
    labels = ' '.join(node.text or '' for node in svg.iter() if node.tag.endswith(('text', 'title', 'desc')))
    check('SVG valid, 16:9 dan berlabel Indonesia', svg.attrib['viewBox'] == '0 0 1600 900'
          and all(word not in labels for word in ['Workflow', 'Testing', 'Handoff', 'Approval', 'Seeder']))
    check('Diagram: persetujuan sebelum check-plan', 'Persetujuan → check-plan' in labels
          and 'Rencana + check-plan' not in labels)

    if args.baseline:
        with ZipFile(args.baseline) as old:
            check('Salinan pemulihan ZIP dapat dibaca', old.testzip() is None)
            previous_api = old.read('NusaCore_Blueprint_v1.0.1/docs/blueprint/api/openapi.yaml').decode('utf-8')
            check('Metode/jalur dan bagian mesin OpenAPI tetap', operations(previous_api) == operations(api)
                  and machine_yaml(previous_api) == machine_yaml(api))
            check('Manifest versi tetap', json.loads(old.read('nusacore.json')) == json.loads(read('nusacore.json')))
            prior_master = old.read('NusaCore_Blueprint_v1.0.1/docs/blueprint/MASTER_BLUEPRINT.md').decode('utf-8')
            table = prior_master.split('| Tabel | Kolom inti / aturan |')[1].split('\n\n')[0]
            old_fields = {token for item in re.findall(r'`([^`]+)`', table)
                          for token in re.findall(r'\b[a-z][a-z0-9_]*\b', item)
                          if token not in {'ulid', 'nullable', 'unique', 'jsonb'} }
            missing_fields = sorted(token for token in old_fields if not re.search(r'\b' + re.escape(token) + r'\b', schema))
            check('Nama tabel/kolom lama dipertahankan', not missing_fields)
            if missing_fields:
                results.append({'kolom_hilang': missing_fields})
            old_auth = old.read('NusaCore_Blueprint_v1.0.1/docs/blueprint/security/AUTHORIZATION_MATRIX.md').decode('utf-8')
            permission_keys = re.findall(r'`(system\.[^`]+)`', old_auth)
            auth = read('docs/blueprint/security/AUTHORIZATION_MATRIX.md')
            check('Seluruh kunci izin matriks lama dipertahankan', all(f'`{key}`' in auth for key in permission_keys))
            old_ui = re.findall(r'\| NC-UI-\d+ \| `([^`]+)`', prior_master)
            current_ui = re.findall(r'\| NC-UI-\d+ \| `([^`]+)`', read('docs/blueprint/ui-ux/COMPONENT_CONTRACT.md'))
            check('Pengenal dan urutan 15 komponen tetap', old_ui == current_ui)
            old_req = old.read('NusaCore_Blueprint_v1.0.1/docs/blueprint/requirements/REQUIREMENT_REGISTER.md').decode('utf-8')
            for prefix, count in [('BR', 130), ('NFR', 28)]:
                check(f'{prefix} sesuai versi sebelumnya', ids(old_req, prefix) == ids(read('docs/blueprint/requirements/REQUIREMENT_REGISTER.md'), prefix))

    if args.expect_clean:
        check('Dua folder versi lama telah dihapus', not (root / 'NusaCore_Blueprint_v1.0').exists()
              and not (root / 'NusaCore_Blueprint_v1.0.1').exists())
    failed = [item for item in results if item.get('hasil') == 'GAGAL']
    print(json.dumps({'hasil': 'GAGAL' if failed else 'LULUS', 'pemeriksaan': results}, ensure_ascii=False, indent=2))
    return 1 if failed else 0


if __name__ == '__main__':
    sys.exit(main())
