
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Dashboard Dosen - SuaraKampus</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
</head>
<body class="bg-light">

<nav class="navbar navbar-dark bg-primary px-4">
    <span class="navbar-brand fw-bold">SuaraKampus | Dosen</span>
    <form action="{{ route('logout') }}" method="POST">
        @csrf
        <button class="btn btn-light btn-sm">Logout</button>
    </form>
</nav>

<div class="container py-5">
    <h3>Dashboard Dosen</h3>
    <p>Selamat datang, {{ auth()->user()->name }}.</p>
    <p class="text-muted">Kelola aktivitas perkuliahan dan mahasiswa.</p>

    <div class="row g-3 mt-3">
        <div class="col-md-4">
            <div class="card p-4 shadow-sm">
                <i class="bi bi-calendar-week fs-2 text-primary"></i>
                <h5 class="mt-3">Jadwal Mengajar</h5>
                <p>Lihat jadwal kelas mengajar.</p>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card p-4 shadow-sm">
                <i class="bi bi-clipboard-data fs-2 text-primary"></i>
                <h5 class="mt-3">Input Nilai</h5>
                <p>Kelola nilai mahasiswa.</p>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card p-4 shadow-sm">
                <i class="bi bi-people fs-2 text-primary"></i>
                <h5 class="mt-3">Data Mahasiswa</h5>
                <p>Lihat mahasiswa di kelas yang diajar.</p>
            </div>
        </div>
    </div>
</div>

</body>
</html>
