# BigSIRS

Sistem informasi rumah sakit BigSIRS dalam satu repo:

| Folder | Isi | Teknologi |
| --- | --- | --- |
| `backend/` | API `/api/v1` | Laravel 13, PHP 8.3, MySQL 5.7.44 |
| `frontend/` | Aplikasi web petugas | Vue 3, Vite, Pinia |

Database memakai struktur SIMRS lama apa adanya, supaya data SIMRS lama bisa dipindah tanpa konversi.

## Baca dulu

| | |
| --- | --- |
| **[Kursus Pondasi BigSIRS](https://claude.ai/artifact/YMckF2zdTXky9dCdnUeXRh)** | Cara membuat satu fitur dari riset tabel sampai merge request (Langkah 0–11), aturan skema SIMRS, kesalahan yang sering terjadi, dan checklist MR. |
| **[Peta Modul BigSIRS](https://claude.ai/artifact/TmFhYCYXhcTEvD1cozaPPw)** | Semua tabel SIMRS yang sudah dipetakan ke modul dan fitur. Ambil fitur di sini, lalu perbarui status backend/frontend dan link MR-nya. |

## Menjalankan dengan Docker (disarankan)

Prasyarat: Docker Desktop.

```bash
docker compose up -d
```

| Service | Alamat |
| --- | --- |
| Frontend | http://localhost:5173 |
| Backend API | http://localhost:8000/api/v1 (cek hidup: http://localhost:8000/up) |
| MySQL 5.7.44 | `localhost:3307`, user `root`, password `secret`, database `big_simrs` |

Pertama kali butuh beberapa menit: build image, `composer install`, `npm install`, lalu
`php artisan migrate` yang memuat skema SIMRS. Setelah itu container langsung siap, dan
perubahan kode di laptop langsung terpakai tanpa build ulang.

```bash
docker compose logs -f backend          # lihat log (backend / frontend / mysql)
docker compose exec backend php artisan test
docker compose down                     # matikan, data database tetap ada
docker compose down -v                  # matikan DAN hapus data database
```

Port bisa diganti kalau bentrok, lewat file `.env` di root repo (lihat `docker-compose.yml`):
`FRONTEND_PORT`, `BACKEND_PORT`, `DB_FORWARD_PORT`.

### Mengisi data

Untuk mencoba login dan membuka Master Data Poliklinik atau Kabupaten di database lokal,
jalankan seeder pengembangan:

```bash
docker compose exec backend php artisan db:seed
```

Untuk menjalankannya saat backend Docker mulai, set `BIGSIRS_SEED_DEMO=1` di
`.env` root repo pada lingkungan lokal. Seeder demo tersedia per modul dan
dijalankan lewat `DevelopmentSeeder` agar izin dan audit pengguna tetap konsisten.

Akun demo memakai username `admin` dan password `admin123`. Seeder juga dapat
menambahkan izin Poliklinik ke grup `Pengembangan Lokal` milik akun demo yang sudah ada.
Jika tabel `ref_poliklinik` kosong, seeder juga menambahkan empat poliklinik demo.
Seeder memberi akses Kabupaten/Kota ke grup demo dan menambahkan contoh provinsi serta
kabupaten/kota jika kedua tabel wilayah masih kosong.
Kecamatan juga tersedia untuk akun demo. Contoh kecamatan memakai kabupaten/kota demo
yang aktif dan dibuat jika tabel kecamatan kosong.

Untuk memakai data SIMRS yang sudah tersedia, restore backup ke database `big_simrs`:

```bash
docker compose exec -T mysql mysql -uroot -psecret big_simrs < backup-simrs.sql
```

Jangan pernah mengarahkan aplikasi ke database rumah sakit yang sedang dipakai.

## Menjalankan tanpa Docker untuk backend dan frontend

Database tetap dari Docker, aplikasi jalan di laptop. Butuh PHP 8.3+, Composer, Node.js 22.18+,
dan program `mysql` di PATH (di Laragon: `C:\laragon\bin\mysql\...\bin`).

```bash
docker compose up -d mysql

cd backend
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate
php artisan serve                       # http://127.0.0.1:8000

cd frontend
npm ci
cp .env.example .env
npm run dev                             # http://localhost:5173
```

## Alur kerja satu fitur

1. Buka **Peta Modul BigSIRS**, pilih fitur di tahap paling awal yang belum ada PIC-nya, tekan **Saya ambil**.
2. `git switch main && git pull`, lalu buat branch `feat/<nama-fitur>`.
3. Ikuti **Kursus Pondasi BigSIRS** bab 02, mulai dari Langkah 0 (riset tabel).
4. Jalankan test dan lint (di bawah), lalu buka merge request ke `main`.
5. Ubah status fitur di tracker ke Review dan tempel link MR. Setelah merge, ubah ke Selesai.

## Mencari struktur tabel

Struktur semua tabel SIMRS ada di
[`backend/database/schema/mysql-schema.sql`](backend/database/schema/mysql-schema.sql).
Cari `CREATE TABLE \`nama_tabel\`` di file itu. Contoh untuk Master Wilayah:

```sql
CREATE TABLE `ref_provinsi` (
  `id` char(2) COLLATE utf8_unicode_ci NOT NULL,
  `nama` varchar(255) COLLATE utf8_unicode_ci NOT NULL,
  `kode_provinsi` varchar(50) COLLATE utf8_unicode_ci NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL,
  `deleted_at` datetime NOT NULL,
  `status` int(11) NOT NULL DEFAULT '1',
  `id_user` int(11) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_unicode_ci;
```

Kalau tabelnya tidak ada di file itu, berarti sudah dipindah ke migration: cari
`create_<nama_tabel>_table` di `backend/database/migrations`. Daftar tabel yang sudah
dipindah tercatat di baris-baris awal `mysql-schema.sql`.

## Bekal dari pondasi backend

Master Data Bed di Rewrite mencakup Gedung, Lantai, Bangsal, Kamar, Kelas, dan Bed.
Untuk pengembangan bagian ini, rujuk implementasi Rewrite beserta `BedTest.php`.
Contoh Master Kamar dari MR !5 di repo pondasi memiliki model dan migration yang
bertumpang tindih dengan implementasi tersebut.

Pakai yang sudah ada, jangan menulis ulang.

| Kebutuhan | Pakai | Contoh |
| --- | --- | --- |
| Hak akses menu | middleware `menu:<link_modul>` | `Route::middleware('menu:masterdata/kamar/')->group(...)` |
| Daftar + paginasi, sort, search, filter | turunan `App\Http\Requests\ListRequest` | `RoomResource::collection($request->paginate(Room::query()))` |
| Validasi relasi dan keunikan | `App\Rules\SimrsRule` | `SimrsRule::exists(Ward::class)`, `SimrsRule::unique(Room::class, 'kode')->ignore($room)` |
| Soft delete SIMRS | trait `HasDeletedMarker` + `MarksDeletedRows` | `$room->delete()`; `forceDelete()` dilarang |
| Kolom `id_user`, `updated_at` | trait `TracksEditor` | terisi otomatis dari user yang login |
| Aturan bisnis yang dilanggar | `BusinessRuleException` | jadi respons 422 dengan pesannya |
| Login di test fitur | `Tests\Support\Auth::signIn()` | `Auth::signIn($user, menus: ['masterdata/kamar/'])` |

Parameter daftar sama di semua endpoint: `page`, `per_page` (default 15, maksimal 100),
`sort`, `direction` (`asc`/`desc`), `search`, dan filter datar seperti `ward_id`.
Respons memakai format paginasi Laravel (`data`, `meta`, `links`), sesuai `useCrudResource` di frontend.

## Test dan pengecekan kualitas

```bash
cd backend && composer check            # Pint + Larastan + Pest
cd frontend && npx vitest run           # unit test
cd frontend && npx oxlint . && npx eslint .
```

Sebelum MR, jalankan test backend sekali lagi di MySQL 5.7 dengan database terpisah
(isinya dihapus oleh test):

```bash
docker compose exec mysql mysql -uroot -psecret -e "CREATE DATABASE IF NOT EXISTS big_simrs_test"
docker compose exec -e DB_CONNECTION=mysql -e DB_DATABASE=big_simrs_test backend php artisan test
```

GitLab CI (`.gitlab-ci.yml`) menjalankan semua pengecekan di setiap merge request. Job
backend wajib hijau. Job lint dan test frontend masih boleh gagal sampai error lama dibereskan.

## Aturan yang paling sering terlewat

- Struktur tabel SIMRS tidak boleh diubah. Migration tabel SIMRS adalah salinan persis dari dump.
- Tidak ada hapus permanen. Sebagian foreign key memakai `ON DELETE CASCADE`.
- Tidak ada Policy atau `authorize()` yang selalu `return true`.
- Setiap endpoint di `api/v1` wajib di dalam `auth:sanctum` dan memakai `menu:<link_modul>`; ada test yang menjaganya.
- Jangan commit `.env`, `vendor/`, `node_modules/`, atau file asisten AI.

## Masalah umum

| Gejala | Penyebab dan solusi |
| --- | --- |
| `port is already allocated` | Port 3307/8000/5173 dipakai program lain. Matikan programnya, atau ganti port di `.env` root repo. |
| Backend terus restart | Lihat `docker compose logs backend`. Biasanya `composer install` gagal karena internet, atau `.env` rusak. |
| Login selalu gagal | Database belum berisi user. Restore backup SIMRS (lihat "Mengisi data"). |
| `mysql: command not found` saat `php artisan migrate` di laptop | Tambahkan folder `bin` MySQL ke PATH, atau jalankan lewat Docker. |
| Frontend tidak bisa memanggil API (CORS) | Akses frontend lewat `localhost:5173` atau `127.0.0.1:5173`. Port lain harus ditambahkan di `CORS_ALLOWED_ORIGINS`. |
