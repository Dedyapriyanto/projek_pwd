"use client";

import { useEffect, useState } from "react";
import { useRouter } from "next/navigation";
import Link from "next/link";

type Prodi = {
  id_prodi: number;
  nama_prodi: string;
  fakultas: string;
};

export default function AuthForm({ mode }: { mode: "login" | "register" }) {
  const router = useRouter();
  const [err, setErr] = useState("");
  const [busy, setBusy] = useState(false);
  const [prodi, setProdi] = useState<Prodi[]>([]);
  const reg = mode === "register";

  useEffect(() => {
    if (!reg) return;

    fetch("/api/proxy/prodi")
      .then((r) => (r.ok ? r.json() : []))
      .then((d) => setProdi(Array.isArray(d) ? d : []))
      .catch(() => setProdi([]));
  }, [reg]);

  async function submit(e: React.FormEvent<HTMLFormElement>) {
    e.preventDefault();
    setBusy(true);
    setErr("");

    const body = Object.fromEntries(new FormData(e.currentTarget));

    try {
      const res = await fetch(`/api/auth/${mode}`, {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify(body),
      });

      const d = await res.json().catch(() => ({}));
      
      console.log("RESPONS LOGIN:", d);

      if (!res.ok) {
        setErr(d.message ?? "Gagal");
        return;
      }

      if (!reg) {
        // Validasi role ketika login
        if (!["admin", "dosen", "mahasiswa"].includes(d.role)) {
          setErr("Role pengguna tidak dikenali.");
        return;
      }

        router.push(
          d.redirect ||
            (d.role === "admin"
              ? "/admin/dashboard"
              : d.role === "dosen"
                ? "/dosen/dashboard"
                : "/dashboard")
        );
      } else {
        // Redirect setelah registrasi mahasiswa
        router.push(d.redirect || "/dashboard");
      }
    } catch {
      setErr("Tidak dapat terhubung ke server.");
    } finally {
      setBusy(false);
    }
  }

  const input = "w-full rounded-lg border border-slate-300 px-3 py-2";

  return (
    <main className="flex min-h-screen items-center justify-center px-4">
      <form
        onSubmit={submit}
        className="w-full max-w-sm space-y-4 rounded-2xl bg-white p-8 shadow"
      >
        <h1 className="text-2xl font-bold text-indigo-700">
          {reg ? "Daftar" : "Masuk"} AspirasiKita
        </h1>

        {reg && (
          <>
            <input
              name="nama"
              placeholder="Nama lengkap"
              required
              className={input}
            />

            <input
              name="nim_nip"
              placeholder="NIM"
              required
              className={input}
            />

            <input
              name="email"
              type="email"
              placeholder="Email"
              required
              className={input}
            />

            <select
              name="id_prodi"
              required
              defaultValue=""
              className={input}
            >
              <option value="" disabled>
                Pilih program studi
              </option>

              {prodi.map((p) => (
                <option key={p.id_prodi} value={p.id_prodi}>
                  {p.nama_prodi} ({p.fakultas})
                </option>
              ))}
            </select>
          </>
        )}

        {!reg && (
          <input
            name="login"
            placeholder="Email atau NIM"
            required
            className={input}
          />
        )}

        <input
          name="password"
          type="password"
          placeholder="Kata sandi"
          required
          minLength={reg ? 8 : 1}
          className={input}
        />

        {err && <p className="text-sm text-red-600">{err}</p>}

        <button
          disabled={busy}
          className="w-full rounded-lg bg-indigo-600 py-2.5 font-medium text-white disabled:opacity-60"
        >
          {busy ? "Memproses…" : reg ? "Daftar" : "Masuk"}
        </button>

        <p className="text-center text-sm">
          {reg ? (
            <>
              Sudah punya akun?{" "}
              <Link href="/login" className="text-indigo-700">
                Masuk
              </Link>
            </>
          ) : (
            <>
              Belum punya akun?{" "}
              <Link href="/register" className="text-indigo-700">
                Daftar
              </Link>
            </>
          )}
        </p>
      </form>
    </main>
  );
}
