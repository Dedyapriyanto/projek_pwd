"use client";
import { useEffect, useState } from "react";
import Link from "next/link";
import { useRouter } from "next/navigation";
import { api } from "@/lib/api";

export default function Navbar() {
  const router = useRouter();
  const [role, setRole] = useState("");
  useEffect(() => { api<{ role: string }>("auth/me").then((m) => setRole(m.role)).catch(() => {}); }, []);
  async function logout() { await fetch("/api/auth/logout", { method: "POST" }); router.push("/login"); }
  return (
    <header className="border-b bg-white">
      <nav className="mx-auto flex max-w-4xl items-center justify-between px-4 py-3">
        <Link href="/dashboard" className="text-xl font-bold text-indigo-700">AspirasiKita</Link>
        <div className="flex items-center gap-5 text-sm">
          <Link href="/dashboard" className="hover:text-indigo-700">Dashboard</Link>
          {role === "admin" && <>
            <Link href="/users" className="hover:text-indigo-700">Pengguna</Link>
            <Link href="/activity" className="hover:text-indigo-700">Aktivitas</Link>
          </>}
          <Link href="/profile" className="hover:text-indigo-700">Profil</Link>
          <button onClick={logout} className="text-slate-600 hover:text-red-600">Keluar</button>
        </div>
      </nav>
    </header>
  );
}