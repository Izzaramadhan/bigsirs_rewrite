<?php

use App\Support\Editor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
|
| Feature test memakai SQLite in-memory: RefreshDatabase menjalankan semua
| migration, termasuk tabel SIMRS (create_tbl_*) yang meniru skema aslinya.
| Data dibuat atas nama user id 1 (Editor::actAs) supaya kolom id_user terisi.
|
*/

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->beforeEach(function (): void {
        Editor::actAs(1);
    })
    ->in('Feature');

pest()->extend(TestCase::class)->in('Unit');
