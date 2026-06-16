<?php
if (!isLoggedIn() || !isMahasiswa()) {
    redirect('../login.php?pesan=belum_login');
}
$nama_mhs  = $_SESSION['nama'];
$foto_mhs  = $_SESSION['foto'] ?? 'default.png';
$id_mhs    = $_SESSION['user_id'];
$halaman   = basename($_SERVER['PHP_SELF']);

// Hitung wishlist & notifikasi
$jml_wishlist = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(*) as t FROM wishlist WHERE id_mahasiswa=$id_mhs"))['t'];
$jml_aktif    = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(*) as t FROM peminjaman WHERE id_mahasiswa=$id_mhs AND status IN ('menunggu','disetujui')"))['t'];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $page_title ?? 'Perpustakaan' ?> — SIP Kampus</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>

<div class="sidebar-overlay" id="sidebarOverlay" onclick="closeSidebar()"></div>

<nav class="sidebar" id="sidebar">
    <div class="sidebar-gold-bar"></div>
    <div class="sidebar-brand">
        <span class="brand-logo">📚</span>
        <div class="brand-name">SIP Kampus</div>
        <div class="brand-sub">Portal Mahasiswa</div>
    </div>

    <div class="sidebar-menu mt-2">
        <div class="sidebar-section">Menu Utama</div>
        <a href="dashboard.php" class="nav-link <?= $halaman==='dashboard.php'?'active':'' ?>">
            <i class="fas fa-home"></i> Beranda
        </a>
        <a href="katalog.php" class="nav-link <?= $halaman==='katalog.php'?'active':'' ?>">
            <i class="fas fa-book"></i> Katalog Buku
        </a>
        <a href="peminjaman.php" class="nav-link <?= $halaman==='peminjaman.php'?'active':'' ?>">
            <i class="fas fa-book-open"></i> Peminjaman Saya
            <?php if ($jml_aktif > 0): ?>
            <span style="background:var(--gold);color:#0a0a00;border-radius:10px;padding:1px 7px;font-size:10px;margin-left:auto;"><?= $jml_aktif ?></span>
            <?php endif; ?>
        </a>
        <a href="wishlist.php" class="nav-link <?= $halaman==='wishlist.php'?'active':'' ?>">
            <i class="fas fa-heart"></i> Wishlist
            <?php if ($jml_wishlist > 0): ?>
            <span style="background:rgba(201,168,76,0.2);color:var(--gold);border-radius:10px;padding:1px 7px;font-size:10px;margin-left:auto;"><?= $jml_wishlist ?></span>
            <?php endif; ?>
        </a>
        <a href="riwayat.php" class="nav-link <?= $halaman==='riwayat.php'?'active':'' ?>">
            <i class="fas fa-history"></i> Riwayat
        </a>
        <a href="denda.php" class="nav-link <?= $halaman==='denda.php'?'active':'' ?>">
            <i class="fas fa-coins"></i> Denda Saya
        </a>
        <div class="sidebar-section">Akun</div>
        <a href="profil.php" class="nav-link <?= $halaman==='profil.php'?'active':'' ?>">
            <i class="fas fa-user-circle"></i> Profil Saya
        </a>
    </div>

    <div class="sidebar-footer">
        <div class="user-info">
            <img src="../uploads/foto/<?= $foto_mhs ?>" alt="foto" class="user-avatar"
                 onerror="this.src='../assets/img/default.png'">
            <div>
                <div class="user-name"><?= clean($nama_mhs) ?></div>
                <div class="user-role">Mahasiswa</div>
            </div>
        </div>
        <a href="../logout.php" class="btn-dark-sm w-100 justify-content-center text-danger">
            <i class="fas fa-sign-out-alt"></i> Logout
        </a>
    </div>
</nav>

<div class="main-wrapper">
    <div class="topbar">
        <div class="topbar-left">
            <button class="topbar-btn d-lg-none" onclick="openSidebar()">
                <i class="fas fa-bars"></i>
            </button>
            <div class="topbar-title"><?= $page_title ?? 'Dashboard' ?></div>
        </div>
        <div class="topbar-right">
            <a href="wishlist.php" class="topbar-btn" title="Wishlist" style="position:relative;">
                <i class="fas fa-heart"></i>
                <?php if ($jml_wishlist > 0): ?>
                <span class="badge-dot"></span>
                <?php endif; ?>
            </a>
            <a href="profil.php" class="topbar-btn" title="Profil">
                <img src="../uploads/foto/<?= $foto_mhs ?>" class="avatar avatar-sm"
                     onerror="this.src='../assets/img/default.png'" style="border:none;">
            </a>
        </div>
    </div>
    <div class="page-content">
