"use client";
import { useCallback, useEffect, useState } from "react";
import Link from "next/link";
import { api } from "@/lib/api";
import type { Aspirasi } from "@/lib/types";
import StatusBadge from "@/components/StatusBadge";
import AspirasiForm from "@/components/AspirasiForm";

export default function Dashboard() {
  const [items, setItems] = useState<Aspirasi[]>([]);
  const [status, setStatus] = useState("");
  const [mine, setMine] = useState(false);
  const [open, setOpen] = useState(false);

  const load = useCallback(
    () => api<{ data: Aspirasi[] }>(`pengaduan?status=${status}&mine=${mine ? 1 : 0}`).then((r) => setItems(r.data)),
    [status, mine],
  );
  useEffect(() => { load(); }, [load]);
  async function dukung(id: number) { await api(`pengaduan/${id}/dukung`, { method: "POST" }); load(); }

  return (
    <div className="space-y-5">
      <div className="flex flex-wrap items-center justify-between gap-3">
        <h1 className="text-2xl font-bold">Aspirasi Mahasiswa</h1>
        <button onClick={() => setOpen(!open)} className="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-medium text-white">
          {open ? "Tutup" : "+ Aspirasi Baru"}
        </button>
      </div>
      {open && <AspirasiForm onDone={() => { setOpen(false); load(); }} />}
      <div className="flex gap-3 text-sm">
        <select value={status} onChange={(e) => setStatus(e.target.value)} className="rounded-lg border px-3 py-1.5">
          <option value="">Semua status</option>
          {["diajukan", "diproses", "selesai", "ditolak"].map((s) => <option key={s}>{s}</option>)}
        </select>
        <label className="flex items-center gap-2"><input type="checkbox" checked={mine} onChange={(e) => setMine(e.target.checked)} /> Aspirasi saya</label>
      </div>
      <ul className="space-y-3">
        {items.map((a) => (
          <li key={a.id_pengaduan} className="flex items-start justify-between gap-4 rounded-2xl bg-white p-4 shadow-sm">
            <div className="min-w-0">
              <p className="text-xs text-slate-500">{a.kode_tiket} · {a.nama_kategori} · {a.pelapor ?? "Anonim"}</p>
              <Link href={`/aspirasi/${a.id_pengaduan}`} className="block truncate text-lg font-semibold hover:text-indigo-700">{a.judul}</Link>
              <div className="mt-1"><StatusBadge status={a.status} /></div>
            </div>
            <button onClick={() => dukung(a.id_pengaduan)} className="shrink-0 rounded-lg border px-3 py-2 text-sm hover:bg-indigo-50">
              👍 {a.total_dukungan}
            </button>
          </li>
        ))}
        {!items.length && <p className="text-slate-500">Belum ada aspirasi.</p>}
      </ul>
    </div>
  );
}
