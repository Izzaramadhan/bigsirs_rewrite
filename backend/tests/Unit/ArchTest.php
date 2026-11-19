<?php

arch('kode aplikasi bebas fungsi debug dan fungsi berbahaya')
    ->preset()->php();

arch('kode aplikasi bebas fungsi yang tidak aman')
    ->preset()->security();

arch('env() hanya boleh dipanggil di folder config')
    ->expect('env')
    ->not->toBeUsed();

arch('controller tidak menjalankan query mentah')
    ->expect('App\Http\Controllers')
    ->not->toUse('Illuminate\Support\Facades\DB');

arch('controller dan action bersifat final')
    ->expect(['App\Http\Controllers\Api', 'App\Actions'])
    ->classes()
    ->toBeFinal();

arch('model tidak boleh membuka semua kolom untuk mass assignment')
    ->expect('App\Models')
    ->not->toUse('Illuminate\Database\Eloquent\Attributes\Unguarded');
