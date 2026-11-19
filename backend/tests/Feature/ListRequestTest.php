<?php

use App\Http\Requests\ListRequest;
use App\Models\Access\Menu;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;

/**
 * Contoh ListRequest untuk daftar menu (tbl_user_modul), hanya dipakai di test ini.
 */
final class MenuListRequest extends ListRequest
{
    protected function sorts(): array
    {
        return ['order' => 'order', 'name' => 'nama_modul', 'link' => 'link_modul'];
    }

    protected function searchColumns(): array
    {
        return ['nama_modul', 'link_modul'];
    }

    protected function filters(): array
    {
        return [
            'status' => 'status',
            'type' => fn (Builder $query, mixed $type) => $query->where('st', 'menu_'.$type),
        ];
    }

    protected function filterRules(): array
    {
        return [
            'status' => ['integer', 'in:0,1'],
            'type' => ['string', 'in:modul,master'],
        ];
    }
}

beforeEach(function () {
    Route::middleware('api')->get('api/_test/menus', fn (MenuListRequest $request) => JsonResource::collection(
        $request->paginate(Menu::query()->select(['id', 'nama_modul', 'link_modul', 'order', 'status', 'st'])),
    ));
});

/**
 * @param  array<string, mixed>  $params
 * @return array<int, string>
 */
function menuNames(array $params = []): array
{
    return test()->getJson('api/_test/menus?'.http_build_query($params))->assertOk()->json('data.*.nama_modul');
}

it('memakai 15 per halaman dan format meta Laravel yang dibaca frontend', function () {
    Menu::factory()->count(20)->create();

    test()->getJson('api/_test/menus')
        ->assertOk()
        ->assertJsonCount(15, 'data')
        ->assertJsonPath('meta.per_page', 15)
        ->assertJsonPath('meta.total', 20)
        ->assertJsonPath('meta.last_page', 2)
        ->assertJsonPath('meta.current_page', 1)
        ->assertJsonStructure(['data', 'links' => ['next'], 'meta' => ['from', 'to']]);
});

it('menerima per_page sampai 100', function () {
    Menu::factory()->count(3)->create();

    test()->getJson('api/_test/menus?per_page=100&page=1')->assertOk()->assertJsonPath('meta.per_page', 100);
});

it('menolak per_page di luar 1 sampai 100', function (mixed $perPage) {
    test()->getJson('api/_test/menus?per_page='.$perPage)->assertJsonValidationErrors('per_page');
})->with([0, -1, 101, 500, 'semua']);

it('mengurutkan sesuai field API, bawaannya field pertama naik', function () {
    Menu::factory()->create(['nama_modul' => 'B', 'order' => 2]);
    Menu::factory()->create(['nama_modul' => 'C', 'order' => 1]);
    Menu::factory()->create(['nama_modul' => 'A', 'order' => 3]);

    expect(menuNames())->toBe(['C', 'B', 'A'])
        ->and(menuNames(['sort' => 'name']))->toBe(['A', 'B', 'C'])
        ->and(menuNames(['sort' => 'name', 'direction' => 'desc']))->toBe(['C', 'B', 'A']);
});

it('menolak sort ke kolom yang tidak didaftarkan dan arah yang salah', function () {
    test()->getJson('api/_test/menus?sort=id_user')->assertJsonValidationErrors('sort');
    test()->getJson('api/_test/menus?sort=nama_modul')->assertJsonValidationErrors('sort');
    test()->getJson('api/_test/menus?direction=naik')->assertJsonValidationErrors('direction');
});

it('urutan tetap stabil antarhalaman saat nilainya sama', function () {
    $menus = Menu::factory()->count(4)->create(['order' => 1]);

    $ids = [
        ...test()->getJson('api/_test/menus?per_page=2&page=1')->json('data.*.id'),
        ...test()->getJson('api/_test/menus?per_page=2&page=2')->json('data.*.id'),
    ];

    expect($ids)->toBe($menus->pluck('id')->sort()->values()->all());
});

it('mencari di semua kolom pencarian', function () {
    Menu::factory()->create(['nama_modul' => 'Kamar', 'link_modul' => 'masterdata/kamar/']);
    Menu::factory()->create(['nama_modul' => 'Tempat tidur', 'link_modul' => 'masterdata/bed/']);
    Menu::factory()->create(['nama_modul' => 'Kasir', 'link_modul' => 'kasir/']);

    expect(menuNames(['search' => 'kamar']))->toBe(['Kamar'])
        ->and(menuNames(['search' => 'masterdata', 'sort' => 'name']))->toBe(['Kamar', 'Tempat tidur']);
});

it('memperlakukan % dan _ di pencarian sebagai huruf biasa', function () {
    Menu::factory()->create(['nama_modul' => 'Diskon 10%']);
    Menu::factory()->create(['nama_modul' => 'Diskon 100']);
    Menu::factory()->create(['nama_modul' => 'jenis_asuransi']);
    Menu::factory()->create(['nama_modul' => 'jenisXasuransi']);

    expect(menuNames(['search' => '10%']))->toBe(['Diskon 10%'])
        ->and(menuNames(['search' => 's_a']))->toBe(['jenis_asuransi']);
});

it('menerapkan filter persis dan filter Closure', function () {
    Menu::factory()->create(['nama_modul' => 'Aktif', 'status' => 1]);
    Menu::factory()->create(['nama_modul' => 'Nonaktif', 'status' => 0]);
    Menu::factory()->create(['nama_modul' => 'Induk', 'st' => 'menu_master']);

    expect(menuNames(['status' => 0]))->toBe(['Nonaktif'])
        ->and(menuNames(['type' => 'master']))->toBe(['Induk'])
        ->and(menuNames(['status' => '', 'sort' => 'name']))->toBe(['Aktif', 'Induk', 'Nonaktif']);
});

it('memvalidasi nilai filter dan mengabaikan parameter yang tidak dikenal', function () {
    test()->getJson('api/_test/menus?status=2')->assertJsonValidationErrors('status');

    Menu::factory()->create();
    test()->getJson('api/_test/menus?id_user=1&deleted_at=x')->assertOk()->assertJsonCount(1, 'data');
});

it('membawa parameter filter di link halaman berikutnya', function () {
    Menu::factory()->count(3)->create(['status' => 1]);

    $next = test()->getJson('api/_test/menus?per_page=1&status=1&sort=name')->json('links.next');

    expect($next)->toContain('status=1')->toContain('sort=name')->toContain('page=2');
});

it('hanya butuh dua query per halaman', function () {
    Menu::factory()->count(30)->create();

    DB::flushQueryLog();
    DB::enableQueryLog();
    test()->getJson('api/_test/menus?per_page=25&search=a&status=1')->assertOk();

    expect(DB::getQueryLog())->toHaveCount(2);
});

it('menolak subclass yang punya filter tanpa aturan validasi', function () {
    $request = new class extends ListRequest
    {
        protected function sorts(): array
        {
            return ['name' => 'nama_modul'];
        }

        protected function filters(): array
        {
            return ['status' => 'status'];
        }
    };

    expect(fn () => $request->rules())->toThrow(LogicException::class, 'filter tanpa aturan validasi: status');
});
