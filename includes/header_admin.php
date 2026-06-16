<?php
// ─── Guard: hanya admin & petugas ───
if (!isLoggedIn() || isMahasiswa()) {
    redirect('../login.php?pesan=belum_login');
}
$role_aktif   = $_SESSION['role'];
$nama_aktif   = $_SESSION['nama'];
$foto_aktif   = $_SESSION['foto'] ?? 'default.png';
$halaman_aktif = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $page_title ?? 'SIP Kampus' ?> — Perpustakaan UMB</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.4/css/dataTables.bootstrap5.min.css">
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>

<!-- Sidebar Overlay (mobile) -->
<div class="sidebar-overlay" id="sidebarOverlay" onclick="closeSidebar()"></div>

<!-- ─── SIDEBAR ─── -->
<nav class="sidebar" id="sidebar">
    <div class="sidebar-gold-bar"></div>

    <div class="sidebar-brand">
        <span class="brand-logo">📚</span>
        <div class="brand-name">SIP Kampus</div>
        <div class="brand-sub">Perpustakaan Universitas</div>
    </div>

    <div class="sidebar-menu mt-2">

        <?php if ($role_aktif === 'admin'): ?>
        <div class="sidebar-section">Admin Panel</div>
        <a href="../admin/dashboard.php" class="nav-link <?= $halaman_aktif === 'dashboard.php' ? 'active' : '' ?>">
            <i class="fas fa-chart-pie"></i> Dashboard
        </a>
        <a href="../admin/buku.php" class="nav-link <?= $halaman_aktif === 'buku.php' ? 'active' : '' ?>">
            <i class="fas fa-book"></i> Data Buku
        </a>
        <a href="../admin/kategori.php" class="nav-link <?= $halaman_aktif === 'kategori.php' ? 'active' : '' ?>">
            <i class="fas fa-tags"></i> Kategori
        </a>
        <a href="../admin/mahasiswa.php" class="nav-link <?= $halaman_aktif === 'mahasiswa.php' ? 'active' : '' ?>">
            <i class="fas fa-users"></i> Mahasiswa
        </a>
        <a href="../admin/petugas.php" class="nav-link <?= $halaman_aktif === 'petugas.php' ? 'active' : '' ?>">
            <i class="fas fa-user-tie"></i> Petugas
        </a>
        <div class="sidebar-section">Transaksi</div>
        <a href="../admin/pengajuan.php" class="nav-link <?= $halaman_aktif === 'pengajuan.php' ? 'active' : '' ?>">
            <i class="fas fa-inbox"></i> Pengajuan
        </a>
        <a href="../admin/peminjaman.php" class="nav-link <?= $halaman_aktif === 'peminjaman.php' ? 'active' : '' ?>">
            <i class="fas fa-book-open"></i> Peminjaman
        </a>
        <a href="../admin/pengembalian.php" class="nav-link <?= $halaman_aktif === 'pengembalian.php' ? 'active' : '' ?>">
            <i class="fas fa-undo"></i> Pengembalian
        </a>
        <div class="sidebar-section">Laporan</div>
        <a href="../admin/laporan.php" class="nav-link <?= $halaman_aktif === 'laporan.php' ? 'active' : '' ?>">
            <i class="fas fa-file-alt"></i> Laporan
        </a>

        <?php else: ?>
        <div class="sidebar-section">Petugas Panel</div>
        <a href="../petugas/dashboard.php" class="nav-link <?= $halaman_aktif === 'dashboard.php' ? 'active' : '' ?>">
            <i class="fas fa-home"></i> Dashboard
        </a>
        <a href="../petugas/buku.php" class="nav-link <?= $halaman_aktif === 'buku.php' ? 'active' : '' ?>">
            <i class="fas fa-book"></i> Data Buku
        </a>
        <a href="../petugas/pengajuan.php" class="nav-link <?= $halaman_aktif === 'pengajuan.php' ? 'active' : '' ?>">
            <i class="fas fa-inbox"></i> Pengajuan
        </a>
        <a href="../petugas/peminjaman.php" class="nav-link <?= $halaman_aktif === 'peminjaman.php' ? 'active' : '' ?>">
            <i class="fas fa-book-open"></i> Peminjaman
        </a>
        <a href="../petugas/pengembalian.php" class="nav-link <?= $halaman_aktif === 'pengembalian.php' ? 'active' : '' ?>">
            <i class="fas fa-undo"></i> Pengembalian
        </a>
        <a href="../petugas/mahasiswa.php" class="nav-link">
            <i class="fas fa-users"></i> Mahasiswa
        </a>
        <?php endif; ?>

    </div>

    <div class="sidebar-footer">
        <div class="user-info">
            <img src="../uploads/foto/<?= $foto_aktif ?>" alt="foto" class="user-avatar"
                 onerror="this.src='../assets/img/default.png'">
            <div>
                <div class="user-name"><?= clean($nama_aktif) ?></div>
                <div class="user-role"><?= ucfirst($role_aktif) ?></div>
            </div>
        </div>
        <a href="../logout.php" class="btn-dark-sm w-100 justify-content-center text-danger">
            <i class="fas fa-sign-out-alt"></i> Logout
        </a>
    </div>
</nav>

<!-- ─── MAIN WRAPPER ─── -->
<div class="main-wrapper">

    <!-- ─── TOPBAR ─── -->
    <div class="topbar">
        <div class="topbar-left">
            <button class="topbar-btn d-lg-none" onclick="openSidebar()">
                <i class="fas fa-bars"></i>
            </button>
            <div>
                <div class="topbar-title"><?= $page_title ?? 'Dashboard' ?></div>
            </div>
        </div>
        <div class="topbar-right">
            <a href="pengajuan.php" class="topbar-btn" style="position:relative;" title="Pengajuan Baru">
                <i class="fas fa-bell"></i>
                <?php
                $q_notif = mysqli_query($koneksi, "SELECT COUNT(*) as total FROM peminjaman WHERE status='menunggu'");
                $notif = mysqli_fetch_assoc($q_notif);
                if ($notif['total'] > 0): ?>
                    <span class="badge-dot"></span>
                <?php endif; ?>
            </a>
            <a href="profil.php" class="topbar-btn" title="Profil">
                <i class="fas fa-user"></i>
            </a>
        </div>
    </div>

    <!-- ─── PAGE CONTENT ─── -->
    <div class="page-content">
