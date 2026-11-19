<?php

namespace App\Models\Access;

use App\Models\Concerns\HasDeletedMarker;
use App\Models\Concerns\TracksEditor;
use App\Models\Contracts\MarksDeletedRows;
use Database\Factories\Access\MenuFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Modul/menu aplikasi (tabel tbl_user_modul).
 *
 * Kolom st menandai jenis menu (menu_modul, menu_master, menu_branch,
 * menu_branch_child); branch dan branch_child menyusun pohon menu.
 *
 * @property int $id
 * @property string $nama_modul
 * @property string $link_modul
 * @property int $branch
 * @property int $branch_child
 * @property int $status
 * @property string $icon_modul
 * @property string $icon_menu
 * @property int $order
 * @property string $st
 */
#[Table('tbl_user_modul', timestamps: false)]
#[Fillable(['nama_modul', 'link_modul', 'branch', 'branch_child', 'status', 'icon_modul', 'icon_menu', 'order', 'st'])]
final class Menu extends Model implements MarksDeletedRows
{
    /** @use HasFactory<MenuFactory> */
    use HasDeletedMarker, HasFactory, TracksEditor;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'branch' => 'integer',
            'branch_child' => 'integer',
            'status' => 'integer',
            'order' => 'integer',
        ];
    }

    /**
     * Menu aktif yang boleh dibuka grup tertentu, urut sesuai kolom order.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function visibleTo(Builder $query, int $groupId): void
    {
        $query->where($this->qualifyColumn('status'), 1)
            ->whereIn($this->qualifyColumn('id'), GroupMenu::query()
                ->where('id_user_group', $groupId)
                ->where('status', 1)
                ->select('id_modul'))
            ->orderBy($this->qualifyColumn('order'))
            ->orderBy($this->qualifyColumn('id'));
    }
}
