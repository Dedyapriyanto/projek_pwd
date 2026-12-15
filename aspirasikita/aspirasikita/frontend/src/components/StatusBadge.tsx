const color: Record<string, string> = {
  diajukan: "bg-slate-200 text-slate-700", diproses: "bg-amber-100 text-amber-800",
  selesai: "bg-green-100 text-green-800", ditolak: "bg-red-100 text-red-800",
};
export default function StatusBadge({ status }: { status: string }) {
  return <span className={`rounded-full px-2.5 py-0.5 text-xs font-semibold capitalize ${color[status] ?? ""}`}>{status}</span>;
}
