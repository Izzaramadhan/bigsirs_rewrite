<?php

use App\Enums\DeletedMarker;
use App\Exceptions\MissingEditorException;
use App\Models\Access\GroupMembership;
use App\Models\Access\UserGroup;
use App\Support\Editor;
use Illuminate\Support\Facades\Context;
use Illuminate\Support\Facades\DB;

it('mengisi deleted_at dengan tanggal nol saat insert', function () {
    $group = UserGroup::factory()->create();

    expect(DB::table('tbl_user_group')->where('id', $group->id)->value('deleted_at'))->toBe(DeletedMarker::ZERO);
});

it('mengisi id_user dan updated_at dari user yang sedang mengubah', function () {
    $group = Editor::actAs(42, fn () => UserGroup::factory()->create());

    $row = DB::table('tbl_user_group')->where('id', $group->id)->first();
    expect($row->id_user)->toBe(42)
        ->and($row->updated_at)->not->toBeNull();
});

it('keanggotaan grup mengisi updated_at tanpa menimpa id_user anggota', function () {
    $membership = Editor::actAs(42, fn () => GroupMembership::factory()->create(['id_user' => 7]));

    $row = DB::table('tbl_user_privileges')->where('id', $membership->id)->first();
    expect($row->id_user)->toBe(7)
        ->and($row->updated_at)->not->toBeNull();
});

it('gagal menyimpan kalau tidak ada user pengubah', function () {
    Context::forgetHidden('simrs.editor_id');

    UserGroup::factory()->create();
})->throws(MissingEditorException::class);

it('delete() hanya mengisi deleted_at dan menyembunyikan baris', function () {
    $group = UserGroup::factory()->create();

    $group->delete();

    expect(UserGroup::find($group->id))->toBeNull()
        ->and(DB::table('tbl_user_group')->where('id', $group->id)->value('deleted_at'))->not->toBe(DeletedMarker::ZERO)
        ->and(UserGroup::query()->withDeleted()->find($group->id))->not->toBeNull();
});

it('delete() lewat query builder juga soft delete', function () {
    $group = UserGroup::factory()->create();

    UserGroup::query()->whereKey($group->id)->delete();

    expect(DB::table('tbl_user_group')->where('id', $group->id)->exists())->toBeTrue()
        ->and(UserGroup::find($group->id))->toBeNull();
});

it('menolak hapus permanen lewat model', function () {
    UserGroup::factory()->create()->forceDelete();
})->throws(LogicException::class, 'Hapus permanen dilarang');

it('menolak hapus permanen lewat query builder', function () {
    UserGroup::query()->forceDelete();
})->throws(LogicException::class, 'Hapus permanen dilarang');
