import Link from "next/link";
export default function Home() {
  return (
    <main className="mx-auto flex min-h-screen max-w-3xl flex-col justify-center gap-6 px-6">
      <h1 className="text-5xl font-bold text-indigo-700">AspirasiKita</h1>
      <p className="text-lg leading-relaxed">
        AspirasiKita adalah sistem informasi berbasis web yang digunakan untuk menampung, mengelola, dan memantau aspirasi serta pengaduan mahasiswa terhadap berbagai permasalahan di lingkungan kampus. Melalui sistem ini, mahasiswa dapat menyampaikan aspirasi secara online, memantau status laporan, dan memberikan dukungan terhadap aspirasi lainnya. Pihak kampus dapat mengelola, menindaklanjuti, serta memberikan solusi secara transparan dan terstruktur.
      </p>
      <div className="flex gap-3">
        <Link href="/login" className="rounded-lg bg-indigo-600 px-5 py-2.5 font-medium text-white">Masuk</Link>
        <Link href="/register" className="rounded-lg border border-indigo-600 px-5 py-2.5 font-medium text-indigo-700">Daftar</Link>
      </div>
    </main>
  );
}
