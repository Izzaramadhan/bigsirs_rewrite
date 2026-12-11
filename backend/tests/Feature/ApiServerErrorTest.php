<?php

use Illuminate\Support\Facades\Route;

it('menyembunyikan detail exception di respons API sekalipun debug aktif', function () {
    config()->set('app.debug', true);

    Route::get('/api/test-server-error', function (): never {
        throw new RuntimeException('Detail internal server untuk pengujian');
    });

    $this->getJson('/api/test-server-error')
        ->assertInternalServerError()
        ->assertExactJson(['message' => 'Terjadi kesalahan pada server. Silakan coba lagi.']);
});
