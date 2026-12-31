# Dokumentasi API AspirasiKita

AspirasiKita adalah sistem informasi berbasis web untuk menampung, mengelola, dan memantau aspirasi serta pengaduan mahasiswa. Dokumen ini menjelaskan seluruh endpoint REST API (Laravel 13, PHP 8.4) beserta contoh permintaan, contoh respons, dan kode status HTTP yang digunakan.

## 1. Informasi Umum

| Item | Nilai |
|---|---|
| Base URL (lokal) | `http://127.0.0.1:8000/api` |
| Format data | JSON (kecuali unggah lampiran: `multipart/form-data`, dan unduh lampiran: berkas biner) |
| Autentikasi | Bearer token JWT (algoritma HS256, masa berlaku 8 jam) |
| Basis data | SQLite (pengembangan lokal); Supabase (PostgreSQL) pada penerapan |

### Header

```http
Accept: application/json
Content-Type: application/json
Authorization: Bearer <token>
```

`Accept: application/json` wajib dikirim agar kesalahan dikembalikan sebagai JSON, bukan halaman HTML. Header `Authorization` dikirim pada semua endpoint kecuali yang bertanda **publik**. Token didapat dari `POST /auth/login` atau `POST /auth/register`.

### Peran pengguna

| Peran | Hak akses |
|---|---|
| `mahasiswa` | Membuat aspirasi; mengubah dan menghapus aspirasi miliknya selama berstatus `diajukan`; menanggapi; memberi dukungan; mengelola profilnya |
| `petugas` | Semua hak mahasiswa, ditambah mengubah status aspirasi, serta mengubah, menghapus, dan melampirkan berkas pada aspirasi mana pun |
| `admin` | Semua hak petugas, ditambah mengelola pengguna, mengelola kategori, dan melihat log aktivitas |

### Paginasi

Endpoint daftar memakai paginasi Laravel. Parameter `page` memilih halaman. Respons berisi `current_page`, `data`, `last_page`, `per_page`, `total`, serta tautan `first_page_url`, `next_page_url`, dan seterusnya. Jumlah item per halaman adalah 20 (30 untuk log aktivitas).

### Format kesalahan

Kesalahan umum:

```json
{ "message": "Penjelasan singkat kesalahan." }
```

Kesalahan validasi (422):

```json
{
  "message": "The judul field is required.",
  "errors": { "judul": ["The judul field is required."] }
}
```

> Catatan: contoh respons disederhanakan. Saat `APP_DEBUG=true` (mode pengembangan), Laravel menambahkan field `exception`, `file`, `line`, dan `trace` pada respons kesalahan. Matikan `APP_DEBUG` di lingkungan produksi.

## 2. Ringkasan Endpoint

| Method | Endpoint | Akses | Fungsi |
|---|---|---|---|
| POST | `/auth/register` | Publik | Mendaftar akun mahasiswa |
| POST | `/auth/login` | Publik | Masuk, mendapat token |
| GET | `/prodi` | Publik | Daftar program studi |
| GET | `/auth/me` | Login | Data akun yang sedang masuk |
| GET | `/auth/profile` | Login | Profil dan statistik |
| PATCH | `/auth/profile` | Login | Ubah nama, email, program studi |
| PATCH | `/auth/password` | Login | Ganti kata sandi |
| GET | `/meta` | Login | Daftar kategori dan program studi |
| GET | `/pengaduan` | Login | Daftar aspirasi (read, paginasi) |
| POST | `/pengaduan` | Login | Membuat aspirasi (create) |
| GET | `/pengaduan/{id}` | Login | Detail aspirasi (read) |
| PATCH | `/pengaduan/{id}` | Pemilik, petugas, admin | Mengubah aspirasi (update) |
| DELETE | `/pengaduan/{id}` | Pemilik, petugas, admin | Menghapus aspirasi (delete) |
| PATCH | `/pengaduan/{id}/status` | Petugas, admin | Mengubah status aspirasi |
| POST | `/pengaduan/{id}/tanggapan` | Login | Menambah tanggapan |
| POST | `/pengaduan/{id}/dukung` | Login | Memberi atau membatalkan dukungan |
| POST | `/pengaduan/{id}/lampiran` | Pemilik, petugas, admin | Mengunggah lampiran |
| GET | `/lampiran/{id}` | Login | Mengunduh atau menampilkan lampiran |
| GET | `/admin/users` | Admin | Daftar pengguna |
| PATCH | `/admin/users/{id}/role` | Admin | Mengubah peran pengguna |
| GET | `/admin/activity` | Admin | Log perubahan status |
| GET | `/admin/kategori` | Admin | Daftar kategori beserta unit |
| POST | `/admin/kategori` | Admin | Membuat kategori (create) |
| PATCH | `/admin/kategori/{id}` | Admin | Mengubah kategori (update) |
| DELETE | `/admin/kategori/{id}` | Admin | Menghapus kategori (delete) |

## 3. Autentikasi dan Akun

### 3.1 Daftar akun

`POST /auth/register` (publik)

```http
POST /api/auth/register
Content-Type: application/json
Accept: application/json

{
  "nama": "Fulan",
  "nim_nip": "1900021222",
  "email": "fulan@kampus.ac.id",
  "password": "Mahasiswa123",
  "id_prodi": 1
}
```

| Field | Aturan |
|---|---|
| `nama` | wajib, teks, maks. 120 karakter |
| `nim_nip` | wajib, unik |
| `email` | wajib, format email, unik |
| `password` | wajib, minimal 8 karakter |
| `id_prodi` | opsional, harus ada di tabel `prodi` |

Peran akun baru selalu `mahasiswa` dan tidak dapat ditentukan dari permintaan.

**201 Created**

```json
{
  "user": {
    "nama": "Fulan",
    "nim_nip": "1900021222",
    "email": "fulan@kampus.ac.id",
    "id_prodi": 1,
    "role": "mahasiswa",
    "id_pengguna": 3
  },
  "token": "eyJ0eXAiOiJKV1QiLCJhbGciOiJIUzI1NiJ9..."
}
```

**422 Unprocessable Content**: validasi gagal, misalnya email sudah dipakai.

```json
{
  "message": "The email has already been taken.",
  "errors": { "email": ["The email has already been taken."] }
}
```

### 3.2 Masuk

`POST /auth/login` (publik)

```http
POST /api/auth/login

{ "login": "admin@kampus.ac.id", "password": "Admin123!" }
```

`login` dapat berisi email atau NIM/NIP.

**200 OK**

```json
{
  "user": {
    "id_pengguna": 1,
    "nama": "Admin Kampus",
    "nim_nip": "ADMIN001",
    "email": "admin@kampus.ac.id",
    "role": "admin",
    "id_prodi": null,
    "id_unit": 1,
    "created_at": "2026-12-07 09:41:04"
  },
  "token": "eyJ0eXAiOiJKV1QiLCJhbGciOiJIUzI1NiJ9..."
}
```

**401 Unauthorized**

```json
{ "message": "Email/NIM atau kata sandi salah." }
```

**422**: field `login` atau `password` kosong.

Isi token (payload JWT): `iss` (URL aplikasi), `sub` (id pengguna), `role`, `iat` (waktu terbit), dan `exp` (kedaluwarsa, 28800 detik setelah terbit).

### 3.3 Data akun saat ini

`GET /auth/me`

**200 OK**: objek pengguna seperti pada respons login.

**401 Unauthorized**: token tidak ada, tidak valid, atau kedaluwarsa.

```json
{ "message": "Unauthenticated." }
```

### 3.4 Profil dan statistik

`GET /auth/profile`

**200 OK**

```json
{
  "user": { "id_pengguna": 3, "nama": "Fulan", "email": "fulan@kampus.ac.id", "role": "mahasiswa", "id_prodi": 1 },
  "statistik": { "aspirasi": 2, "selesai": 1, "dukungan": 5 }
}
```

### 3.5 Ubah profil

`PATCH /auth/profile`

```http
PATCH /api/auth/profile

{ "nama": "Fulan Baru", "email": "fulan.baru@kampus.ac.id", "id_prodi": 2 }
```

| Field | Aturan |
|---|---|
| `nama` | wajib, maks. 120 karakter |
| `email` | wajib, format email, unik (milik sendiri diabaikan) |
| `id_prodi` | opsional (`null` untuk mengosongkan), harus ada di tabel `prodi` |

**200 OK**: objek pengguna yang sudah diperbarui. **422**: validasi gagal.

### 3.6 Ganti kata sandi

`PATCH /auth/password`

```http
PATCH /api/auth/password

{ "password_lama": "Mahasiswa123", "password_baru": "KataSandiBaru456" }
```

**200 OK**: `{ "ok": true }`

**422**: kata sandi lama salah atau kata sandi baru kurang dari 8 karakter.

```json
{ "message": "Kata sandi lama salah." }
```

### 3.7 Daftar program studi (publik)

`GET /prodi`

**200 OK**

```json
[
  { "id_prodi": 9, "nama_prodi": "Farmasi", "fakultas": "Farmasi" },
  { "id_prodi": 1, "nama_prodi": "Informatika", "fakultas": "Teknik" }
]
```

### 3.8 Kategori dan program studi

`GET /meta`

**200 OK**

```json
{
  "kategori": [
    { "id_kategori": 1, "nama_kategori": "Fasilitas & Infrastruktur", "id_unit": 1 },
    { "id_kategori": 2, "nama_kategori": "Akademik & Perkuliahan", "id_unit": 2 }
  ],
  "prodi": [ { "id_prodi": 1, "nama_prodi": "Informatika", "fakultas": "Teknik" } ]
}
```

## 4. Aspirasi (Pengaduan): CRUD

Status aspirasi: `diajukan` (awal), `diproses`, `selesai`, `ditolak`. Kode tiket dibuat otomatis dengan format `ASP-yymmdd-XXXXX`.

### 4.1 Read: daftar aspirasi

`GET /pengaduan`

| Query | Keterangan |
|---|---|
| `status` | opsional: `diajukan`, `diproses`, `selesai`, `ditolak` |
| `mine` | opsional: `1` hanya aspirasi milik sendiri |
| `page` | nomor halaman, bawaan 1 |

```http
GET /api/pengaduan?status=diajukan&mine=1&page=1
```

**200 OK**

```json
{
  "current_page": 1,
  "data": [
    {
      "id_pengaduan": 4,
      "id_kategori": 1,
      "kode_tiket": "ASP-261215-LPKSR",
      "judul": "Parkiran penuh",
      "isi": "Lahan parkir tidak cukup pada jam kuliah pagi.",
      "lokasi": "Gedung A",
      "status": "diajukan",
      "created_at": "2026-12-15 13:00:34",
      "nama_kategori": "Fasilitas & Infrastruktur",
      "pelapor": null,
      "total_dukungan": 3
    }
  ],
  "last_page": 1,
  "per_page": 20,
  "total": 1
}
```

`pelapor` bernilai `null` apabila aspirasi dikirim secara anonim.

**401**: tidak login.

### 4.2 Create: buat aspirasi

`POST /pengaduan`

```http
POST /api/pengaduan

{
  "judul": "Lift rusak",
  "isi": "Lift gedung B sering berhenti di lantai 2.",
  "id_kategori": 1,
  "lokasi": "Gedung B",
  "is_anonim": false
}
```

| Field | Aturan |
|---|---|
| `judul` | wajib, maks. 200 karakter |
| `isi` | wajib |
| `id_kategori` | wajib, harus ada di tabel `kategori` |
| `lokasi` | opsional, maks. 200 karakter |
| `is_anonim` | opsional, boolean |

**201 Created**

```json
{ "id_pengaduan": 8 }
```

**200 OK** dengan `{ "id_pengaduan": 8, "duplikat": true }`: pengguna yang sama mengirim judul dan isi yang persis sama dalam 30 detik terakhir. Server mengembalikan aspirasi yang sudah ada dan tidak membuat data baru (pencegah kirim ganda).

**422**: validasi gagal.

### 4.3 Read: detail aspirasi

`GET /pengaduan/{id}`

**200 OK**

```json
{
  "id_pengaduan": 8,
  "id_kategori": 1,
  "kode_tiket": "ASP-261215-AB12C",
  "judul": "Lift rusak",
  "isi": "Lift gedung B sering berhenti di lantai 2.",
  "lokasi": "Gedung B",
  "status": "diproses",
  "created_at": "2026-12-15 13:10:00",
  "nama_kategori": "Fasilitas & Infrastruktur",
  "pelapor": "Fulan",
  "total_dukungan": 2,
  "sudah_dukung": true,
  "milik_saya": true,
  "tanggapan": [
    { "isi": "Sedang kami tindaklanjuti.", "created_at": "2026-12-15 14:00:00", "nama": "Admin Kampus", "role": "admin" }
  ],
  "riwayat": [
    { "status_lama": null, "status_baru": "diajukan", "waktu": "2026-12-15 13:10:00" },
    { "status_lama": "diajukan", "status_baru": "diproses", "waktu": "2026-12-15 13:45:00" }
  ],
  "lampiran": [
    { "id_lampiran": 1, "nama_file": "foto-lift.jpg", "tipe_file": "image/jpeg" }
  ]
}
```

**404 Not Found**

```json
{ "message": "Aspirasi tidak ditemukan." }
```

### 4.4 Update: ubah aspirasi

`PATCH /pengaduan/{id}`

```http
PATCH /api/pengaduan/8

{ "judul": "Lift gedung B rusak", "lokasi": "Gedung B lantai 2" }
```

Semua field opsional (`judul`, `isi`, `lokasi`, `id_kategori`); hanya field yang dikirim yang diubah. Aturan nilainya sama dengan pembuatan aspirasi.

**200 OK**: `{ "ok": true }`

| Kode | Penyebab | Contoh pesan |
|---|---|---|
| 403 | Bukan pemilik dan bukan petugas/admin | `Bukan aspirasi Anda.` |
| 404 | Aspirasi tidak ada | `Aspirasi tidak ditemukan.` |
| 409 | Pemilik mengubah aspirasi yang statusnya bukan `diajukan` | `Aspirasi yang sudah diproses tidak dapat diubah atau dihapus.` |
| 422 | Validasi gagal | |

Petugas dan admin dapat mengubah aspirasi pada status apa pun.

### 4.5 Delete: hapus aspirasi

`DELETE /pengaduan/{id}`

```http
DELETE /api/pengaduan/8
```

**204 No Content**: berhasil, tanpa isi respons. Tanggapan, riwayat status, dukungan, dan lampiran (termasuk berkasnya) ikut terhapus.

Kode 403, 404, dan 409 berlaku sama seperti pada pembaruan aspirasi.

## 5. Interaksi pada Aspirasi

### 5.1 Ubah status

`PATCH /pengaduan/{id}/status` (petugas dan admin)

```http
PATCH /api/pengaduan/8/status

{ "status": "diproses" }
```

Nilai `status`: `diajukan`, `diproses`, `selesai`, `ditolak`.

**200 OK**: `{ "status": "diproses" }`. Perubahan dicatat pada riwayat status.

**403**: `{ "message": "Hanya petugas/admin." }`. **404**: aspirasi tidak ada. **422**: nilai status tidak valid.

### 5.2 Tambah tanggapan

`POST /pengaduan/{id}/tanggapan`

```http
POST /api/pengaduan/8/tanggapan

{ "isi": "Terima kasih, laporan sedang kami proses." }
```

**201 Created**: `{ "ok": true }`. **404**: aspirasi tidak ada. **422**: `isi` kosong.

### 5.3 Beri atau batalkan dukungan

`POST /pengaduan/{id}/dukung`

Tanpa isi permintaan. Memanggil endpoint ini mengubah keadaan dukungan (toggle).

**200 OK**: `{ "didukung": true }` jika dukungan ditambahkan, atau `{ "didukung": false }` jika dibatalkan.

**404**: aspirasi tidak ada (`Aspirasi tidak ditemukan.`).

## 6. Lampiran

### 6.1 Unggah lampiran

`POST /pengaduan/{id}/lampiran` (pemilik, petugas, admin)

```http
POST /api/pengaduan/8/lampiran
Content-Type: multipart/form-data

files[]: <berkas 1>
files[]: <berkas 2>
```

| Aturan | Nilai |
|---|---|
| Tipe berkas | JPG, JPEG, PNG, PDF |
| Ukuran per berkas | maks. 2 MB |
| Jumlah per unggahan | maks. 5 berkas |
| Total per aspirasi | maks. 10 lampiran |

**201 Created**: `{ "ok": true }`

**403**: bukan aspirasi milik sendiri. **404**: aspirasi tidak ada. **422**: tipe, ukuran, atau jumlah berkas tidak sesuai.

Berkas disimpan di penyimpanan privat server (tidak dapat diakses langsung lewat URL publik).

### 6.2 Unduh atau tampilkan lampiran

`GET /lampiran/{id}`

**200 OK**: isi berkas dengan `Content-Type` sesuai jenis berkas (misalnya `image/jpeg` atau `application/pdf`). **404**: lampiran tidak ditemukan.

## 7. Administrasi (khusus admin)

Semua endpoint pada bagian ini menjawab **403** dengan pesan `Hanya admin.` bila diakses oleh peran lain.

### 7.1 Daftar pengguna

`GET /admin/users`

| Query | Keterangan |
|---|---|
| `q` | opsional: pencarian pada nama, email, atau NIM/NIP |
| `page` | nomor halaman |

**200 OK**

```json
{
  "current_page": 1,
  "data": [
    {
      "id_pengguna": 2,
      "nama": "doni",
      "nim_nip": "2400018221",
      "email": "2400018221@webmail.uad.ac.id",
      "role": "mahasiswa",
      "created_at": "2026-12-09 15:50:20",
      "nama_prodi": "Informatika",
      "total_aspirasi": 0
    }
  ],
  "last_page": 1,
  "per_page": 20,
  "total": 2
}
```

### 7.2 Ubah peran pengguna

`PATCH /admin/users/{id}/role`

```http
PATCH /api/admin/users/2/role

{ "role": "petugas" }
```

Nilai `role`: `mahasiswa`, `petugas`, `admin`.

**200 OK**: `{ "role": "petugas" }`

**404**: pengguna tidak ada. **422**: peran tidak valid, atau admin mencoba mengubah peran akunnya sendiri (`Anda tidak dapat mengubah peran akun sendiri.`).

### 7.3 Log aktivitas

`GET /admin/activity?page=1`

**200 OK**: daftar perubahan status terbaru lebih dulu, 30 item per halaman.

```json
{
  "current_page": 1,
  "data": [
    {
      "id_riwayat": 5,
      "id_pengaduan": 8,
      "status_lama": "diajukan",
      "status_baru": "diproses",
      "waktu": "2026-12-15 13:45:00",
      "kode_tiket": "ASP-261215-AB12C",
      "judul": "Lift rusak",
      "pelaku": "Admin Kampus",
      "role": "admin"
    }
  ],
  "last_page": 1,
  "per_page": 30,
  "total": 5
}
```

Pada aspirasi anonim, entri yang dilakukan oleh pelapornya sendiri menampilkan `pelaku: "Anonim"` dan `role: null`.

### 7.4 Kategori: CRUD (khusus admin)

`GET /admin/kategori`

**200 OK**: array kategori beserta nama unit, diurutkan menurut nama kategori.

```json
[
  { "id_kategori": 1, "nama_kategori": "Fasilitas & Infrastruktur", "id_unit": 1, "nama_unit": "Biro Sarana Prasarana" }
]
```

`POST /admin/kategori`

```http
POST /api/admin/kategori

{ "nama_kategori": "Beasiswa", "id_unit": 3 }
```

| Field | Aturan |
|---|---|
| `nama_kategori` | wajib, teks, maks. 100 karakter, unik |
| `id_unit` | wajib, harus ada di tabel `unit_kerja` |

**201 Created**: `{ "id_kategori": 5 }`

`PATCH /admin/kategori/{id}`

```http
PATCH /api/admin/kategori/5

{ "nama_kategori": "Beasiswa dan Bantuan" }
```

Semua field opsional; hanya field yang dikirim yang diubah. Aturan nilainya sama dengan pembuatan kategori (nama yang sama dengan kategori itu sendiri tidak dianggap duplikat).

**200 OK**: `{ "message": "Kategori diperbarui" }`

`DELETE /admin/kategori/{id}`

**204 No Content**: berhasil, tanpa isi respons.

| Kode | Penyebab | Pesan |
|---|---|---|
| 403 | Bukan admin | `Hanya admin.` |
| 404 | Kategori tidak ada | `Kategori tidak ditemukan.` |
| 409 | Menghapus kategori yang masih dipakai aspirasi | `Kategori masih dipakai pengaduan, tidak bisa dihapus.` |
| 422 | Validasi gagal, misalnya nama kategori sudah ada atau `id_unit` tidak valid | |

## 8. Kode Status HTTP yang Digunakan

| Kode | Arti | Digunakan ketika |
|---|---|---|
| 200 OK | Permintaan berhasil | Read, update, login, toggle dukungan, kirim ganda terdeteksi |
| 201 Created | Data berhasil dibuat | Membuat aspirasi, mendaftar akun, tanggapan, lampiran, kategori |
| 204 No Content | Berhasil tanpa isi respons | Menghapus aspirasi, menghapus kategori |
| 401 Unauthorized | Identitas tidak valid | Token tidak ada, salah, atau kedaluwarsa; email atau kata sandi login salah |
| 403 Forbidden | Tidak berhak mengakses | Mengubah atau menghapus aspirasi orang lain; mengakses endpoint khusus admin atau petugas |
| 404 Not Found | Data tidak ditemukan | Aspirasi, pengguna, kategori, atau lampiran dengan ID tersebut tidak ada |
| 409 Conflict | Bentrok dengan keadaan data | Pemilik mengubah atau menghapus aspirasi yang sudah diproses; menghapus kategori yang masih dipakai |
| 422 Unprocessable Content | Validasi gagal | Field kosong, format salah, email atau NIM sudah dipakai, kata sandi lama salah |
| 405 Method Not Allowed | Metode tidak tersedia pada URL | Metode HTTP yang tidak terdaftar untuk endpoint tersebut |

## 9. Aturan Bisnis

1. Akun yang dibuat lewat pendaftaran selalu berperan `mahasiswa`. Hanya admin yang dapat mengubah peran.
2. Pemilik hanya boleh mengubah atau menghapus aspirasinya selama status masih `diajukan`. Petugas dan admin tidak dibatasi.
3. Aspirasi anonim menyembunyikan nama pelapor pada daftar, detail, dan log aktivitas.
4. Setiap pembuatan aspirasi dan perubahan status dicatat pada riwayat status beserta pelaku dan waktunya.
5. Satu pengguna hanya dapat memberi satu dukungan pada satu aspirasi. Memanggil endpoint dukungan lagi membatalkannya.
6. Admin tidak dapat mengubah peran akunnya sendiri.
7. Kategori yang masih dipakai oleh aspirasi tidak dapat dihapus (409).

## 10. Contoh Pemakaian di PowerShell

```powershell
$base = "http://127.0.0.1:8000/api"

# 1. Masuk dan ambil token
$login = Invoke-RestMethod -Method Post -Uri "$base/auth/login" `
  -ContentType "application/json" -Headers @{ Accept = "application/json" } `
  -Body '{"login":"admin@kampus.ac.id","password":"Admin123!"}'
$h = @{ Accept = "application/json"; Authorization = "Bearer $($login.token)" }

# 2. Create (201)
$r = Invoke-RestMethod -Method Post -Uri "$base/pengaduan" -Headers $h -ContentType "application/json" `
  -Body '{"judul":"Uji CRUD","isi":"Aspirasi uji","id_kategori":1}'

# 3. Read (200)
Invoke-RestMethod -Uri "$base/pengaduan/$($r.id_pengaduan)" -Headers $h

# 4. Update (200)
Invoke-RestMethod -Method Patch -Uri "$base/pengaduan/$($r.id_pengaduan)" -Headers $h `
  -ContentType "application/json" -Body '{"judul":"Uji CRUD (diubah)"}'

# 5. Delete (204)
(Invoke-WebRequest -Method Delete -Uri "$base/pengaduan/$($r.id_pengaduan)" -Headers $h -UseBasicParsing).StatusCode
```

## 11. Batasan yang Diketahui

- Tanggapan baru dapat dibuat dan dibaca, tetapi belum dapat diubah atau dihapus.
- Belum ada pembatasan jumlah permintaan (rate limiting) dan belum ada endpoint untuk menghapus pengguna.
