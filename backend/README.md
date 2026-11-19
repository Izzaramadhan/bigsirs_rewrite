# BigSIMRS Backend

API Laravel 13 untuk BigSIMRS. Database-nya memakai skema SIMRS yang sudah ada,
persis sama (lihat `database/schema/mysql-schema.sql`), ditambah beberapa tabel
milik Laravel yang dibuat lewat migration.

## Menjalankan di lokal

Cara paling mudah: `docker compose up -d` dari root repo menyalakan MySQL, backend, dan
frontend sekaligus (lihat README di root).

Tanpa Docker untuk backend: PHP 8.3+, Composer, dan `mysql` client di PATH
(dipakai Laravel untuk memuat skema awal; di Laragon ada di `C:\laragon\bin\mysql\...\bin`).

```bash
docker compose up -d mysql    # dari root repo: MySQL 5.7.44 di port 3307
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate           # memuat skema SIMRS + tabel Laravel
php artisan serve
```

`php artisan migrate` pertama di database kosong memuat `database/schema/mysql-schema.sql`
(275 tabel SIMRS, view `ref_wilayah`, trigger `INSERTJASPELTDK`), lalu menjalankan migration
di `database/migrations`: tabel SIMRS yang sudah dipindah ke migration (`tbl_user*`, strukturnya
sama persis dengan aslinya) serta token, cache, job, dan log login. Untuk data, restore backup
database rumah sakit ke database yang sama.

## Aturan skema

- Tabel dari skema SIMRS **tidak boleh diubah strukturnya**. Tabel baru milik aplikasi boleh lewat migration.
- Hapus selalu soft delete. Model SIMRS memakai `HasDeletedMarker`; `forceDelete()` dilarang
  karena sebagian FK memakai `ON DELETE CASCADE`.
- Kolom `id_user` dan `updated_at` diisi otomatis oleh `TracksEditor` dari user yang login.
  Di command/job/seeder, pakai `Editor::actAs($userId)`.

## Auth

| Endpoint | Keterangan |
|---|---|
| `POST /api/v1/auth/login` | `username`, `password`, `group_id` (opsional). Maks 5 percobaan/menit per username. |
| `GET /api/v1/auth/me` | User, grup aktif, semua grup, dan menu grup aktif. |
| `PUT /api/v1/auth/active-group` | Pindah grup aktif (`group_id`). |
| `POST /api/v1/auth/logout` | Mencabut token. |

User diambil dari `tbl_user`, grup dari `tbl_user_group` + `tbl_user_privileges`, menu dari
`tbl_user_modul` + `tbl_user_access_privileges`. Password dicocokkan dengan md5/sha1
(`SIMRS_PASSWORD_ALGORITHM`, default `auto`), karena kolomnya varchar(50).
Token Sanctum berlaku 480 menit dan langsung ditolak kalau user dinonaktifkan.

## Kualitas

```bash
composer test     # Pest
composer lint     # Pint + Larastan level 6
composer check    # keduanya
```

Tabel SIMRS dibuat lewat migration di `database/migrations` (`create_tbl_*`). Strukturnya
sama persis dengan `database/schema/mysql-schema.sql` supaya data SIMRS lama bisa dipindah
apa adanya; jangan ubah tanpa mengubah skema acuannya. Test menjalankan migration yang sama
lewat `RefreshDatabase` di SQLite in-memory.
