<?php

/*
 * Indonesian validation messages. Rules that are not listed here fall back to the framework's
 * English lines.
 */
return [
    'confirmed' => 'Konfirmasi :attribute tidak sama.',
    'current_password' => 'Kata sandi yang kamu masukkan salah.',
    'email' => ':Attribute harus berupa alamat email yang benar.',
    'max' => [
        'string' => ':Attribute maksimal :max karakter.',
    ],
    'min' => [
        'string' => ':Attribute minimal :min karakter.',
    ],
    'password' => [
        'letters' => ':Attribute harus mengandung huruf.',
        'mixed' => ':Attribute harus mengandung huruf besar dan huruf kecil.',
        'numbers' => ':Attribute harus mengandung angka.',
        'symbols' => ':Attribute harus mengandung simbol.',
        'uncompromised' => ':Attribute ini pernah muncul dalam kebocoran data. Pakai kata sandi lain.',
    ],
    'required' => ':Attribute wajib diisi.',
    'string' => ':Attribute harus berupa teks.',
    'unique' => ':Attribute sudah dipakai.',

    'attributes' => [
        'name' => 'nama',
        'email' => 'alamat email',
        'password' => 'kata sandi',
        'password_confirmation' => 'konfirmasi kata sandi',
        'current_password' => 'kata sandi saat ini',
        'code' => 'kode',
        'recovery_code' => 'kode pemulihan',
    ],
];
