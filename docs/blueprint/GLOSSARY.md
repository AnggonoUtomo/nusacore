# Daftar Istilah dan Pengenal Teknis

Dokumen ini menjelaskan istilah pada penyebutan awal paket. Narasi memakai padanan Indonesia; nama pustaka, kelas, atribut, perintah, nilai mesin, dan jalur tetap mengikuti kontraknya.

| Istilah/pengenal | Makna dalam dokumentasi |
|---|---|
| Master Blueprint | Nama dokumen induk cetak biru NusaCore |
| BR / NFR | Kebutuhan bisnis / kebutuhan nonfungsional |
| CT / ADR / VS | Kontrak perintah / catatan keputusan arsitektur / tahapan implementasi yang menghasilkan kemampuan lengkap |
| UI/UX | Antarmuka dan pengalaman pengguna |
| SSR / hidrasi | Perenderan awal di server / pengaktifan interaksi React pada HTML tersebut tanpa ketidaksesuaian |
| API / REST / JSON | Antarmuka pemrograman / gaya antarmuka sumber daya berbasis HTTP / format pertukaran data terstruktur |
| ULID / UUID | Format pengenal unik; ULID digunakan pada entitas milik NusaCore sesuai kontrak |
| UTC / ISO 8601 | Acuan waktu universal / format tanggal dan waktu standar |
| RBAC / DDD-lite | Pengendalian akses berbasis peran / pemodelan domain secukupnya dengan batas modul yang tegas |
| Monolit modular | Satu aplikasi/penerapan dengan bagian internal yang dibatasi per modul |
| Policy/Gate | Mekanisme otorisasi Laravel pada server; tidak digantikan pengendali tampilan |
| Sanctum Bearer / ability | Token Sanctum pada permintaan HTTP / kemampuan yang membatasi penggunaan token |
| Hash | Hasil fungsi satu arah untuk penyimpanan kata sandi/token; bukan teks rahasia asli |
| Guard / pivot / morph | Penjaga autentikasi / tabel penghubung / relasi polimorfis menurut istilah Laravel/Spatie |
| JSONB / MIME | Penyimpanan JSON PostgreSQL / jenis isi berkas yang harus diverifikasi |
| CSRF / OTP / HTTP(S) | Perlindungan pemalsuan permintaan / kode sekali pakai / protokol Web dengan enkripsi pada HTTPS |
| CLI / Bash / Artisan | Antarmuka baris perintah / penerjemah perintah / fasilitas perintah Laravel |
| SaaS / VPS / S3 / MinIO | Layanan perangkat lunak / server privat virtual / layanan penyimpanan objek / perangkat lunak penyimpanan objek |
| Application Shell | Pengenal kerangka antarmuka bersama; pengenal modul lain dijelaskan di DOMAIN_BOUNDARIES.md |
| Action / Query / DTO | Aksi yang mengubah keadaan / kueri pembacaan / objek pemindah data pada lapisan aplikasi |
| Debounce / allowlist / override | Jeda pencarian / daftar izin / nilai pengganti atas nilai bawaan |
| Idempoten | Pengulangan operasi tidak menghasilkan duplikasi atau perubahan tambahan yang tidak dikehendaki |
| Commit / push / origin / main | Pencatatan perubahan Git / pengiriman commit / nama repositori jarak jauh / nama cabang utama |
| PLAN / APPROVAL / REPORT | Rencana / catatan persetujuan / laporan hasil; nama berkas tetap |
| `Task ID`, `Vertical Slice`, `Decision`, `Status` | Nama kolom mesin pada templat dan validator; dipertahankan agar skrip tetap kompatibel |
| `PENDING`, `APPROVED`, `DRAFT`, `COMPLETE` | Nilai mesin: menunggu persetujuan, disetujui, draf, selesai; bukan klaim persetujuan/hasil dengan sendirinya |
| `healthy`, `warning`, `critical` | Nilai status diagnostik mesin dengan label sehat, peringatan, kritis |
| `permission`, `anyOf`, `allOf`, `tableId` | Pengenal kontrak komponen: izin, salah satu izin, seluruh izin, dan identitas tabel |

Nama resmi seperti Laravel, Inertia, React, TypeScript, Ziggy, Sanctum, Spatie Permission, Spatie Activitylog, Spatie Media Library, Tailwind, shadcn/ui, dan Sonner tetap dipakai. Kunci aksen dan versi API/fondasi tidak diterjemahkan atau diubah oleh penyuntingan bahasa.
