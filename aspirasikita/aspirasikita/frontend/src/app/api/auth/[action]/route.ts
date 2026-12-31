
import { NextResponse } from "next/server";

const API =
  process.env.API_URL ?? "http://127.0.0.1:8000/api";

export async function POST(
  req: Request,
  { params }: { params: Promise<{ action: string }> }
) {
  const { action } = await params;

  // Logout: hapus cookie JWT
  if (action === "logout") {
    const out = NextResponse.json({ ok: true });

    out.cookies.set("token", "", {
      httpOnly: true,
      sameSite: "lax",
      path: "/",
      maxAge: 0,
      secure: process.env.NODE_ENV === "production",
    });

    return out;
  }

  // Hanya login dan register yang diperbolehkan
  if (!["login", "register"].includes(action)) {
    return NextResponse.json(
      { message: "Not found" },
      { status: 404 }
    );
  }

  try {
    const r = await fetch(`${API}/auth/${action}`, {
      method: "POST",
      headers: {
        "Content-Type": "application/json",
        Accept: "application/json",
      },
      body: await req.text(),
      cache: "no-store",
    });

    const d = await r.json().catch(() => ({}));

    // Jika Laravel mengembalikan error
    if (!r.ok) {
      return NextResponse.json(d, {
        status: r.status,
      });
    }

    // Ambil role dari respons Laravel
    const role = d.role ?? d.user?.role;

    // Validasi role: Admin, Dosen, dan Mahasiswa
    if (
      action === "login" &&
      !["admin", "dosen", "mahasiswa"].includes(role)
    ) {
      return NextResponse.json(
        { message: "Role pengguna tidak dikenali." },
        { status: 403 }
      );
    }

    // Pastikan token tersedia
    if (!d.token) {
      return NextResponse.json(
        { message: "Token autentikasi tidak ditemukan." },
        { status: 500 }
      );
    }

    // Tentukan halaman tujuan berdasarkan role
    const redirect =
      d.redirect ??
      (role === "admin"
        ? "/admin/dashboard"
        : role === "dosen"
          ? "/dosen/dashboard"
          : "/dashboard");

    // Buat respons untuk frontend
    const out = NextResponse.json({
      message: d.message ?? "Berhasil",
      user: d.user,
      role,
      redirect,
    });

    // Simpan JWT dalam cookie httpOnly
    out.cookies.set("token", d.token, {
      httpOnly: true,
      sameSite: "lax",
      path: "/",
      maxAge: 60 * 60 * 8,
      secure: process.env.NODE_ENV === "production",
    });

    return out;

  } catch {
    return NextResponse.json(
      {
        message:
          "Backend tidak dapat dihubungi. Pastikan php artisan serve berjalan.",
      },
      { status: 502 }
    );
  }
}
