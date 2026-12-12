# Pemeriksaan browser token — 13 Desember 2026

Chrome DevTools pada http://nusacore.test/account/tokens, akun demo lokal yang sudah tersedia; kata sandi dibaca dari konfigurasi privat tanpa dicetak. Login menambah satu Log Masuk yang sah. Tidak membuat/mencabut token runtime.

Rujukan UI yang diwajibkan sudah dibuka dan menu akun diperiksa. Rujukan menyediakan profil, tanpa halaman token khusus. Formulir token yang sudah ada dipertahankan; perubahan hanya tujuh label kemampuan.

- PASS: 15 kotak pilihan berlabel bahasa Indonesia; bawaan hanya profile:read.
- PASS: tujuh kemampuan baru tidak dipilih otomatis.
- PASS: desktop 1364 piksel, tidak ada luapan horizontal; isi formulir dapat digulir.
- PASS: viewport nyata 320x800 melalui emulate; 15 label berada dalam lebar layar, pilihan health:read dapat difokuskan/dicentang lalu dikembalikan; pilihan terakhir terlihat.
- PASS: formulir ditutup tanpa perubahan tersisa; fokus kembali ke tombol Buat token, jumlah token tetap0.
- PASS: konsol tanpa galat/peringatan; halaman dikembalikan ke 1440x900, formulir tertutup.

Screenshot desktop diperiksa pada sesi. Permintaan screenshot kedua tidak selesai dan dihentikan; tidak dipakai sebagai bukti. resize_page tidak menurunkan viewport nyata, sehingga bukti320 memakai emulate dan pengukuran innerWidth=320. Tidak mengklaim screenshot ponsel tersimpan. Pengujian API terautentikasi dilakukan melalui kernel Laravel dan DB pengujian terisolasi, bukan token runtime.
