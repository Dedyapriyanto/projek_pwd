"use client";
import { useEffect, useState } from "react";
import Link from "next/link";
import { api } from "@/lib/api";
import type { LogRow, Page } from "@/lib/types";
import StatusBadge from "@/components/StatusBadge";

export default function ActivityPage() {
  const [rows, setRows] = useState<LogRow[]>([]);
  const [page, setPage] = useState(1);
  const [last, setLast] = useState(1);
  const [err, setErr] = useState("");

  useEffect(() => {
    api<Page<LogRow>>(`admin/activity?page=${page}`)
      .then((r) => { setRows(r.data); setLast(r.last_page); setErr(""); })
      .catch((x) => setErr((x as Error).message));
  }, [page]);

  return (
    <div className="space-y-4">
      <h1 className="text-2xl font-bold">Log Aktivitas</h1>
      {err && <p className="text-sm text-red-600">{err}</p>}
      <ul className="space-y-2">
        {rows.map((l) => (
          <li key={l.id_riwayat} className="rounded-2xl bg-white p-4 text-sm shadow-sm">
            <p className="text-xs text-slate-500">{new Date(l.waktu).toLocaleString("id-ID")} · {l.pelaku} ({l.role})</p>
            <Link href={`/aspirasi/${l.id_pengaduan}`} className="font-medium hover:text-indigo-700">{l.kode_tiket} · {l.judul}</Link>
            <p className="mt-1 flex items-center gap-2">
              {l.status_lama ? <><StatusBadge status={l.status_lama} /> →</> : <span className="text-slate-500">Dibuat →</span>}
              <StatusBadge status={l.status_baru} />
            </p>
          </li>
        ))}
        {!rows.length && !err && <p className="text-slate-500">Belum ada aktivitas.</p>}
      </ul>
      <div className="flex items-center justify-between text-sm">
        <button disabled={page <= 1} onClick={() => setPage(page - 1)} className="rounded-lg border px-3 py-1.5 disabled:opacity-40">← Sebelumnya</button>
        <span>Halaman {page} dari {last}</span>
        <button disabled={page >= last} onClick={() => setPage(page + 1)} className="rounded-lg border px-3 py-1.5 disabled:opacity-40">Berikutnya →</button>
      </div>
    </div>
  );
}