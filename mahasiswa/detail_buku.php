<?php
session_start();
require_once '../koneksi.php';
$page_title = 'Detail Buku';

$id_mhs = $_SESSION['user_id'];
$id_buku = (int)($_GET['id'] ?? 0);

if (!$id_buku) redirect('katalog.php');

$buku = mysqli_fetch_assoc(mysqli_query($koneksi, "
    SELECT b.*, k.nama_kategori FROM buku b
    LEFT JOIN kategori k ON b.id_kategori=k.id_kategori
    WHERE b.id_buku=$id_buku
"));
if (!$buku) redirect('katalog.php');

// Cek apakah sudah ada pengajuan aktif
$cek_pinjam = mysqli_fetch_assoc(mysqli_query($koneksi, "
    SELECT p.id_peminjaman FROM peminjaman p
    JOIN detail_peminjaman dp ON p.id_peminjaman=dp.id_peminjaman
    WHERE p.id_mahasiswa=$id_mhs AND dp.id_buku=$id_buku AND p.status IN ('menunggu','disetujui')
    LIMIT 1
"));

// Cek wishlist
$in_wishlist = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT id_wishlist FROM wishlist WHERE id_mahasiswa=$id_mhs AND id_buku=$id_buku"));

// Proses ajukan peminjaman
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ajukan'])) {
    if ($cek_pinjam) {
        $_SESSION['flash_error'] = 'Kamu sudah memiliki pengajuan aktif untuk buku ini.';
    } elseif ($buku['stok_tersedia'] < 1) {
        $_SESSION['flash_error'] = 'Stok buku tidak tersedia.';
    } else {
        $tgl = date('Y-m-d');
        // Buat peminjaman
        $stmt = mysqli_prepare($koneksi, "INSERT INTO peminjaman (id_mahasiswa,tanggal_pengajuan,status) VALUES (?,?,'menunggu')");
        mysqli_stmt_bind_param($stmt, 'is', $id_mhs, $tgl);
        mysqli_stmt_execute($stmt);
        $id_pinjam = mysqli_insert_id($koneksi);
        // Detail
        $stmt2 = mysqli_prepare($koneksi, "INSERT INTO detail_peminjaman (id_peminjaman,id_buku,jumlah) VALUES (?,?,1)");
        mysqli_stmt_bind_param($stmt2, 'ii', $id_pinjam, $id_buku);
        mysqli_stmt_execute($stmt2);
        $_SESSION['flash_success'] = 'Pengajuan peminjaman berhasil dikirim! Tunggu konfirmasi dari petugas.';
        redirect('peminjaman.php');
    }
}

require_once '../includes/header_mahasiswa.php';
?>

<!-- Breadcrumb -->
<div class="breadcrumb-dark mb-4">
    <a href="dashboard.php"><i class="fas fa-home"></i></a>
    <span class="separator">/</span>
    <a href="katalog.php">Katalog</a>
    <span class="separator">/</span>
    <span style="color:var(--text-main);"><?= clean($buku['judul']) ?></span>
</div>

<div class="row g-4">
    <!-- Cover -->
    <div class="col-md-3 col-lg-2">
        <div style="position:sticky;top:80px;">
            <?php if ($buku['cover'] && $buku['cover'] !== 'default.jpg'): ?>
            <img src="../uploads/cover/<?= $buku['cover'] ?>"
                 style="width:100%;border-radius:12px;border:2px solid var(--border);box-shadow:0 8px 30px rgba(0,0,0,0.4);">
            <?php else: ?>
            <div style="width:100%;aspect-ratio:2/3;background:var(--dark2);border-radius:12px;border:2px solid var(--border);display:flex;align-items:center;justify-content:center;font-size:64px;">📖</div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Info -->
    <div class="col-md-9 col-lg-10">
        <div class="card-dark">
            <div class="card-body-dark">
                <?php if ($buku['nama_kategori']): ?>
                <span class="badge-gold mb-3" style="display:inline-block;"><?= clean($buku['nama_kategori']) ?></span>
                <?php endif; ?>

                <h1 style="font-size:24px;font-weight:800;color:var(--text-main);margin-bottom:8px;"><?= clean($buku['judul']) ?></h1>

                <div style="display:flex;flex-wrap:wrap;gap:20px;margin-bottom:20px;font-size:14px;color:var(--text-muted);">
                    <span><i class="fas fa-user-edit me-1" style="color:var(--gold-dark);"></i> <?= clean($buku['penulis']) ?></span>
                    <?php if ($buku['penerbit']): ?>
                    <span><i class="fas fa-building me-1" style="color:var(--gold-dark);"></i> <?= clean($buku['penerbit']) ?></span>
                    <?php endif; ?>
                    <?php if ($buku['tahun_terbit']): ?>
                    <span><i class="fas fa-calendar me-1" style="color:var(--gold-dark);"></i> <?= $buku['tahun_terbit'] ?></span>
                    <?php endif; ?>
                    <?php if ($buku['isbn']): ?>
                    <span><i class="fas fa-barcode me-1" style="color:var(--gold-dark);"></i> <?= $buku['isbn'] ?></span>
                    <?php endif; ?>
                </div>

                <div class="divider-gold"></div>

                <!-- Stok -->
                <div style="display:flex;align-items:center;gap:16px;margin:16px 0;flex-wrap:wrap;">
                    <div style="background:var(--dark2);border:1px solid var(--border);border-radius:10px;padding:12px 20px;text-align:center;">
                        <div style="font-size:24px;font-weight:800;color:var(--gold);"><?= $buku['stok'] ?></div>
                        <div style="font-size:11px;color:var(--text-muted);text-transform:uppercase;letter-spacing:0.5px;">Total Stok</div>
                    </div>
                    <div style="background:var(--dark2);border:1px solid var(--border);border-radius:10px;padding:12px 20px;text-align:center;">
                        <div style="font-size:24px;font-weight:800;color:<?= $buku['stok_tersedia']>0?'#aadd55':'#ff8855' ?>;"><?= $buku['stok_tersedia'] ?></div>
                        <div style="font-size:11px;color:var(--text-muted);text-transform:uppercase;letter-spacing:0.5px;">Tersedia</div>
                    </div>
                    <div>
                        <?php if ($buku['stok_tersedia'] > 0): ?>
                        <div style="color:#aadd55;font-weight:600;"><i class="fas fa-check-circle"></i> Buku tersedia untuk dipinjam</div>
                        <?php else: ?>
                        <div style="color:#ff8855;font-weight:600;"><i class="fas fa-times-circle"></i> Stok sedang habis</div>
                        <?php endif; ?>
                    </div>
                </div>

                <?php if ($buku['deskripsi']): ?>
                <div style="background:var(--dark2);border:1px solid var(--border);border-radius:10px;padding:16px;margin-bottom:20px;">
                    <div style="font-size:12px;font-weight:700;color:var(--gold-dark);text-transform:uppercase;letter-spacing:0.5px;margin-bottom:8px;">Deskripsi</div>
                    <p style="font-size:14px;color:var(--text-muted);line-height:1.7;margin:0;"><?= nl2br(clean($buku['deskripsi'])) ?></p>
                </div>
                <?php endif; ?>

                <!-- Aksi -->
                <div style="display:flex;gap:10px;flex-wrap:wrap;">
                    <?php if ($cek_pinjam): ?>
                        <div class="badge-warning-dark" style="padding:12px 20px;font-size:14px;">
                            <i class="fas fa-clock me-1"></i> Sudah Diajukan — Menunggu Konfirmasi
                        </div>
                    <?php elseif ($buku['stok_tersedia'] > 0): ?>
                        <form method="POST">
                            <button type="submit" name="ajukan" class="btn-gold" style="padding:12px 24px;">
                                <i class="fas fa-paper-plane"></i> Ajukan Peminjaman
                            </button>
                        </form>
                    <?php else: ?>
                        <button class="btn-gold-outline" disabled style="opacity:0.5;cursor:not-allowed;padding:12px 24px;">
                            <i class="fas fa-times"></i> Stok Habis
                        </button>
                    <?php endif; ?>

                    <button class="btn-dark-sm <?= $in_wishlist?'active':'' ?>"
                        style="padding:12px 20px;font-size:14px;<?= $in_wishlist?'background:#1a0505;color:#ff8888;border-color:#5a1a1a;':'' ?>"
                        onclick="toggleWishlist(<?= $id_buku ?>, this)">
                        <i class="fas fa-heart"></i>
                        <?= $in_wishlist ? 'Hapus dari Wishlist' : 'Tambah ke Wishlist' ?>
                    </button>

                    <a href="katalog.php" class="btn-dark-sm" style="padding:12px 20px;font-size:14px;">
                        <i class="fas fa-arrow-left"></i> Kembali
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function toggleWishlist(idBuku, btn) {
    fetch('ajax_wishlist.php', {
        method: 'POST',
        headers: {'Content-Type':'application/x-www-form-urlencoded'},
        body: 'id_buku=' + idBuku
    })
    .then(r => r.json())
    .then(data => {
        if (data.status === 'added') {
            btn.innerHTML = '<i class="fas fa-heart"></i> Hapus dari Wishlist';
            btn.style.cssText += 'background:#1a0505;color:#ff8888;border-color:#5a1a1a;';
        } else {
            btn.innerHTML = '<i class="fas fa-heart"></i> Tambah ke Wishlist';
            btn.style.background = '';
            btn.style.color = '';
            btn.style.borderColor = '';
        }
    });
}

<?php if (isset($_SESSION['flash_error'])): ?>
Swal.fire({icon:'error',title:'Gagal',text:'<?= $_SESSION['flash_error'] ?>',background:'#141200',color:'#f0c040',confirmButtonColor:'#c9a84c'});
<?php unset($_SESSION['flash_error']); ?>
<?php endif; ?>
</script>

<?php require_once '../includes/footer_mhs.php'; ?>
