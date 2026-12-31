
"use client";

import { useCallback, useEffect, useState } from "react";
import { api } from "@/lib/api";
import type { Page, UserRow } from "@/lib/types";

export default function UsersPage() {
  const [rows, setRows] = useState<UserRow[]>([]);
  const [q, setQ] = useState("");
  const [page, setPage] = useState(1);
  const [last, setLast] = useState(1);
  const [err, setErr] = useState("");
  const [meId, setMeId] = useState<number | null>(null);

  const [showForm, setShowForm] = useState(false);
  const [busy, setBusy] = useState(false);
  const [success, setSuccess] = useState("");

  const [nama, setNama] = useState("");
  const [nimNip, setNimNip] = useState("");
  const [email, setEmail] = useState("");
  const [password, setPassword] = useState("");

  const load = useCallback(async () => {
    try {
      const r = await api<Page<UserRow>>(
        `admin/users?page=${page}&q=${encodeURIComponent(q)}`
      );
      setRows(r.data);
      setLast(r.last_page);
      setErr("");
    } catch (x) {
      setErr((x as Error).message);
    }
  }, [page, q]);

  useEffect(() => {
    const t = setTimeout(load, 300);
    return () => clearTimeout(t);
  }, [load]);

  useEffect(() => {
    api<{ id_pengguna: number }>("auth/me")
      .then((m) => setMeId(m.id_pengguna));
  }, []);

  async function ubah(id: number, role: string) {
    try {
      await api(`admin/users/${id}/role`, {
        method: "PATCH",
        body: { role },
      });
      load();
    } catch (x) {
      alert((x as Error).message);
    }
  }

  async function tambahDosen(e: React.FormEvent<HTMLFormElement>) {
    e.preventDefault();
    setBusy(true);
    setErr("");
    setSuccess("");

    try {
      await api("admin/dosen", {
        method: "POST",
        body: {
          nama,
          nim_nip: nimNip,
          email,
          password,
        },
      });

      setSuccess("Akun dosen berhasil dibuat.");
      setNama("");
      setNimNip("");
      setEmail("");
      setPassword("");
      setShowForm(false);
      setPage(1);
      await load();
    } catch (x) {
      setErr((x as Error).message);
    } finally {
      setBusy(false);
    }
  }

  const input =
    "w-full rounded-lg border border-slate-300 px-3 py-2";

  return (
    <div className="space-y-4">
      <div className="flex flex-wrap items-center justify-between gap-3">
        <h1 className="text-2xl font-bold">Kelola Pengguna</h1>

        <button
          onClick={() => {
            setShowForm(!showForm);
            setErr("");
            setSuccess("");
          }}
          className="rounded-lg bg-indigo-600 px-4 py-2 text-white"
        >
          {showForm ? "Tutup Formulir" : "+ Tambah Dosen"}
        </button>
      </div>

      {success && (
        <p className="rounded-lg bg-green-50 p-3 text-sm text-green-700">
          {success}
        </p>
      )}

      {showForm && (
        <form
          onSubmit={tambahDosen}
          className="space-y-3 rounded-2xl bg-white p-5 shadow-sm"
        >
          <h2 className="text-lg font-semibold">
            Formulir Tambah Akun Dosen
          </h2>

          <input
            value={nama}
            onChange={(e) => setNama(e.target.value)}
            placeholder="Nama lengkap dosen"
            required
            maxLength={120}
            className={input}
          />

          <input
            value={nimNip}
            onChange={(e) => setNimNip(e.target.value)}
            placeholder="NIP"
            required
            maxLength={30}
            className={input}
          />

          <input
            type="email"
            value={email}
            onChange={(e) => setEmail(e.target.value)}
            placeholder="Email dosen"
            required
            className={input}
          />

          <input
            type="password"
            value={password}
            onChange={(e) => setPassword(e.target.value)}
            placeholder="Kata sandi awal"
            required
            minLength={8}
            className={input}
          />

          <p className="text-xs text-slate-500">
            Kata sandi ini dibuat oleh admin dan diberikan kepada dosen.
          </p>

          <button
            type="submit"
            disabled={busy}
            className="rounded-lg bg-indigo-600 px-4 py-2 text-white disabled:opacity-50"
          >
            {busy ? "Menyimpan..." : "Simpan Akun Dosen"}
          </button>
        </form>
      )}

      <input
        value={q}
        onChange={(e) => {
          setQ(e.target.value);
          setPage(1);
        }}
        placeholder="Cari nama, email, atau NIM/NIP..."
        className={input}
      />

      {err && <p className="text-sm text-red-600">{err}</p>}

      <div className="overflow-x-auto rounded-2xl bg-white shadow-sm">
        <table className="w-full text-left text-sm">
          <thead className="border-b bg-slate-50 text-xs uppercase text-slate-500">
            <tr>
              <th className="p-3">Nama</th>
              <th className="p-3">NIM/NIP</th>
              <th className="p-3">Prodi</th>
              <th className="p-3">Aspirasi</th>
              <th className="p-3">Peran</th>
            </tr>
          </thead>

          <tbody>
            {rows.map((u) => (
              <tr key={u.id_pengguna} className="border-b last:border-0">
                <td className="p-3">
                  <p className="font-medium">{u.nama}</p>
                  <p className="text-xs text-slate-500">{u.email}</p>
                </td>

                <td className="p-3">{u.nim_nip}</td>
                <td className="p-3">{u.nama_prodi ?? "-"}</td>
                <td className="p-3">{u.total_aspirasi}</td>

                <td className="p-3">
                  <select
                    value={u.role}
                    disabled={u.id_pengguna === meId}
                    onChange={(e) => ubah(u.id_pengguna, e.target.value)}
                    className="rounded-lg border px-2 py-1 disabled:opacity-50"
                  >
                    {["mahasiswa", "dosen", "petugas", "admin"].map((r) => (
                      <option key={r} value={r}>
                        {r}
                      </option>
                    ))}
                  </select>
                </td>
              </tr>
            ))}

            {!rows.length && (
              <tr>
                <td colSpan={5} className="p-4 text-slate-500">
                  Tidak ada pengguna.
                </td>
              </tr>
            )}
          </tbody>
        </table>
      </div>

      <div className="flex items-center justify-between text-sm">
        <button
          disabled={page <= 1}
          onClick={() => setPage(page - 1)}
          className="rounded-lg border px-3 py-1.5 disabled:opacity-40"
        >
          ← Sebelumnya
        </button>

        <span>
          Halaman {page} dari {last}
        </span>

        <button
          disabled={page >= last}
          onClick={() => setPage(page + 1)}
          className="rounded-lg border px-3 py-1.5 disabled:opacity-40"
        >
          Berikutnya →
        </button>
      </div>
    </div>
  );
}
