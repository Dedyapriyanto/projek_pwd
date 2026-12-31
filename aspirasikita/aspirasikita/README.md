# AspirasiKita

AspirasiKita adalah sistem informasi berbasis web yang digunakan untuk menampung, mengelola, dan memantau aspirasi serta pengaduan mahasiswa terhadap berbagai permasalahan di lingkungan kampus. Melalui sistem ini, mahasiswa dapat menyampaikan aspirasi secara online, memantau status laporan, dan memberikan dukungan terhadap aspirasi lainnya. Pihak kampus dapat mengelola, menindaklanjuti, serta memberikan solusi secara transparan dan terstruktur.

## Fitur

- Pendaftaran dan login (email atau NIM/NIP) dengan token JWT
- CRUD aspirasi: buat, lihat, ubah, hapus (pemilik hanya selama status `diajukan`)
- Aspirasi anonim: nama pelapor disembunyikan pada daftar, detail, dan log aktivitas
- Status aspirasi (`diajukan`, `diproses`, `selesai`, `ditolak`) beserta riwayat perubahan
- Tanggapan, dukungan (toggle), dan lampiran berkas (JPG, PNG, PDF)
- Peran `mahasiswa`, `petugas`, dan `admin`
- Panel admin: kelola pengguna dan peran, log aktivitas, serta CRUD kategori

## Stack

- **Backend:** PHP 8.4.1 atau lebih baru, Laravel 13 (REST API), JWT (`firebase/php-jwt`)
- **Frontend:** Next.js 16 (App Router), React 19, Tailwind CSS v4, TypeScript
- **Basis data:** SQLite (pengembangan lokal) atau Supabase/PostgreSQL (penerapan), skema pada `backend/database/migrations`

## Struktur

```
backend/    app/{Auth,Models,Support,Services,Http/Controllers/Api}, database/{migrations,seeders}, docs/API.md, routes/api.php
frontend/   src/{app/(auth), app/(app), app/api/{auth,proxy}, components, lib, proxy.ts}
```

## Prasyarat

- PHP 8.4.1+ dengan ekstensi `openssl`, `mbstring`, `fileinfo`, `pdo_sqlite`, `sqlite3`, `zip`, `curl` (tambahkan `pdo_mysql` bila memakai MySQL)
- Composer
- Node.js dan npm

## Menjalankan (Windows/PowerShell)

### 1. Backend (port 8000)

```powershell
cd backend
composer install
copy .env.example .env
php artisan key:generate
php artisan migrate --seed
php artisan serve
```

Bawaan `.env.example` memakai SQLite (`DB_CONNECTION=sqlite`). Bila file `database/database.sqlite` belum ada, buat file kosong dengan nama itu sebelum `migrate`.

### 2. Frontend (port 3000)

Buat file `frontend/.env.local` berisi:

```
API_URL=http://127.0.0.1:8000/api
```

Lalu jalankan di terminal lain:

```powershell
cd frontend
npm install
npm run dev
```

Buka `http://localhost:3000`.

Pengguna Linux/macOS dapat memakai target `make` yang tersedia di repositori, misalnya `make migrate && make api` dan `make web`.

## Akun uji

| Peran | Email | Kata sandi |
|---|---|---|
| Admin | `admin@kampus.ac.id` | `Admin123!` |

Akun mahasiswa dibuat lewat halaman **Daftar**. Peran baru (petugas atau admin) hanya dapat diberikan oleh admin. Ganti kata sandi akun bawaan sebelum dipakai di lingkungan produksi.

## Cara kerja otentikasi

Token JWT disimpan di cookie httpOnly oleh Next.js (`app/api/auth`) dan diteruskan ke Laravel lewat `app/api/proxy`.

## Dokumentasi API

Seluruh endpoint, contoh permintaan dan respons, kode status, dan aturan bisnis ada di [`backend/docs/API.md`](backend/docs/API.md).

## Catatan keamanan

Matikan `APP_DEBUG` (`APP_DEBUG=false`) di lingkungan produksi agar jejak kesalahan tidak tampil pada respons API.
