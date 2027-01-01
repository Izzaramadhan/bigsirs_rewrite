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

            $menus = DB::table('tbl_user_modul');
            $existing = (clone $menus)->where('link_modul', 'farmasi/')->orderByDesc('status')->first();

            $menuId = null;
            if ($existing) {
                if ((int) $existing->status === 1 && in_array($existing->deleted_at, [null, '0000-00-00 00:00:00'], true)) {
                    $menuId = (int) $existing->id;
                }
            } else {
                $menuId = $menus->insertGetId([
                    'nama_modul' => 'Farmasi',
                    'link_modul' => 'farmasi/',
                    'branch' => 28,
                    'branch_child' => 0,
                    'icon_modul' => 'icon-notebook',
                    'icon_menu' => 'menu-farmasi',
                    'order' => 1,
                    'st' => 'menu_modul',
                    'status' => 1,
                    'updated_at' => now(),
                    'deleted_at' => '0000-00-00 00:00:00',
                    'id_user' => 1,
                ]);
            }

            if ($admin && $menuId !== null) {
                $grants = DB::table('tbl_user_access_privileges')->where('id_user_group', 1)->where('id_modul', $menuId);
                $grant = $grants->orderByDesc('status')->orderBy('deleted_at')->first();
                if (! $grant) {
                    DB::table('tbl_user_access_privileges')->insert([
                        'id_user_group' => 1,
                        'id_modul' => $menuId,
                        'status' => 1,
                        'id_user' => 1,
                        'updated_at' => now(),
                        'deleted_at' => '0000-00-00 00:00:00',
                    ]);
                } elseif ((int) $grant->status !== 1 || ! in_array($grant->deleted_at, [null, '0000-00-00 00:00:00'], true)) {
                    $grants->where('id', $grant->id)->update([
                        'status' => 1,
                        'deleted_at' => '0000-00-00 00:00:00',
                        'updated_at' => now(),
                    ]);
                }
            }
        });
    }

    public function down(): void
    {
        // Pertahankan data menu dan izin akses yang sudah ada.
    }
};
