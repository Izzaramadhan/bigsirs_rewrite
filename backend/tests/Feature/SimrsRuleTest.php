<?php

use App\Models\Access\Menu;
use App\Models\Access\UserGroup;
use App\Rules\SimrsRule;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Validator;

/**
 * Model tanpa penanda hapus (tidak implements MarksDeletedRows), hanya untuk test ini.
 */
#[Table('tbl_user_modul', timestamps: false)]
final class PlainMenuRow extends Model {}

/**
 * @param  array<int, mixed>  $rules
 */
function passes(mixed $value, array $rules): bool
{
    return Validator::make(['value' => $value], ['value' => $rules])->passes();
}

it('exists menerima baris aktif dan menolak baris terhapus atau yang tidak ada', function () {
    $active = UserGroup::factory()->create();
    $deleted = UserGroup::factory()->create();
    $deleted->delete();

    expect(passes($active->id, [SimrsRule::exists(UserGroup::class)]))->toBeTrue()
        ->and(passes($deleted->id, [SimrsRule::exists(UserGroup::class)]))->toBeFalse()
        ->and(passes(999999, [SimrsRule::exists(UserGroup::class)]))->toBeFalse();
});

it('exists bisa memakai kolom selain primary key', function () {
    Menu::factory()->create(['link_modul' => 'masterdata/kamar/']);
    Menu::factory()->create(['link_modul' => 'masterdata/bed/'])->delete();

    expect(passes('masterdata/kamar/', [SimrsRule::exists(Menu::class, 'link_modul')]))->toBeTrue()
        ->and(passes('masterdata/bed/', [SimrsRule::exists(Menu::class, 'link_modul')]))->toBeFalse();
});

it('exists bisa dirangkai dengan syarat tambahan', function () {
    $inactive = Menu::factory()->inactive()->create();

    expect(passes($inactive->id, [SimrsRule::exists(Menu::class)]))->toBeTrue()
        ->and(passes($inactive->id, [SimrsRule::exists(Menu::class)->where('status', 1)]))->toBeFalse();
});

it('unique menolak nilai milik baris aktif tapi boleh memakai nilai baris terhapus', function () {
    Menu::factory()->create(['nama_modul' => 'Kamar']);
    Menu::factory()->create(['nama_modul' => 'Bed lama'])->delete();

    expect(passes('Kamar', [SimrsRule::unique(Menu::class, 'nama_modul')]))->toBeFalse()
        ->and(passes('Bed lama', [SimrsRule::unique(Menu::class, 'nama_modul')]))->toBeTrue()
        ->and(passes('Baru', [SimrsRule::unique(Menu::class, 'nama_modul')]))->toBeTrue();
});

it('unique dengan ignore tidak menghitung baris yang sedang diubah', function () {
    $menu = Menu::factory()->create(['nama_modul' => 'Kamar']);
    Menu::factory()->create(['nama_modul' => 'Bed']);

    expect(passes('Kamar', [SimrsRule::unique(Menu::class, 'nama_modul')->ignore($menu)]))->toBeTrue()
        ->and(passes('Bed', [SimrsRule::unique(Menu::class, 'nama_modul')->ignore($menu)]))->toBeFalse();
});

it('model tanpa penanda hapus menghitung semua baris', function () {
    $deleted = Menu::factory()->create(['nama_modul' => 'Terhapus']);
    $deleted->delete();

    expect(passes($deleted->id, [SimrsRule::exists(PlainMenuRow::class)]))->toBeTrue()
        ->and(passes('Terhapus', [SimrsRule::unique(PlainMenuRow::class, 'nama_modul')]))->toBeFalse();
});
