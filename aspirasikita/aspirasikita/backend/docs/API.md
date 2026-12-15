# API AspirasiKita (prefix `/api`)
Header: `Authorization: Bearer <JWT>` + `Accept: application/json`

| Method | Endpoint | Auth | Keterangan |
|---|---|---|---|
| POST | /auth/register | - | nama, nim_nip, email, password, id_prodi? → {user, token} |
| POST | /auth/login | - | login (email/NIM), password → {user, token} |
| GET | /auth/me | ✓ | Profil pengguna |
| GET | /meta | ✓ | Daftar kategori & prodi |
| GET | /pengaduan?status=&mine=1 | ✓ | Daftar aspirasi (paginasi), pelapor anonim disembunyikan |
| POST | /pengaduan | ✓ | judul, isi, id_kategori, lokasi?, is_anonim? |
| GET | /pengaduan/{id} | ✓ | Detail + tanggapan + riwayat status |
| POST | /pengaduan/{id}/tanggapan | ✓ | isi |
| PATCH | /pengaduan/{id}/status | petugas/admin | status: diajukan/diproses/selesai/ditolak |
| POST | /pengaduan/{id}/dukung | ✓ | Toggle dukungan |
