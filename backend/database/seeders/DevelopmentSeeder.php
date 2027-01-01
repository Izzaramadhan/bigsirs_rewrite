<?php

namespace Database\Seeders;

use App\Enums\ActiveFlag;
use App\Models\Access\GroupMenu;
use App\Models\Access\Menu;
use App\Models\Access\UserGroup;
use App\Models\User;
use App\Support\Editor;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use LogicException;

final class DevelopmentSeeder extends Seeder
{
    private const DEMO_NAME = 'Admin Pengembangan';

    private const DEMO_GROUP = 'Pengembangan Lokal';

    private const array MODULE_SEEDERS = [
        BasicDataDevelopmentSeeder::class,
        DoctorsDevelopmentSeeder::class,
        EmployeesDevelopmentSeeder::class,
        ProceduresDevelopmentSeeder::class,
        LaboratoryDevelopmentSeeder::class,
        RadiologyDevelopmentSeeder::class,
        LogisticsDevelopmentSeeder::class,
        BedsDevelopmentSeeder::class,
        DiagnosesDevelopmentSeeder::class,
        RegistrationDevelopmentSeeder::class,
        AdmissionDevelopmentSeeder::class,
        ExaminationDevelopmentSeeder::class,
        PharmacyDevelopmentSeeder::class,
        BillingDevelopmentSeeder::class,
    ];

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
                $menus = array_replace(...array_map(
                    static fn (string $seeder): array => $seeder::MENU_LABELS,
                    self::MODULE_SEEDERS,
                ));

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

                $this->call(self::MODULE_SEEDERS);
            });
        });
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
