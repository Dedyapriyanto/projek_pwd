import { cookies } from "next/headers";
import { NextResponse } from "next/server";
const API = process.env.API_URL ?? "http://127.0.0.1:8000/api";

async function handle(req: Request, { params }: { params: Promise<{ path: string[] }> }) {
  const { path } = await params;
  const token = (await cookies()).get("token")?.value;
  const headers: Record<string, string> = { Accept: "application/json" };
  const ct = req.headers.get("content-type");
  if (ct) headers["Content-Type"] = ct;
  if (token) headers.Authorization = `Bearer ${token}`;
  try {
    const r = await fetch(`${API}/${path.join("/")}${new URL(req.url).search}`, {
      method: req.method, headers,
      body: ["GET", "HEAD"].includes(req.method) ? undefined : await req.arrayBuffer(),
    });
    const out = new Headers();
    for (const h of ["content-type", "content-disposition", "cache-control"]) {
      const v = r.headers.get(h);
      if (v) out.set(h, v);
    }
    out.set("X-Content-Type-Options", "nosniff");
    return new NextResponse(await r.arrayBuffer(), { status: r.status, headers: out });
  } catch {
    return NextResponse.json({ message: "Backend tidak dapat dihubungi." }, { status: 502 });
  }
}
export { handle as GET, handle as POST, handle as PATCH, handle as PUT, handle as DELETE };