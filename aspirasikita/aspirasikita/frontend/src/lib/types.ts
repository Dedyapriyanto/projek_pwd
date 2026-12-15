export type User = { id_pengguna: number; nama: string; email: string; nim_nip: string; role: "mahasiswa" | "petugas" | "admin" };
export type Aspirasi = {
  id_pengaduan: number; kode_tiket: string; judul: string; isi: string; lokasi: string | null; status: string;
  created_at: string; nama_kategori: string; pelapor: string | null; total_dukungan: number;
};
export type Detail = Aspirasi & {
  sudah_dukung: boolean;
  tanggapan: { isi: string; created_at: string; nama: string; role: string }[];
  riwayat: { status_lama: string | null; status_baru: string; waktu: string }[];
  lampiran: { id_lampiran: number; nama_file: string; tipe_file: string }[];
  milik_saya: boolean;
};
export type Meta = { kategori: { id_kategori: number; nama_kategori: string }[]; prodi: { id_prodi: number; nama_prodi: string }[] };

export type Page<T> = { data: T[]; current_page: number; last_page: number; total: number };
export type UserRow = {
  id_pengguna: number; nama: string; nim_nip: string; email: string; role: User["role"];
  created_at: string; nama_prodi: string | null; total_aspirasi: number;
};
export type LogRow = {
  id_riwayat: number; id_pengaduan: number; status_lama: string | null; status_baru: string;
  waktu: string; kode_tiket: string; judul: string; pelaku: string; role: string;
};