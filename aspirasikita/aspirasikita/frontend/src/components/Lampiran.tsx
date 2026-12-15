"use client";
import { useState } from "react";
import { upload } from "@/lib/api";
import type { Detail } from "@/lib/types";

export default function Lampiran({ idPengaduan, items, canUpload, onChange }: {
  idPengaduan: string; items: Detail["lampiran"]; canUpload: boolean; onChange: () => void;
}) {
  const [busy, setBusy] = useState(false);
  const [err, setErr] = useState("");
  const url = (id: number) => `/api/proxy/lampiran/${id}`;

  async function pilih(e: React.ChangeEvent<HTMLInputElement>) {
    const input = e.currentTarget;
    const files = Array.from(input.files ?? []);
    if (!files.length) return;
    if (files.some((f) => f.size > 2 * 1024 * 1024)) { setErr("Ukuran tiap lampiran maksimal 2 MB."); input.value = ""; return; }
    setBusy(true); setErr("");
    const fd = new FormData();
    files.forEach((f) => fd.append("files[]", f));
    try { await upload(`pengaduan/${idPengaduan}/lampiran`, fd); onChange(); }
    catch (x) { setErr((x as Error).message); }
    finally { setBusy(false); input.value = ""; }
  }

  return (
    <div className="space-y-2">
      {items.length > 0 && (
        <div className="flex flex-wrap gap-3">
          {items.map((l) => l.tipe_file.startsWith("image/") ? (
            <a key={l.id_lampiran} href={url(l.id_lampiran)} target="_blank" rel="noreferrer">
              <img src={url(l.id_lampiran)} alt={l.nama_file} className="h-24 w-24 rounded-lg border object-cover" />
            </a>
          ) : (
            <a key={l.id_lampiran} href={url(l.id_lampiran)} target="_blank" rel="noreferrer"
               className="rounded-lg border px-3 py-2 text-sm hover:bg-slate-50">📄 {l.nama_file}</a>
          ))}
        </div>
      )}
      {canUpload && (
        <label className="inline-block cursor-pointer text-sm text-indigo-700">
          {busy ? "Mengunggah…" : "+ Tambah lampiran"}
          <input type="file" multiple accept=".jpg,.jpeg,.png,.pdf" onChange={pilih} disabled={busy} className="hidden" />
        </label>
      )}
      {err && <p className="text-sm text-red-600">{err}</p>}
    </div>
  );
}