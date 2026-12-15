<x-mail::message>
# Verifikasi email akun Anda

Konfirmasikan alamat email ini untuk mengaktifkan akses akun **{{ config('app.name') }}**.

<x-mail::button :url="$verificationUrl">
Verifikasi email
</x-mail::button>

Masuk menggunakan akun yang sesuai sebelum membuka tautan. Tautan ini berlaku selama {{ $expiresInMinutes }} menit. Jika sudah kedaluwarsa, kirim ulang dari halaman verifikasi.

Jika Anda tidak mengenali akun ini, abaikan pesan ini. Password tidak disertakan dalam email.

{{ config('app.name') }}
</x-mail::message>
