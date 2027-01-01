<?php

use App\Models\Access\GroupMenu;
use App\Models\Access\Menu;
use App\Models\Access\UserGroup;
use App\Models\Billing\Billing;
use App\Models\Examination\PrescriptionOrder;
use App\Models\MasterData\Icd10Code;
use App\Models\MasterData\ReferralSource;
use App\Models\MasterData\Specialization;

it('mempertahankan hak ICD lama dan memberikan akses menu hanya kepada admin', function () {
    $admin = UserGroup::factory()->create(['id' => 1]);
    $other = UserGroup::factory()->create();
    $icd = Menu::factory()->create(['link_modul' => 'masterdata/diagnosa/']);
    $billing = Menu::factory()->create(['link_modul' => Billing::MENU_LINK]);
    GroupMenu::factory()->create(['id_user_group' => $other->id, 'id_modul' => $icd->id]);
    GroupMenu::factory()->create(['id_user_group' => $admin->id, 'id_modul' => $billing->id, 'status' => 0]);

    $migration = require database_path('migrations/2026_12_29_000003_sync_legacy_menu_access.php');
    $migration->up();
    $migration->up();

    expect($icd->refresh()->link_modul)->toBe(Icd10Code::MENU_LINK)
        ->and(Menu::visibleTo($other->id)->pluck('id')->all())->toBe([$icd->id])
        ->and(Menu::visibleTo(1)->pluck('link_modul')->all())->toEqualCanonicalizing([
            Icd10Code::MENU_LINK, Specialization::MENU_LINK, ReferralSource::MENU_LINK, Billing::MENU_LINK,
        ])
        ->and(GroupMenu::query()->where('id_user_group', 1)->count())->toBe(4);
});

it('mendaftarkan menu farmasi/ secara idempoten dan hanya memberi hak akses ke admin tanpa membuka ke grup lain', function () {
    $admin = UserGroup::factory()->create(['id' => 1]);
    $other = UserGroup::factory()->create();
    $existing = Menu::factory()->create(['link_modul' => Billing::MENU_LINK]);
    GroupMenu::factory()->create(['id_user_group' => $other->id, 'id_modul' => $existing->id]);

    $migration = require database_path('migrations/2027_01_01_000001_sync_farmasi_menu_access.php');
    $migration->up();
    $migration->up();

    expect(Menu::visibleTo($admin->id)->pluck('link_modul')->all())->toContain(PrescriptionOrder::MENU_LINK)
        ->and(Menu::visibleTo($other->id)->pluck('link_modul')->all())->not->toContain(PrescriptionOrder::MENU_LINK);
});
