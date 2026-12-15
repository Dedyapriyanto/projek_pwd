"use client";
import { useEffect, useRef, useState } from "react";
import { api, upload } from "@/lib/api";
import type { Meta } from "@/lib/types";

export default function AspirasiForm({ onDone }: { onDone: () => void }) {
  const [meta, setMeta] = useState<Meta | null>(null);
  const [err, setErr] = useState("");
  const [busy, setBusy] = useState(false);
  const sending = useRef(false);
  useEffect(() => { api<Meta>("meta").then(setMeta); }, []);

  async function submit(e: React.FormEvent<HTMLFormElement>) {
    e.preventDefault();
    if (sending.current) return;
    const f = new FormData(e.currentTarget);
    const files = (f.getAll("files") as File[]).filter((x) => x.size > 0);
    if (files.length > 5) { setErr("Maksimal 5 lampiran."); return; }
    if (files.some((x) => x.size > 2 * 1024 * 1024)) { setErr("Ukuran tiap lampiran maksimal 2 MB."); return; }
    sending.current = true; setBusy(true); setErr("");
    try {
      const r = await api<{ id_pengaduan: number }>("pengaduan", { method: "POST", body: {
        judul: f.get("judul"), isi: f.get("isi"), lokasi: f.get("lokasi") || null,
        id_kategori: Number(f.get("id_kategori")), is_anonim: f.get("is_anonim") === "on",
      } });
      if (files.length) {
        const fd = new FormData();
        files.forEach((x) => fd.append("files[]", x));
        try { await upload(`pengaduan/${r.id_pengaduan}/lampiran`, fd); }
        catch (x) { alert(`Aspirasi terkirim, tetapi lampiran gagal: ${(x as Error).message}\nAnda bisa menambahkannya lewat halaman detail.`); }
      }
      onDone();
    } catch (x) {
      setErr((x as Error).message);
      sending.current = false; setBusy(false);
    }
  }
  const input = "w-full rounded-lg border border-slate-300 px-3 py-2";
  return (
    <form onSubmit={submit} className="space-y-3 rounded-2xl bg-white p-5 shadow">
      <fieldset disabled={busy} className="space-y-3">
        <input name="judul" placeholder="Judul aspirasi" required className={input} />
        <select name="id_kategori" required className={input}>
          <option value="">Pilih kategori</option>
          {meta?.kategori.map((k) => <option key={k.id_kategori} value={k.id_kategori}>{k.nama_kategori}</option>)}
        </select>
        <input name="lokasi" placeholder="Lokasi (opsional)" className={input} />
        <textarea name="isi" placeholder="Jelaskan aspirasi / pengaduan Anda" required rows={4} className={input} />
        <label className="block text-sm">
          <span className="text-slate-600">Lampiran (opsional): JPG, PNG, atau PDF, maks. 5 file @ 2 MB</span>
          <input name="files" type="file" multiple accept=".jpg,.jpeg,.png,.pdf" className="mt-1 block w-full text-sm" />
        </label>
        <label className="flex items-center gap-2 text-sm"><input type="checkbox" name="is_anonim" /> Kirim sebagai anonim</label>
        {err && <p className="text-sm text-red-600">{err}</p>}
        <button disabled={busy} className="rounded-lg bg-indigo-600 px-5 py-2 font-medium text-white disabled:opacity-60">
          {busy ? "Mengirim…" : "Kirim"}
        </button>
      </fieldset>
    </form>
  );
}