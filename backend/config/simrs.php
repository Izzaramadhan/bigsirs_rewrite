<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Algoritma Password tbl_user
    |--------------------------------------------------------------------------
    |
    | Kolom tbl_user.password bertipe varchar(50), jadi bukan bcrypt. Selama
    | algoritma aplikasi lama belum dipastikan, "auto" mencocokkan md5 (32
    | karakter hex) atau sha1 (40 karakter hex). Isi "md5" atau "sha1" untuk
    | mengunci ke satu algoritma.
    |
    */

    'password_algorithm' => env('SIMRS_PASSWORD_ALGORITHM', 'auto'),

];
