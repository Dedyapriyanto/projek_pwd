# AspirasiKita
AspirasiKita adalah sistem informasi berbasis web yang digunakan untuk menampung, mengelola, dan memantau aspirasi serta pengaduan mahasiswa terhadap berbagai permasalahan di lingkungan kampus. Melalui sistem ini, mahasiswa dapat menyampaikan aspirasi secara online, memantau status laporan, dan memberikan dukungan terhadap aspirasi lainnya. Pihak kampus dapat mengelola, menindaklanjuti, serta memberikan solusi secara transparan dan terstruktur.

## Stack
- **Backend:** PHP 8.3, Laravel 13 (REST API), JWT (`firebase/php-jwt`)
- **Frontend:** Next.js 16 (App Router), React 19, Tailwind CSS v4, TypeScript
- **Basis Data:** Supabase (PostgreSQL) — skema sesuai ERD (`backend/database/migrations`)

## Struktur
```
backend/    app/{Auth,Models,Support,Services,Http/Controllers/Api}, database/{migrations,seeders}, docs/API.md, routes/api.php
frontend/   src/{app/(auth), app/(app), app/api/{auth,proxy}, components, lib, proxy.ts}
```

## Menjalankan
1. Backend: ikuti `backend/SETUP_LARAVEL.md`, lalu `make migrate && make api` (port 8000).
2. Frontend: `cp frontend/.env.example frontend/.env.local`, lalu `make install`/`make web` (port 3000).

Token JWT disimpan di cookie httpOnly oleh Next.js (`app/api/auth`) dan diteruskan ke Laravel lewat `app/api/proxy`.
