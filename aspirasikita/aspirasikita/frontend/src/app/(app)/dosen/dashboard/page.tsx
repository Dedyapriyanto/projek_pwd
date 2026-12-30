
"use client";

import { useCallback, useEffect, useState } from "react";
import Link from "next/link";
import { api } from "@/lib/api";
import type { Aspirasi } from "@/lib/types";
import StatusBadge from "@/components/StatusBadge";

export default function DosenDashboard() {
  const [items, setItems] = useState<Aspirasi[]>([]);
  const [status, setStatus] = useState("");
  const [loading, setLoading] = useState(true);

  const load = useCallback(async () => {
    setLoading(true);

    try {
      const result = await api<{ data: Aspirasi[] }>(
        `pengaduan?status=${status}&mine=0`
      );

      setItems(result.data);
    } catch (error) {
      console.error("Gagal memuat aspirasi:", error);
    } finally {
      setLoading(false);
    }
  }, [status]);

  useEffect(() => {
    load();
  }, [load]);

  const total = items.length;
  const diajukan = items.filter((a) => a.status === "diajukan").length;
  const diproses = items.filter((a) => a.status === "diproses").length;
  const selesai = items.filter((a) => a.status === "selesai").length;

  return (
    <div className="space-y-6">
      <div>
        <h1 className="text-2xl font-bold text-slate-800">
          Dashboard Dosen
        </h1>
        <p className="mt-1 text-sm text-slate-500">
          Pantau aspirasi mahasiswa dan berikan tanggapan atau solusi.
        </p>
      </div>

      {/* Statistik */}
      <div className="grid grid-cols-2 gap-4 md:grid-cols-4">
        <div className="rounded-xl bg-white p-4 shadow-sm">
          <p className="text-sm text-slate-500">Total Aspirasi</p>
          <p className="mt-2 text-3xl font-bold">{total}</p>
        </div>

        <div className="rounded-xl bg-white p-4 shadow-sm">
          <p className="text-sm text-slate-500">Diajukan</p>
          <p className="mt-2 text-3xl font-bold text-blue-600">
            {diajukan}
          </p>
        </div>

        <div className="rounded-xl bg-white p-4 shadow-sm">
          <p className="text-sm text-slate-500">Diproses</p>
          <p className="mt-2 text-3xl font-bold text-yellow-600">
            {diproses}
          </p>
        </div>

        <div className="rounded-xl bg-white p-4 shadow-sm">
          <p className="text-sm text-slate-500">Selesai</p>
          <p className="mt-2 text-3xl font-bold text-green-600">
            {selesai}
          </p>
        </div>
      </div>

      {/* Daftar aspirasi */}
      <section className="space-y-4">
        <div className="flex flex-wrap items-center justify-between gap-3">
          <h2 className="text-lg font-bold">
            Daftar Aspirasi Mahasiswa
          </h2>

          <select
            value={status}
            onChange={(e) => setStatus(e.target.value)}
            className="rounded-lg border px-3 py-2 text-sm"
          >
            <option value="">Semua status</option>
            {["diajukan", "diproses", "selesai", "ditolak"].map((s) => (
              <option key={s} value={s}>
                {s.charAt(0).toUpperCase() + s.slice(1)}
              </option>
            ))}
          </select>
        </div>

        {loading ? (
          <p className="py-6 text-center text-slate-500">
            Memuat aspirasi...
          </p>
        ) : items.length === 0 ? (
          <p className="rounded-xl bg-white p-6 text-center text-slate-500 shadow-sm">
            Belum ada aspirasi.
          </p>
        ) : (
          <ul className="space-y-3">
            {items.map((a) => (
              <li
                key={a.id_pengaduan}
                className="rounded-xl bg-white p-4 shadow-sm"
              >
                <div className="flex flex-wrap items-start justify-between gap-3">
                  <div className="min-w-0 flex-1">
                    <p className="text-xs text-slate-500">
                      {a.kode_tiket} · {a.nama_kategori}
                    </p>

                    <Link
                      href={`/aspirasi/${a.id_pengaduan}`}
                      className="mt-1 block text-lg font-semibold hover:text-indigo-700"
                    >
                      {a.judul}
                    </Link>

                    <p className="mt-1 text-sm text-slate-500">
                      Pelapor: {a.pelapor ?? "Anonim"}
                    </p>

                    <div className="mt-2">
                      <StatusBadge status={a.status} />
                    </div>
                  </div>

                  <Link
                    href={`/aspirasi/${a.id_pengaduan}`}
                    className="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-700"
                  >
                    Lihat & Tanggapi
                  </Link>
                </div>
              </li>
            ))}
          </ul>
        )}
      </section>
    </div>
  );
}
