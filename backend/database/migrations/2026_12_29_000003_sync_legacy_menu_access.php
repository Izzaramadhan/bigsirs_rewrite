<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('tbl_user_modul') || ! Schema::hasTable('tbl_user_access_privileges') || ! Schema::hasTable('tbl_user_group')) {
            return;
        }

        DB::transaction(function (): void {
            $admin = DB::table('tbl_user_group')->where('id', 1)->where('status', 1)
                ->where(fn ($query) => $query->whereNull('deleted_at')->orWhere('deleted_at', '0000-00-00 00:00:00'))
                ->exists();

            if (! $admin && DB::table('tbl_user_modul')->doesntExist()) {
                return;
            }

            foreach ([
                'masterdata/icd10/' => 'ICD-10',
                'masterdata/spesialisasi/' => 'Spesialisasi',
                'masterdata/asal_rujukan/' => 'Asal Rujukan',
                'billing/' => 'Billing Rawat Jalan',
            ] as $link => $name) {
                $id = $this->menu($link, $name);
                if ($admin && $id !== null) {
                    $this->grantAdmin($id);
                }
            }
        });
    }

    private function menu(string $link, string $name): ?int
    {
        $menus = DB::table('tbl_user_modul');
        $menu = (clone $menus)->where('link_modul', $link)->orderByDesc('status')->first();
        if (! $menu && $link === 'masterdata/icd10/') {
            $menu = (clone $menus)->where('link_modul', 'masterdata/diagnosa/')->orderByDesc('status')->first();
            if ($menu) {
                // Pertahankan ID supaya izin grup lain tetap merujuk menu yang sama.
                $menus->where('id', $menu->id)->update(['link_modul' => $link, 'updated_at' => now()]);
            }
        }

        if ($menu) {
            return (int) $menu->status === 1 && in_array($menu->deleted_at, [null, '0000-00-00 00:00:00'], true)
                ? (int) $menu->id : null;
        }

        return $menus->insertGetId([
            'nama_modul' => $name, 'link_modul' => $link, 'branch' => 0, 'branch_child' => 0,
            'icon_modul' => '', 'icon_menu' => '', 'order' => 1, 'st' => 'menu_modul',
            'status' => 1, 'updated_at' => now(), 'deleted_at' => '0000-00-00 00:00:00', 'id_user' => 1,
        ]);
    }

    private function grantAdmin(int $id): void
    {
        $grants = DB::table('tbl_user_access_privileges')->where('id_user_group', 1)->where('id_modul', $id);
        $grant = $grants->orderByDesc('status')->orderBy('deleted_at')->first();
        if (! $grant) {
            DB::table('tbl_user_access_privileges')->insert([
                'id_user_group' => 1, 'id_modul' => $id, 'status' => 1, 'id_user' => 1,
                'updated_at' => now(), 'deleted_at' => '0000-00-00 00:00:00',
            ]);
        } elseif ((int) $grant->status !== 1 || ! in_array($grant->deleted_at, [null, '0000-00-00 00:00:00'], true)) {
            $grants->where('id', $grant->id)->update([
                'status' => 1, 'deleted_at' => '0000-00-00 00:00:00', 'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        // Jangan mencabut akses yang mungkin sudah ada sebelum migrasi.
    }
};
