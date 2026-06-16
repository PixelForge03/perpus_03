<?php
session_start();
require_once '../koneksi.php';
$page_title = 'Dashboard';

$id_mhs = $_SESSION['user_id'];
$mhs    = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT * FROM mahasiswa WHERE id_mahasiswa=$id_mhs"));

$total_pinjam  = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(*) as t FROM peminjaman WHERE id_mahasiswa=$id_mhs"))['t'];
$total_aktif   = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(*) as t FROM peminjaman WHERE id_mahasiswa=$id_mhs AND status='disetujui'"))['t'];
$total_wishlist= mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(*) as t FROM wishlist WHERE id_mahasiswa=$id_mhs"))['t'];
$total_denda   = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COALESCE(SUM(pg.denda),0) as t FROM pengembalian pg JOIN peminjaman p ON pg.id_peminjaman=p.id_peminjaman WHERE p.id_mahasiswa=$id_mhs"))['t'];

// Peminjaman aktif
$q_aktif = mysqli_query($koneksi, "
    SELECT p.*, GROUP_CONCAT(b.judul SEPARATOR ', ') as judul_buku
    FROM peminjaman p
    JOIN detail_peminjaman dp ON p.id_peminjaman=dp.id_peminjaman
    JOIN buku b ON dp.id_buku=b.id_buku
    WHERE p.id_mahasiswa=$id_mhs AND p.status IN ('menunggu','disetujui')
    GROUP BY p.id_peminjaman ORDER BY p.created_at DESC
");

// Buku terbaru
$q_buku = mysqli_query($koneksi, "
    SELECT b.*, k.nama_kategori FROM buku b
    LEFT JOIN kategori k ON b.id_kategori=k.id_kategori
    ORDER BY b.created_at DESC LIMIT 6
");

require_once '../includes/header_mahasiswa.php';
?>

<!-- Greeting -->
<div style="background:linear-gradient(135deg,var(--dark1),var(--black2));border:1px solid var(--border);border-radius:16px;padding:24px 28px;margin-bottom:24px;position:relative;overflow:hidden;">
    <div style="position:absolute;top:0;left:0;right:0;height:3px;background:linear-gradient(90deg,var(--gold-dark),var(--gold),var(--gold-dark));"></div>
    <div style="position:absolute;right:-20px;top:-20px;width:120px;height:120px;border-radius:50%;background:rgba(201,168,76,0.05);"></div>
    <div style="display:flex;align-items:center;gap:16px;flex-wrap:wrap;">
        <img src="../uploads/foto/<?= $mhs['foto'] ?>" class="avatar avatar-lg"
             onerror="this.src='../assets/img/default.png'">
        <div>
            <div style="font-size:20px;font-weight:800;color:var(--gold);">Halo, <?= clean($mhs['nama']) ?>! 👋</div>
            <div style="font-size:13px;color:var(--text-muted);margin-top:4px;">
                <?= $mhs['nim'] ?> · <?= clean($mhs['prodi'] ?? '') ?> · <?= clean($mhs['fakultas'] ?? '') ?>
            </div>
            <div style="margin-top:10px;display:flex;gap:8px;flex-wrap:wrap;">
                <a href="katalog.php" class="btn-gold" style="padding:8px 16px;font-size:13px;">
                    <i class="fas fa-search"></i> Cari Buku
                </a>
                <a href="peminjaman.php" class="btn-gold-outline" style="padding:7px 16px;font-size:13px;">
                    <i class="fas fa-list"></i> Peminjaman Saya
                </a>
            </div>
        </div>
    </div>
</div>

<!-- Stats -->
<div class="row g-3 mb-4">
    <?php
    $stats = [
        ['fa-book-open','Sedang Dipinjam',$total_aktif,'Buku aktif'],
        ['fa-history','Total Peminjaman',$total_pinjam,'Sepanjang waktu'],
        ['fa-heart','Wishlist',$total_wishlist,'Buku favorit'],
        ['fa-coins','Total Denda',formatRupiah($total_denda),'Akumulasi denda'],
    ];
    foreach ($stats as $s): ?>
    <div class="col-6 col-md-3">
        <div class="stat-card">
            <div class="stat-icon"><i class="fas <?= $s[0] ?>"></i></div>
            <div class="stat-value" style="<?= strlen($s[2])>4?'font-size:18px;':'' ?>"><?= $s[2] ?></div>
            <div class="stat-label"><?= $s[1] ?></div>
            <div style="font-size:11px;color:var(--text-muted);margin-top:4px;"><?= $s[3] ?></div>
        </div>
    </div>
    <?php endforeach; ?>
</div>

<div class="row g-3">
    <!-- Peminjaman Aktif -->
    <div class="col-lg-6">
        <div class="card-dark h-100">
            <div class="card-header-dark">
                <h5><i class="fas fa-clock"></i> Peminjaman Aktif</h5>
                <a href="peminjaman.php" class="btn-dark-sm"><i class="fas fa-arrow-right"></i></a>
            </div>
            <div class="card-body-dark">
                <?php if (mysqli_num_rows($q_aktif) === 0): ?>
                    <div style="text-align:center;padding:30px;color:var(--text-muted);">
                        <i class="fas fa-book" style="font-size:36px;margin-bottom:10px;opacity:0.3;"></i>
                        <p>Tidak ada peminjaman aktif</p>
                        <a href="katalog.php" class="btn-gold" style="padding:8px 16px;font-size:13px;">Cari Buku</a>
                    </div>
                <?php else: ?>
                    <?php while ($r = mysqli_fetch_assoc($q_aktif)):
                        $denda_est = $r['tanggal_jatuh_tempo'] ? hitungDenda($r['tanggal_jatuh_tempo']) : 0;
                    ?>
                    <div style="background:var(--dark2);border:1px solid var(--border);border-radius:12px;padding:14px;margin-bottom:10px;">
                        <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:8px;flex-wrap:wrap;">
                            <div>
                                <div style="font-size:13px;font-weight:600;margin-bottom:4px;"><?= clean($r['judul_buku']) ?></div>
                                <div style="font-size:11px;color:var(--text-muted);">
                                    Jatuh Tempo: <?= $r['tanggal_jatuh_tempo'] ? formatTanggal($r['tanggal_jatuh_tempo']) : '-' ?>
                                </div>
                                <?php if ($denda_est > 0): ?>
                                <div style="font-size:11px;color:#ff8855;margin-top:2px;">⚠️ Denda: <?= formatRupiah($denda_est) ?></div>
                                <?php endif; ?>
                            </div>
                            <?= getBadgeStatus($r['status']) ?>
                        </div>
                    </div>
                    <?php endwhile; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Buku Terbaru -->
    <div class="col-lg-6">
        <div class="card-dark h-100">
            <div class="card-header-dark">
                <h5><i class="fas fa-star"></i> Koleksi Terbaru</h5>
                <a href="katalog.php" class="btn-dark-sm"><i class="fas fa-arrow-right"></i></a>
            </div>
            <div class="card-body-dark">
                <div class="row g-2">
                    <?php while ($b = mysqli_fetch_assoc($q_buku)): ?>
                    <div class="col-6">
                        <a href="detail_buku.php?id=<?= $b['id_buku'] ?>" style="text-decoration:none;">
                            <div style="background:var(--dark2);border:1px solid var(--border);border-radius:10px;padding:10px;display:flex;gap:10px;align-items:center;transition:all 0.2s;" onmouseover="this.style.borderColor='var(--gold-dark)'" onmouseout="this.style.borderColor='var(--border)'">
                                <div style="font-size:24px;flex-shrink:0;">📖</div>
                                <div style="min-width:0;">
                                    <div style="font-size:12px;font-weight:600;color:var(--text-main);overflow:hidden;text-overflow:ellipsis;white-space:nowrap;"><?= clean($b['judul']) ?></div>
                                    <div style="font-size:11px;color:var(--text-muted);"><?= clean($b['penulis']) ?></div>
                                    <?php if ($b['stok_tersedia'] > 0): ?>
                                    <span style="font-size:10px;color:#aadd55;">✓ Tersedia</span>
                                    <?php else: ?>
                                    <span style="font-size:10px;color:#ff8855;">✗ Habis</span>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </a>
                    </div>
                    <?php endwhile; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php
$footer_extra = '<script>
$(document).ready(function(){
    // Flash messages
    ' . (isset($_SESSION['flash_success']) ? 'Swal.fire({icon:"success",title:"Berhasil!",text:"'.$_SESSION['flash_success'].'",timer:2500,showConfirmButton:false,background:"#141200",color:"#f0c040",iconColor:"#aadd55"});' : '') . '
});
</script>';
unset($_SESSION['flash_success']);

require_once '../includes/footer_mhs.php';
?>
