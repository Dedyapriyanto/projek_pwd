"use client";
import { useEffect, useState } from "react";
import { api } from "@/lib/api";
import type { Meta, User } from "@/lib/types";

type Profile = {
  user: User & { id_prodi: number | null; created_at: string };
  statistik: { aspirasi: number; selesai: number; dukungan: number };
};

const input = "w-full rounded-lg border border-slate-300 px-3 py-2";
const Note = ({ text }: { text: string }) =>
  text ? <p className={`text-sm ${text.includes("berhasil") ? "text-green-600" : "text-red-600"}`}>{text}</p> : null;

export default function ProfilePage() {
  const [p, setP] = useState<Profile | null>(null);
  const [meta, setMeta] = useState<Meta | null>(null);
  const [msg, setMsg] = useState("");
  const [pwMsg, setPwMsg] = useState("");

  useEffect(() => {
    api<Profile>("auth/profile").then(setP);
    api<Meta>("meta").then(setMeta);
  }, []);

  async function simpan(e: React.FormEvent<HTMLFormElement>) {
    e.preventDefault(); setMsg("");
    const f = new FormData(e.currentTarget);
    try {
      await api("auth/profile", { method: "PATCH", body: {
        nama: f.get("nama"), email: f.get("email"), id_prodi: f.get("id_prodi") ? Number(f.get("id_prodi")) : null,
      } });
      setMsg("Profil berhasil disimpan.");
    } catch (x) { setMsg((x as Error).message); }
  }

  async function ganti(e: React.FormEvent<HTMLFormElement>) {
    e.preventDefault(); setPwMsg("");
    const form = e.currentTarget;
    const f = new FormData(form);
    if (f.get("password_baru") !== f.get("konfirmasi")) { setPwMsg("Konfirmasi kata sandi tidak cocok."); return; }
    try {
      await api("auth/password", { method: "PATCH", body: { password_lama: f.get("password_lama"), password_baru: f.get("password_baru") } });
      setPwMsg("Kata sandi berhasil diubah."); form.reset();
    } catch (x) { setPwMsg((x as Error).message); }
  }

  if (!p) return <p>Memuat…</p>;
  const { user, statistik } = p;
  return (
    <div className="space-y-5">
      <h1 className="text-2xl font-bold">Profil Saya</h1>

      <div className="grid grid-cols-3 gap-3 text-center">
        {[["Aspirasi", statistik.aspirasi], ["Selesai", statistik.selesai], ["Dukungan", statistik.dukungan]].map(([l, v]) => (
          <div key={l} className="rounded-2xl bg-white p-4 shadow-sm">
            <p className="text-2xl font-bold text-indigo-700">{v}</p><p className="text-xs text-slate-500">{l}</p>
          </div>
        ))}
      </div>

      <form onSubmit={simpan} className="space-y-3 rounded-2xl bg-white p-6 shadow">
        <h2 className="font-semibold">Data Akun</h2>
        <p className="text-sm text-slate-500">{user.nim_nip} · <span className="capitalize">{user.role}</span></p>
        <input name="nama" defaultValue={user.nama} required placeholder="Nama lengkap" className={input} />
        <input name="email" type="email" defaultValue={user.email} required placeholder="Email" className={input} />
        <select name="id_prodi" defaultValue={user.id_prodi ?? ""} className={input}>
          <option value="">Program studi (opsional)</option>
          {meta?.prodi.map((x) => <option key={x.id_prodi} value={x.id_prodi}>{x.nama_prodi}</option>)}
        </select>
        <Note text={msg} />
        <button className="rounded-lg bg-indigo-600 px-5 py-2 font-medium text-white">Simpan</button>
      </form>

      <form onSubmit={ganti} className="space-y-3 rounded-2xl bg-white p-6 shadow">
        <h2 className="font-semibold">Ganti Kata Sandi</h2>
        <input name="password_lama" type="password" required placeholder="Kata sandi lama" className={input} />
        <input name="password_baru" type="password" required minLength={8} placeholder="Kata sandi baru (min. 8 karakter)" className={input} />
        <input name="konfirmasi" type="password" required minLength={8} placeholder="Ulangi kata sandi baru" className={input} />
        <Note text={pwMsg} />
        <button className="rounded-lg bg-indigo-600 px-5 py-2 font-medium text-white">Ubah Kata Sandi</button>
      </form>
    </div>
  );
}