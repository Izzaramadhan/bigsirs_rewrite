<?php

use App\Support\Auth\PasswordVerifier;

it('mencocokkan hash md5 dan sha1 secara otomatis', function (string $algorithm) {
    $verifier = new PasswordVerifier('auto');

    expect($verifier->check('rahasia', hash($algorithm, 'rahasia')))->toBeTrue()
        ->and($verifier->check('salah', hash($algorithm, 'rahasia')))->toBeFalse();
})->with(['md5', 'sha1']);

it('tidak peka huruf besar dan spasi di hash', function () {
    $hash = '  '.strtoupper(hash('md5', 'rahasia')).' ';

    expect((new PasswordVerifier)->check('rahasia', $hash))->toBeTrue();
});

it('menolak hash kosong, bukan hex, atau panjang tak dikenal', function (?string $hash) {
    expect((new PasswordVerifier)->check('rahasia', $hash))->toBeFalse();
})->with([
    'null' => null,
    'kosong' => '',
    'bukan hex' => str_repeat('z', 32),
    'panjang lain' => str_repeat('a', 20),
    'teks biasa' => 'rahasia',
]);

it('hanya menerima algoritma yang dikunci', function () {
    $verifier = new PasswordVerifier('md5');

    expect($verifier->check('rahasia', hash('md5', 'rahasia')))->toBeTrue()
        ->and($verifier->check('rahasia', hash('sha1', 'rahasia')))->toBeFalse();
});

it('menolak algoritma yang tidak dikenal', function () {
    new PasswordVerifier('bcrypt');
})->throws(InvalidArgumentException::class);
