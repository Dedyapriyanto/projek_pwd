export async function api<T = unknown>(path: string, init: { method?: string; body?: unknown } = {}): Promise<T> {
  const res = await fetch(`/api/proxy/${path}`, {
    method: init.method ?? "GET",
    headers: { "Content-Type": "application/json" },
    body: init.body ? JSON.stringify(init.body) : undefined,
  });
  const data = await res.json().catch(() => ({}));
  if (res.status === 401) { window.location.href = "/login"; }
  if (!res.ok) throw new Error(data.message ?? "Terjadi kesalahan");
  return data as T;
}

export async function upload<T = unknown>(path: string, form: FormData): Promise<T> {
  const res = await fetch(`/api/proxy/${path}`, { method: "POST", body: form });
  const data = await res.json().catch(() => ({}));
  if (res.status === 401) { window.location.href = "/login"; }
  if (!res.ok) throw new Error(data.message ?? "Gagal mengunggah");
  return data as T;
}