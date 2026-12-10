"""Rotasi yang disetujui dan uji HTTP lokal tanpa mencetak kredensial/kuki."""
from pathlib import Path
import http.cookiejar
import json
import re
import subprocess
import urllib.error
import urllib.parse
import urllib.request

ROOT = Path(__file__).resolve().parents[4]
HERE = Path(__file__).resolve().parent
BASE = 'http://nusacore.test'

def password():
    match = re.search(r'^NUSACORE_DEMO_PASSWORD=(.*)$', (ROOT / '.env').read_text(encoding='utf-8'), re.M)
    return match.group(1).strip().strip('"\'')

def client():
    jar = http.cookiejar.CookieJar()
    return urllib.request.build_opener(urllib.request.HTTPCookieProcessor(jar)), jar

def login(opener, jar, value):
    with opener.open(BASE + '/login', timeout=30) as response:
        response.read()
    token = next(urllib.parse.unquote(c.value) for c in jar if c.name == 'XSRF-TOKEN')
    data = urllib.parse.urlencode({'email': 'demo@nusacore.test', 'password': value, 'remember': '1'}).encode()
    request = urllib.request.Request(BASE + '/login', data=data, headers={'Accept': 'application/json', 'X-XSRF-TOKEN': token})
    try:
        with opener.open(request, timeout=30) as response:
            response.read()
            return response.status, urllib.parse.urlparse(response.url).path
    except urllib.error.HTTPError as error:
        error.read()
        return error.code, urllib.parse.urlparse(error.url).path

def main():
    old = password()
    original, jar = client()
    assert login(original, jar, old) == (200, '/dashboard'), 'Prasyarat masuk gagal'
    # Kuki lama ditahan hanya dalam memori agar pemutusan sesi/remember benar-benar diuji.
    operation = subprocess.run(['php', str(HERE / 'rotate_local_demo.php'), '--execute-approved-local-rotation'], cwd=ROOT, capture_output=True)
    assert operation.returncode == 0, 'Operasi lokal tidak berhasil; nilai keluaran privat tidak dicetak'
    new = password()
    assert old != new, 'Kata sandi belum berubah'
    with original.open(BASE + '/dashboard', timeout=30) as response:
        response.read()
        old_session_denied = urllib.parse.urlparse(response.url).path == '/login'
    rejected, rejected_jar = client()
    old_status, _ = login(rejected, rejected_jar, old)
    accepted, accepted_jar = client()
    new_result = login(accepted, accepted_jar, new)
    assert old_session_denied and old_status == 422 and new_result == (200, '/dashboard'), 'Pemeriksaan akses setelah rotasi gagal'
    token = next(urllib.parse.unquote(c.value) for c in accepted_jar if c.name == 'XSRF-TOKEN')
    with accepted.open(urllib.request.Request(BASE + '/logout', data=b'', headers={'X-XSRF-TOKEN': token}), timeout=30) as response:
        response.read()
        assert urllib.parse.urlparse(response.url).path == '/login'
    result = {'hasil': 'LULUS', 'sesi_dan_remember_lama_ditolak_http': old_session_denied,
              'kata_sandi_lama_ditolak_http': old_status == 422, 'kata_sandi_baru_masuk_http': new_result == (200, '/dashboard'),
              'logout_penutup': True, 'rahasia_atau_kuki_dicatat': False}
    (HERE / 'ROTATION_VERIFICATION.json').write_text(json.dumps(result, indent=2, ensure_ascii=False) + '\n', encoding='utf-8')
    print(json.dumps(result, ensure_ascii=False))

if __name__ == '__main__':
    try:
        main()
    except Exception:
        raise SystemExit('Pemeriksaan lokal dihentikan; rincian kredensial/kuki tidak dicetak. Tinjau artefak operasi sebelum mencoba ulang.')
