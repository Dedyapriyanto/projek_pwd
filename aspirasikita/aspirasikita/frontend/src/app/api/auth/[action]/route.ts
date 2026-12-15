import { NextResponse } from "next/server";
const API = process.env.API_URL ?? "http://127.0.0.1:8000/api";

export async function POST(req: Request, { params }: { params: Promise<{ action: string }> }) {
  const { action } = await params;
  if (action === "logout") {
    const out = NextResponse.json({ ok: true });
    out.cookies.delete("token");
    return out;
  }
  if (!["login", "register"].includes(action)) return NextResponse.json({ message: "Not found" }, { status: 404 });
  try {
    const r = await fetch(`${API}/auth/${action}`, {
      method: "POST", headers: { "Content-Type": "application/json", Accept: "application/json" }, body: await req.text(),
    });
    const d = await r.json();
    if (!r.ok) return NextResponse.json(d, { status: r.status });
    const out = NextResponse.json({ user: d.user });
    out.cookies.set("token", d.token, {
      httpOnly: true, sameSite: "lax", path: "/", maxAge: 60 * 60 * 8, secure: process.env.NODE_ENV === "production",
    });
    return out;
  } catch {
    return NextResponse.json({ message: "Backend tidak dapat dihubungi. Pastikan php artisan serve berjalan." }, { status: 502 });
  }
}