
import { NextRequest, NextResponse } from "next/server";

const API =
  process.env.API_URL ?? "http://127.0.0.1:8000/api";

export async function proxy(request: NextRequest) {
  const token = request.cookies.get("token")?.value;
  const pathname = request.nextUrl.pathname;

  const isAdminPage = pathname.startsWith("/admin");
  const isStudentPage =
    pathname === "/dashboard" ||
    pathname.startsWith("/dashboard/");

  // Jika belum login
  if (!token) {
    return NextResponse.redirect(new URL("/login", request.url));
  }

  try {
    // Verifikasi token melalui Laravel
    const response = await fetch(`${API}/auth/me`, {
      method: "GET",
      headers: {
        Accept: "application/json",
        Authorization: `Bearer ${token}`,
      },
      cache: "no-store",
    });

    // Token tidak valid atau sudah kedaluwarsa
    if (!response.ok) {
      const out = NextResponse.redirect(
        new URL("/login", request.url)
      );

      out.cookies.set("token", "", {
        httpOnly: true,
        sameSite: "lax",
        path: "/",
        maxAge: 0,
        secure: process.env.NODE_ENV === "production",
      });

      return out;
    }

    const user = await response.json();
    const role = user.role;

    // Admin tidak boleh masuk dashboard mahasiswa
    if (isStudentPage && role === "admin") {
      return NextResponse.redirect(
        new URL("/admin/dashboard", request.url)
      );
    }

    // Mahasiswa tidak boleh masuk dashboard admin
    if (isAdminPage && role !== "admin") {
      return NextResponse.redirect(
        new URL("/dashboard", request.url)
      );
    }

    // Role tidak dikenal
    if (!["admin", "mahasiswa"].includes(role)) {
      return NextResponse.redirect(
        new URL("/login", request.url)
      );
    }

    return NextResponse.next();

  } catch {
    return NextResponse.redirect(
      new URL("/login", request.url)
    );
  }
}

export const config = {
  matcher: [
    "/dashboard/:path*",
    "/admin/:path*",
  ],
};
