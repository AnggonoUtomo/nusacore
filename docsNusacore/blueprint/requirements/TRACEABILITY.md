# Matriks Keterlacakan Kebutuhan

Daftar atomik lengkap terdapat dalam `REQUIREMENT_REGISTER.md`. Rincian proses dan kesalahan terdapat dalam `../contracts/COMMAND_CONTRACTS.md`; urutan pekerjaan dalam `../vertical-slices/VS_CATALOG.md`.

| Kelompok kebutuhan | CT/kontrak utama | VS | Gerbang |
|---|---|---|---|
| BR-001–010 | CT-015/016 dan kontrak arsitektur | 001/015/016 | G01/G06/G08 |
| BR-011–020 | CT-001/002/003, API-AUTH-001 | 002/009/012 | G03/G04/G09 |
| BR-021–030 | CT-006/007/008/009 | 007/010 | G03/G04 |
| BR-031–040 | CT-003/004/005/019/020/022 | 006/009 | G02/G04/G05/G09 |
| BR-041–050 | CT-011/012 | 014 | G03/G07 |
| BR-051–060 | CT-010/018 | 006/011 | G04/G05/G09 |
| BR-061–075 | CT-001/013/014 | 012/013 | G07/G09 |
| BR-076–095 | NC-UI-001–015, CT-017–021 | 003–009 | G05/G06 |
| BR-096–105 | CT-015/016 | 015/016 | G01/G08/G09 |
| BR-106–110, NFR-021/022 | CT-023, ADR-024 | 001 | G01/G02/G04 |
| BR-111–115, NFR-023/024 | CT-024, ADR-025 | 015 | G03/G04 |
| BR-116–120, NFR-025 | CT-025, ADR-026 | 004/009 | G02/G03 |
| BR-121–125, NFR-026 | CT-026, ADR-027 | 011 | G03/G04/G05 |
| BR-126–130, NFR-027/028 | CT-027, ADR-028 | 001/016 | G01/G08 |
| NFR-001–020 | Kontrak lintas modul | VS terkait | G01–G09 |

Matriks ini membantu penelusuran kelompok, **bukan menggantikan pemetaan satu per satu dalam PLAN**. Setiap tugas wajib menunjuk ID kebutuhan atomik, pengujian nyata, dan bukti penerimaan. ID tidak boleh diubah tanpa amendemen yang disetujui.

## Bukti implementasi

Audit TASK-021 memetakan satu per satu 130 BR dan 28 NFR ke pemilik, kelas/artefak uji, laporan dan batas status pada [keterlacakan implementasi](../../implementation/IMPLEMENTATION_TRACEABILITY.md). Dokumen ini tetap indeks kebutuhan; API tertunda A07, temuan kesesuaian audit dan penerimaan produksi tidak disembunyikan oleh bukti fungsi Web.
