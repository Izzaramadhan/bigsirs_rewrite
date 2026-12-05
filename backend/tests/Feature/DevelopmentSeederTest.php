<?php

use App\Models\Access\GroupMenu;
use App\Models\MasterData\ActivityType;
use App\Models\MasterData\DietType;
use App\Models\MasterData\District;
use App\Models\MasterData\Doctor;
use App\Models\MasterData\DoctorSchedule;
use App\Models\MasterData\Education;
use App\Models\MasterData\Employee;
use App\Models\MasterData\Guarantor;
use App\Models\MasterData\LetterType;
use App\Models\MasterData\Occupation;
use App\Models\MasterData\Polyclinic;
use App\Models\MasterData\Position;
use App\Models\MasterData\Province;
use App\Models\MasterData\Regency;
use App\Models\MasterData\ServiceType;
use App\Models\MasterData\Specialization;
use App\Models\MasterData\Village;
use App\Models\User;
use Database\Seeders\DevelopmentSeeder;

it('membuat akun demo dengan izin master data dan aman dijalankan ulang', function () {
    app()->instance('env', 'local');

    $this->seed(DevelopmentSeeder::class);
    $this->seed(DevelopmentSeeder::class);

    expect(User::query()->count())->toBe(1)
        ->and(GroupMenu::query()->count())->toBe(15)
        ->and(Polyclinic::query()->count())->toBe(4)
        ->and(Province::query()->count())->toBe(1)
        ->and(Regency::query()->count())->toBe(2)
        ->and(District::query()->count())->toBe(2)
        ->and(Village::query()->count())->toBe(2)
        ->and(Education::query()->count())->toBe(6)
        ->and(Occupation::query()->count())->toBe(6)
        ->and(Guarantor::query()->count())->toBe(4)
        ->and(ServiceType::query()->count())->toBe(6)
        ->and(DietType::query()->count())->toBe(5)
        ->and(ActivityType::query()->count())->toBe(6)
        ->and(LetterType::query()->count())->toBe(5)
        ->and(Specialization::query()->count())->toBe(5)
        ->and(Doctor::query()->count())->toBe(2)
        ->and(DoctorSchedule::query()->count())->toBe(3)
        ->and(Position::query()->count())->toBe(4)
        ->and(Employee::query()->count())->toBe(2);

    Polyclinic::query()->where('kode', 'DEMO-UMUM')->firstOrFail()->delete();
    $this->seed(DevelopmentSeeder::class);
    expect(Polyclinic::query()->count())->toBe(3)
        ->and(Polyclinic::query()->withDeleted()->count())->toBe(4);

    $this->postJson(route('v1.auth.login'), ['username' => 'admin', 'password' => 'admin123'])
        ->assertOk()->assertJsonFragment(['link' => Polyclinic::MENU_LINK])
        ->assertJsonFragment(['link' => Regency::MENU_LINK])
        ->assertJsonFragment(['link' => District::MENU_LINK])
        ->assertJsonFragment(['link' => Village::MENU_LINK])
        ->assertJsonFragment(['link' => Education::MENU_LINK])
        ->assertJsonFragment(['link' => Occupation::MENU_LINK])
        ->assertJsonFragment(['link' => Guarantor::MENU_LINK])
        ->assertJsonFragment(['link' => ServiceType::MENU_LINK])
        ->assertJsonFragment(['link' => DietType::MENU_LINK])
        ->assertJsonFragment(['link' => ActivityType::MENU_LINK])
        ->assertJsonFragment(['link' => LetterType::MENU_LINK])
        ->assertJsonFragment(['link' => Doctor::MENU_LINK])
        ->assertJsonFragment(['link' => DoctorSchedule::MENU_LINK])
        ->assertJsonFragment(['link' => Employee::MENU_LINK])
        ->assertJsonFragment(['link' => Position::MENU_LINK]);
});

it('melewati database yang berisi akun SIMRS dan tidak memiliki akun demo', function () {
    app()->instance('env', 'local');
    User::factory()->create();

    $this->seed(DevelopmentSeeder::class);

    expect(User::query()->count())->toBe(1)
        ->and(GroupMenu::query()->exists())->toBeFalse()
        ->and(Polyclinic::query()->exists())->toBeFalse();
});
