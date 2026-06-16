<?php
session_start();
require_once 'koneksi.php';

if (isLoggedIn()) {
    if (isMahasiswa()) redirect('mahasiswa/dashboard.php');
    else redirect('admin/dashboard.php');
}

$search   = clean($_GET['search'] ?? '');
$keyword  = clean($_GET['keyword'] ?? $search);
$where    = $keyword ? "WHERE b.judul LIKE '%$keyword%' OR b.penulis LIKE '%$keyword%'" : '';

$q = mysqli_query($koneksi, "
    SELECT b.*, k.nama_kategori FROM buku b
    LEFT JOIN kategori k ON b.id_kategori=k.id_kategori
    $where ORDER BY b.created_at DESC LIMIT 12
");
$q_kat = mysqli_query($koneksi, "SELECT * FROM kategori ORDER BY nama_kategori");
$total_buku = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(*) as t FROM buku"))['t'];
$total_mhs  = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(*) as t FROM mahasiswa"))['t'];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Perpustakaan Kampus — Katalog OPAC</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        body { background: var(--black); }
        .navbar-pub {
            background: linear-gradient(90deg, var(--black), var(--dark1));
            border-bottom: 1px solid var(--border);
            padding: 14px 24px;
            display: flex; align-items: center; justify-content: space-between;
            position: sticky; top:0; z-index:100;
        }
        .hero {
            background: radial-gradient(ellipse at 30% 50%, #1a1500 0%, #050500 60%);
            padding: 60px 24px;
            text-align: center;
            border-bottom: 1px solid var(--border);
        }
    </style>
</head>
<body>

<!-- Navbar -->
<div class="navbar-pub">
    <div style="display:flex;align-items:center;gap:10px;">
        <span style="font-size:24px;">📚</span>
        <div>
            <div style="font-size:15px;font-weight:700;color:var(--gold);">SIP Kampus</div>
            <div style="font-size:11px;color:var(--text-muted);">Perpustakaan Digital</div>
        </div>
    </div>
    <div style="display:flex;gap:10px;">
        <a href="login.php" class="btn-gold-outline" style="padding:8px 18px;font-size:13px;">
            <i class="fas fa-sign-in-alt"></i> Login
        </a>
        <a href="mahasiswa/register.php" class="btn-gold" style="padding:8px 18px;font-size:13px;">
            <i class="fas fa-user-plus"></i> Daftar
        </a>
    </div>
</div>

<!-- Hero -->
<div class="hero">
    <div style="font-size:52px;margin-bottom:16px;">📚</div>
    <h1 style="font-size:32px;font-weight:800;color:var(--gold);margin-bottom:8px;">Katalog Perpustakaan Kampus</h1>
    <p style="font-size:15px;color:var(--text-muted);margin-bottom:32px;">Temukan buku yang kamu butuhkan. Tersedia <strong style="color:var(--gold)"><?= $total_buku ?></strong> koleksi buku.</p>

    <form action="" method="GET" style="max-width:560px;margin:0 auto 24px;">
        <div class="search-dark">
            <input type="text" name="keyword" value="<?= $keyword ?>" placeholder="Cari judul atau penulis buku...">
            <button type="submit"><i class="fas fa-search me-1"></i> Cari</button>
        </div>
    </form>

    <div style="display:flex;justify-content:center;gap:28px;flex-wrap:wrap;font-size:14px;color:var(--text-muted);">
        <span><i class="fas fa-book" style="color:var(--gold-dark);"></i> <?= $total_buku ?> Koleksi Buku</span>
        <span><i class="fas fa-users" style="color:var(--gold-dark);"></i> <?= $total_mhs ?> Anggota</span>
        <span><i class="fas fa-clock" style="color:var(--gold-dark);"></i> Buka Setiap Hari</span>
    </div>
</div>

<!-- Konten -->
<div style="max-width:1200px;margin:0 auto;padding:32px 20px;">

    <?php if ($keyword): ?>
    <div style="font-size:14px;color:var(--text-muted);margin-bottom:20px;">
        Hasil pencarian untuk: <strong style="color:var(--gold)">"<?= $keyword ?>"</strong>
        <a href="index.php" style="color:var(--gold-dark);margin-left:8px;font-size:12px;">Reset</a>
    </div>
    <?php endif; ?>

    <div class="row g-3">
        <?php if (mysqli_num_rows($q) === 0): ?>
        <div class="col-12" style="text-align:center;padding:60px;color:var(--text-muted);">
            <i class="fas fa-search" style="font-size:48px;margin-bottom:16px;opacity:0.3;"></i>
            <p>Buku tidak ditemukan.</p>
        </div>
        <?php endif; ?>

        <?php while ($b = mysqli_fetch_assoc($q)): ?>
        <div class="col-6 col-md-4 col-lg-3 col-xl-2">
            <div class="book-card">
                <?php if ($b['cover'] && $b['cover'] !== 'default.jpg'): ?>
                <img src="uploads/cover/<?= $b['cover'] ?>" class="book-cover"
                     onerror="this.style.display='none';this.nextElementSibling.style.display='flex'">
                <div class="book-cover-placeholder" style="display:none;">📖</div>
                <?php else: ?>
                <div class="book-cover-placeholder">📖</div>
                <?php endif; ?>
                <div class="book-info">
                    <div class="book-title"><?= clean($b['judul']) ?></div>
                    <div class="book-author"><?= clean($b['penulis']) ?></div>
                    <?php if ($b['nama_kategori']): ?>
                    <span class="book-category"><?= clean($b['nama_kategori']) ?></span>
                    <?php endif; ?>
                    <div class="book-stok" style="margin-top:auto;">
                        <?php if ($b['stok_tersedia'] > 0): ?>
                        <span style="color:#aadd55;font-size:12px;"><i class="fas fa-check-circle"></i> Tersedia</span>
                        <?php else: ?>
                        <span style="color:#ff8855;font-size:12px;"><i class="fas fa-times-circle"></i> Habis</span>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="book-actions">
                    <a href="login.php" class="btn-gold" style="flex:1;justify-content:center;padding:8px;font-size:12px;">
                        <i class="fas fa-sign-in-alt"></i> Login untuk Pinjam
                    </a>
                </div>
            </div>
        </div>
        <?php endwhile; ?>
    </div>

    <!-- CTA -->
    <div style="text-align:center;margin-top:48px;padding:40px;background:linear-gradient(135deg,var(--dark1),var(--black2));border:1px solid var(--border);border-radius:20px;position:relative;overflow:hidden;">
        <div style="position:absolute;top:0;left:0;right:0;height:3px;background:linear-gradient(90deg,var(--gold-dark),var(--gold),var(--gold-dark));"></div>
        <h3 style="color:var(--gold);font-size:22px;font-weight:800;margin-bottom:8px;">Bergabung Sekarang</h3>
        <p style="color:var(--text-muted);margin-bottom:20px;">Daftar akun mahasiswa untuk mengajukan peminjaman buku secara online.</p>
        <a href="mahasiswa/register.php" class="btn-gold" style="padding:12px 32px;font-size:15px;">
            <i class="fas fa-user-plus me-2"></i>Daftar Gratis
        </a>
        <span style="margin:0 12px;color:var(--text-muted);font-size:13px;">atau</span>
        <a href="login.php" class="btn-gold-outline" style="padding:11px 24px;font-size:15px;">
            <i class="fas fa-sign-in-alt me-2"></i>Login
        </a>
    </div>
</div>

<footer style="text-align:center;padding:20px;border-top:1px solid var(--border);color:var(--text-muted);font-size:13px;margin-top:20px;">
    © 2025 SIP Kampus — Sistem Informasi Perpustakaan · Black & Gold Edition
</footer>

</body>
</html>
