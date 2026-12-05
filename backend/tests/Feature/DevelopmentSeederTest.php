<?php

use App\Models\Access\GroupMenu;
use App\Models\MasterData\District;
use App\Models\MasterData\Polyclinic;
use App\Models\MasterData\Province;
use App\Models\MasterData\Regency;
use App\Models\User;
use Database\Seeders\DevelopmentSeeder;

it('membuat akun demo dengan izin master data dan aman dijalankan ulang', function () {
    app()->instance('env', 'local');

    $this->seed(DevelopmentSeeder::class);
    $this->seed(DevelopmentSeeder::class);

    expect(User::query()->count())->toBe(1)
        ->and(GroupMenu::query()->count())->toBe(3)
        ->and(Polyclinic::query()->count())->toBe(4)
        ->and(Province::query()->count())->toBe(1)
        ->and(Regency::query()->count())->toBe(2)
        ->and(District::query()->count())->toBe(2);

    Polyclinic::query()->where('kode', 'DEMO-UMUM')->firstOrFail()->delete();
    $this->seed(DevelopmentSeeder::class);
    expect(Polyclinic::query()->count())->toBe(3)
        ->and(Polyclinic::query()->withDeleted()->count())->toBe(4);

    $this->postJson(route('v1.auth.login'), ['username' => 'admin', 'password' => 'admin123'])
        ->assertOk()->assertJsonFragment(['link' => Polyclinic::MENU_LINK])
        ->assertJsonFragment(['link' => Regency::MENU_LINK])
        ->assertJsonFragment(['link' => District::MENU_LINK]);
});

it('melewati database yang berisi akun SIMRS dan tidak memiliki akun demo', function () {
    app()->instance('env', 'local');
    User::factory()->create();

    $this->seed(DevelopmentSeeder::class);

    expect(User::query()->count())->toBe(1)
        ->and(GroupMenu::query()->exists())->toBeFalse()
        ->and(Polyclinic::query()->exists())->toBeFalse();
});
