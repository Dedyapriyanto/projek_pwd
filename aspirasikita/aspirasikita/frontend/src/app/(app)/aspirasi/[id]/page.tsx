"use client";
import { use, useCallback, useEffect, useState } from "react";
import { api } from "@/lib/api";
import type { Detail, User } from "@/lib/types";
import StatusBadge from "@/components/StatusBadge";
import Lampiran from "@/components/Lampiran";

export default function DetailPage({ params }: { params: Promise<{ id: string }> }) {
  const { id } = use(params);
  const [d, setD] = useState<Detail | null>(null);
  const [me, setMe] = useState<User | null>(null);
  const [msg, setMsg] = useState("");

  const load = useCallback(() => api<Detail>(`pengaduan/${id}`).then(setD), [id]);
  useEffect(() => { load(); api<User>("auth/me").then(setMe); }, [load]);

  async function kirim(e: React.FormEvent) {
    e.preventDefault();
    await api(`pengaduan/${id}/tanggapan`, { method: "POST", body: { isi: msg } });
    setMsg(""); load();
  }
  async function ubah(status: string) { await api(`pengaduan/${id}/status`, { method: "PATCH", body: { status } }); load(); }
  async function dukung() { await api(`pengaduan/${id}/dukung`, { method: "POST" }); load(); }

  if (!d) return <p>Memuat…</p>;
  const staff = me && ["admin", "petugas"].includes(me.role);
  return (
    <div className="space-y-5">
      <article className="space-y-3 rounded-2xl bg-white p-6 shadow">
        <p className="text-xs text-slate-500">{d.kode_tiket} · {d.nama_kategori} · {d.pelapor ?? "Anonim"} · {d.lokasi ?? "-"}</p>
        <h1 className="text-2xl font-bold">{d.judul}</h1>
        <StatusBadge status={d.status} />
        <p className="whitespace-pre-wrap">{d.isi}</p>
        <Lampiran idPengaduan={id} items={d.lampiran} canUpload={!!staff || d.milik_saya} onChange={load} />
        <div className="flex flex-wrap items-center gap-3">
          <button onClick={dukung} className={`rounded-lg border px-3 py-2 text-sm ${d.sudah_dukung ? "bg-indigo-600 text-white" : ""}`}>👍 {d.total_dukungan} dukungan</button>
          {staff && (
            <select value={d.status} onChange={(e) => ubah(e.target.value)} className="rounded-lg border px-3 py-2 text-sm">
              {["diajukan", "diproses", "selesai", "ditolak"].map((s) => <option key={s}>{s}</option>)}
            </select>
          )}
        </div>
      </article>
      <section className="rounded-2xl bg-white p-6 shadow">
        <h2 className="mb-2 font-semibold">Riwayat Status</h2>
        <ol className="space-y-1 text-sm">
          {d.riwayat.map((r, i) => <li key={i}>{new Date(r.waktu).toLocaleString("id-ID")} — {r.status_lama ?? "…"} → <b>{r.status_baru}</b></li>)}
        </ol>
      </section>
      <section className="space-y-3 rounded-2xl bg-white p-6 shadow">
        <h2 className="font-semibold">Tanggapan</h2>
        {d.tanggapan.map((t, i) => (
          <div key={i} className="rounded-lg bg-slate-50 p-3 text-sm">
            <p className="font-medium">{t.nama} {t.role !== "mahasiswa" && <span className="text-indigo-700">(pihak kampus)</span>}</p>
            <p>{t.isi}</p>
          </div>
        ))}
        <form onSubmit={kirim} className="flex gap-2">
          <input value={msg} onChange={(e) => setMsg(e.target.value)} required placeholder="Tulis tanggapan…" className="flex-1 rounded-lg border px-3 py-2" />
          <button className="rounded-lg bg-indigo-600 px-4 text-white">Kirim</button>
        </form>
      </section>
    </div>
  );
}
