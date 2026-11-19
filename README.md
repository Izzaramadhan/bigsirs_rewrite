# BigSIRS

Sistem informasi rumah sakit BigSIRS dalam satu repo:

| Folder | Isi | Teknologi |
| --- | --- | --- |
| `backend/` | API `/api/v1` | Laravel 13, PHP 8.3, MySQL 5.7.44 |
| `frontend/` | Aplikasi web petugas | Vue 3, Vite, Pinia |

Database memakai struktur SIMRS lama apa adanya, supaya data SIMRS lama bisa dipindah
tanpa konversi. Aturannya ada di [`backend/README.md`](backend/README.md).

## Menjalankan di lokal

Prasyarat: PHP 8.3+, Composer, Node.js 20+, Docker Desktop, dan program `mysql` di PATH
(di Laragon ada di `C:\laragon\bin\mysql\...\bin`).

### 1. Database dan backend

```bash
cd backend
composer install
cp .env.example .env
php artisan key:generate
docker compose up -d     # MySQL 5.7.44 di port 3307
php artisan migrate      # memuat skema SIMRS, lalu menjalankan migration
php artisan serve        # http://127.0.0.1:8000
```

### 2. Frontend

```bash
cd frontend
npm ci
cp .env.example .env     # VITE_API_BASE_URL=http://127.0.0.1:8000/api/v1
npm run dev              # http://localhost:5173
```

## Test dan pengecekan kualitas

```bash
cd backend && composer check            # Pint, Larastan, Pest
cd frontend && npx vitest run           # unit test
cd frontend && npm run lint             # oxlint + eslint
```

## Status

Backend baru sudah punya login, sesi, dan pindah grup akses. Halaman frontend lain
(master data, logistik, pendaftaran, pemeriksaan, billing) masih memanggil endpoint
backend lama dan akan disambungkan ulang per fitur.
