<?php

namespace App\Core\Tables;

class TableValidation
{
    public const MESSAGES = [
        'required' => 'Isian :attribute wajib diisi.', 'string' => 'Isian :attribute harus berupa teks.',
        'array' => 'Pilihan :attribute tidak sah.', 'integer' => 'Nilai :attribute harus berupa bilangan bulat.',
        'boolean' => 'Pilihan :attribute harus ya atau tidak.', 'in' => 'Pilihan :attribute tidak tersedia.',
        'ulid' => 'Pengenal :attribute tidak sah.', 'distinct' => 'Pilihan :attribute tidak boleh berulang.',
        'max' => 'Isian :attribute melebihi batas :max.', 'min' => 'Isian :attribute belum memenuhi batas :min.',
        'unique' => 'Nama :attribute sudah digunakan.',
    ];

    public const ATTRIBUTES = [
        'search' => 'pencarian', 'sort' => 'pengurutan', 'direction' => 'arah pengurutan', 'per_page' => 'ukuran halaman',
        'page' => 'halaman', 'columns' => 'kolom', 'columns.*' => 'kolom', 'filters' => 'penyaring',
        'ids' => 'baris', 'ids.*' => 'notifikasi', 'view' => 'tampilan', 'reset' => 'pengaturan ulang',
        'definition' => 'definisi tampilan', 'is_default' => 'tampilan bawaan', 'format' => 'format ekspor', 'name' => 'tampilan',
    ];
}
