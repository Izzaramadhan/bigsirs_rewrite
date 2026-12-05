<?php

namespace Database\Seeders;

use App\Enums\ActiveFlag;
use App\Enums\PolyclinicServiceType;
use App\Models\Access\GroupMenu;
use App\Models\Access\Menu;
use App\Models\Access\UserGroup;
use App\Models\MasterData\District;
use App\Models\MasterData\Polyclinic;
use App\Models\MasterData\Province;
use App\Models\MasterData\Regency;
use App\Models\User;
use App\Support\Editor;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use LogicException;

final class DevelopmentSeeder extends Seeder
{
    private const DEMO_NAME = 'Admin Pengembangan';

    private const DEMO_GROUP = 'Pengembangan Lokal';

    public function run(): void
    {
        if (! app()->isLocal()) {
            throw new LogicException('DevelopmentSeeder hanya dapat dijalankan di lingkungan lokal.');
        }

        DB::transaction(function (): void {
            $admin = User::query()->withDeleted()->exists()
                ? User::query()->where('username', 'admin')->where('nama', self::DEMO_NAME)->first()
                : $this->createDemoAdmin();
            $membership = $admin?->memberships()->usable()
                ->whereHas('group', fn ($query) => $query->where('nama', self::DEMO_GROUP))
                ->with('group')
                ->first();

            if (! $admin?->isActive() || $membership?->group === null) {
                $this->command?->info('Grup akun demo tidak ditemukan; data akun dan izin SIMRS dilewati.');

                return;
            }

            Editor::actAs($admin->id, function () use ($membership): void {
                $menus = [
                    Polyclinic::MENU_LINK => 'Poliklinik',
                    Regency::MENU_LINK => 'Kabupaten/Kota',
                    District::MENU_LINK => 'Kecamatan',
                ];

                foreach ($menus as $link => $name) {
                    $menu = Menu::query()->firstOrCreate(
                        ['link_modul' => $link],
                        [
                            'nama_modul' => $name,
                            'branch' => 0,
                            'branch_child' => 0,
                            'status' => 1,
                            'icon_modul' => '',
                            'icon_menu' => '',
                            'order' => 1,
                            'st' => 'menu_modul',
                        ],
                    );

                    GroupMenu::query()->firstOrCreate(
                        ['id_user_group' => $membership->id_user_group, 'id_modul' => $menu->id],
                        ['status' => 1],
                    );
                }

                $this->seedPolyclinics();
                $this->seedRegencies();
                $this->seedDistricts();
            });
        });
    }

    private function seedPolyclinics(): void
    {
        if (Polyclinic::query()->withDeleted()->lockForUpdate()->first(['id']) !== null) {
            return;
        }

        $polyclinics = [
            ['kode' => 'DEMO-UMUM', 'nama' => 'Poliklinik Umum', 'kuota' => 40, 'kuota_jkn' => 30, 'status' => ActiveFlag::Active],
            ['kode' => 'DEMO-GIGI', 'nama' => 'Poliklinik Gigi', 'kuota' => 20, 'kuota_jkn' => 12, 'status' => ActiveFlag::Active],
            ['kode' => 'DEMO-ANAK', 'nama' => 'Poliklinik Anak', 'kuota' => 30, 'kuota_jkn' => 20, 'status' => ActiveFlag::Active],
            ['kode' => 'DEMO-MATA', 'nama' => 'Poliklinik Mata', 'kuota' => 15, 'kuota_jkn' => 10, 'status' => ActiveFlag::Inactive],
        ];

        foreach ($polyclinics as $polyclinic) {
            Polyclinic::create($polyclinic + ['jenis' => PolyclinicServiceType::RawatJalan]);
        }
    }

    private function seedRegencies(): void
    {
        if (Province::query()->withDeleted()->lockForUpdate()->first(['id']) !== null
            || Regency::query()->withDeleted()->lockForUpdate()->first(['id']) !== null) {
            return;
        }

        Province::create(['id' => '00', 'nama' => 'Provinsi Demo', 'kode_provinsi' => 'DEMO']);
        Regency::create(['id' => '1', 'id_provinsi' => '00', 'nama' => 'Kabupaten Demo Utara', 'kode_kabupaten' => 'DEMO-UTARA']);
        Regency::create(['id' => '2', 'id_provinsi' => '00', 'nama' => 'Kota Demo Selatan', 'kode_kabupaten' => 'DEMO-SELATAN']);
    }

    private function seedDistricts(): void
    {
        if (District::query()->withDeleted()->lockForUpdate()->first(['id']) !== null) {
            return;
        }

        $demoRegencies = Regency::query()->where('status', 1)->where('id_provinsi', '00')
            ->whereIn('kode_kabupaten', ['DEMO-UTARA', 'DEMO-SELATAN'])->orderBy('id')->lockForUpdate()
            ->get(['id', 'kode_kabupaten']);

        foreach ($demoRegencies as $index => $regency) {
            $area = $regency->kode_kabupaten === 'DEMO-UTARA' ? 'Utara' : 'Selatan';
            District::create([
                'id' => (string) ($index + 1),
                'id_kabupaten' => $regency->id,
                'nama' => "Kecamatan Demo {$area}",
                'kode_kecamatan' => 'KEC-DEMO-'.strtoupper($area),
            ]);
        }
    }

    private function createDemoAdmin(): User
    {
        $algorithm = config('simrs.password_algorithm') === 'sha1' ? 'sha1' : 'md5';
        $admin = Editor::actAs(1, fn (): User => User::create([
            'nama' => self::DEMO_NAME,
            'username' => 'admin',
            'password' => hash($algorithm, 'admin123'),
            'status' => ActiveFlag::Active,
        ]));

        Editor::actAs($admin->id, function () use ($admin): void {
            $admin->save();
            $group = UserGroup::create([
                'nama' => self::DEMO_GROUP,
                'deskripsi' => 'Grup akses lokal untuk pengembangan.',
                'status' => 1,
            ]);

            $admin->memberships()->create([
                'nama' => $group->nama,
                'id_user_group' => $group->id,
                'status' => 1,
                'is_default' => true,
            ]);
        });

        return $admin;
    }
}
