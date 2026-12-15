import "./globals.css";
export const metadata = { title: "AspirasiKita", description: "Sistem aspirasi & pengaduan mahasiswa" };
export default function Root({ children }: { children: React.ReactNode }) {
  return <html lang="id"><body>{children}</body></html>;
}
