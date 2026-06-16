<?php
session_start();
require_once '../koneksi.php';
$page_title = 'Dashboard Petugas';
require_once '../includes/header_admin.php';

// ─── Statistik ───
$total_buku     = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(*) as t FROM buku"))['t'];
$total_mhs      = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(*) as t FROM mahasiswa"))['t'];
$total_tunggu   = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(*) as t FROM peminjaman WHERE status='menunggu'"))['t'];
$total_aktif    = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(*) as t FROM peminjaman WHERE status='disetujui'"))['t'];
$total_telat    = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(*) as t FROM peminjaman WHERE status='disetujui' AND tanggal_jatuh_tempo < CURDATE()"))['t'];

// Pengajuan terbaru
$q_pengajuan = mysqli_query($koneksi, "
    SELECT p.*, m.nama, m.nim,
           GROUP_CONCAT(b.judul SEPARATOR ', ') as judul_buku
    FROM peminjaman p
    JOIN mahasiswa m ON p.id_mahasiswa = m.id_mahasiswa
    JOIN detail_peminjaman dp ON p.id_peminjaman = dp.id_peminjaman
    JOIN buku b ON dp.id_buku = b.id_buku
    WHERE p.status = 'menunggu'
    GROUP BY p.id_peminjaman
    ORDER BY p.created_at ASC LIMIT 5
");

// Pinjaman mau jatuh tempo (3 hari ke depan)
$q_jatuh = mysqli_query($koneksi, "
    SELECT p.*, m.nama, m.nim,
           GROUP_CONCAT(b.judul SEPARATOR ', ') as judul_buku,
           DATEDIFF(p.tanggal_jatuh_tempo, CURDATE()) as sisa_hari
    FROM peminjaman p
    JOIN mahasiswa m ON p.id_mahasiswa = m.id_mahasiswa
    JOIN detail_peminjaman dp ON p.id_peminjaman = dp.id_peminjaman
    JOIN buku b ON dp.id_buku = b.id_buku
    WHERE p.status = 'disetujui'
      AND p.tanggal_jatuh_tempo BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 3 DAY)
    GROUP BY p.id_peminjaman
    ORDER BY p.tanggal_jatuh_tempo ASC
");
?>

<div class="page-header">
    <div>
        <div class="page-header-title">
            <i class="fas fa-home me-2"></i>Dashboard Petugas
        </div>
        <div class="page-header-sub">
            Selamat datang, <strong style="color:var(--gold);"><?= clean($_SESSION['nama']) ?></strong>
            · <?= date('l, d F Y') ?>
        </div>
    </div>
</div>

<!-- ─── STAT CARDS ─── -->
<div class="row g-3 mb-4">
    <?php
    $stats = [
        ['fa-book',        'Total Buku',       $total_buku,   'var(--gold)',  'buku.php'],
        ['fa-users',       'Mahasiswa',         $total_mhs,    '#64b5f6',     'mahasiswa.php'],
        ['fa-inbox',       'Menunggu Approval', $total_tunggu, '#ffb74d',     'pengajuan.php'],
        ['fa-book-open',   'Sedang Dipinjam',   $total_aktif,  '#ce93d8',     'peminjaman.php'],
        ['fa-exclamation', 'Terlambat',         $total_telat,  '#ff8855',     'peminjaman.php'],
    ];
    foreach ($stats as $s): ?>
    <div class="col-6 col-md">
        <a href="<?= $s[4] ?>" style="text-decoration:none;">
            <div class="stat-card" style="<?= $s[2]>0 && $s[4]==='pengajuan.php' ? 'border-color:rgba(255,183,77,0.3);' : '' ?>">
                <div class="stat-icon" style="color:<?= $s[3] ?>;background:<?= $s[3] ?>18;border-color:<?= $s[3] ?>30;">
                    <i class="fas <?= $s[0] ?>"></i>
                </div>
                <div class="stat-value" style="color:<?= $s[3] ?>"><?= $s[2] ?></div>
                <div class="stat-label"><?= $s[1] ?></div>
            </div>
        </a>
    </div>
    <?php endforeach; ?>
</div>

<!-- Alert pengajuan menunggu -->
<?php if ($total_tunggu > 0): ?>
<div class="alert-gold mb-4" style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:10px;">
    <div>
        <i class="fas fa-bell me-2"></i>
        <strong><?= $total_tunggu ?> pengajuan</strong> menunggu persetujuan Anda
    </div>
    <a href="pengajuan.php" class="btn-gold" style="padding:8px 16px;font-size:13px;">
        Proses Sekarang
    </a>
</div>
<?php endif; ?>

<?php if ($total_telat > 0): ?>
<div class="alert-danger-dark mb-4" style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:10px;">
    <div>
        <i class="fas fa-exclamation-triangle me-2"></i>
        <strong><?= $total_telat ?> peminjaman</strong> telah melewati jatuh tempo
    </div>
    <a href="peminjaman.php" class="btn-dark-sm btn-danger-sm" style="padding:8px 14px;">
        Lihat Detail
    </a>
</div>
<?php endif; ?>

<div class="row g-3">
    <!-- Pengajuan Masuk -->
    <div class="col-lg-6">
        <div class="card-dark h-100">
            <div class="card-header-dark">
                <h5><i class="fas fa-inbox"></i> Pengajuan Masuk</h5>
                <a href="pengajuan.php" class="btn-dark-sm"><i class="fas fa-arrow-right"></i></a>
            </div>
            <div class="card-body-dark p-0">
                <?php if (mysqli_num_rows($q_pengajuan) === 0): ?>
                <div style="text-align:center;padding:40px;color:var(--text-muted);">
                    <i class="fas fa-inbox" style="font-size:32px;opacity:0.3;margin-bottom:10px;display:block;"></i>
                    Tidak ada pengajuan masuk
                </div>
                <?php else: ?>
                <?php while ($r = mysqli_fetch_assoc($q_pengajuan)): ?>
                <div style="padding:14px 18px;border-bottom:1px solid var(--border);display:flex;align-items:center;justify-content:space-between;gap:10px;flex-wrap:wrap;">
                    <div>
                        <div style="font-size:13px;font-weight:600;"><?= clean($r['nama']) ?>
                            <span style="font-size:11px;color:var(--text-muted);font-weight:400;"> · <?= $r['nim'] ?></span>
                        </div>
                        <div style="font-size:12px;color:var(--text-muted);margin-top:2px;">
                            📖 <?= clean($r['judul_buku']) ?>
                        </div>
                        <div style="font-size:11px;color:var(--text-muted);margin-top:2px;">
                            <?= formatTanggal($r['tanggal_pengajuan']) ?>
                        </div>
                    </div>
                    <a href="pengajuan.php" class="btn-gold" style="padding:6px 14px;font-size:12px;">
                        Proses
                    </a>
                </div>
                <?php endwhile; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Segera Jatuh Tempo -->
    <div class="col-lg-6">
        <div class="card-dark h-100">
            <div class="card-header-dark">
                <h5><i class="fas fa-calendar-times"></i> Segera Jatuh Tempo</h5>
                <a href="pengembalian.php" class="btn-dark-sm"><i class="fas fa-arrow-right"></i></a>
            </div>
            <div class="card-body-dark p-0">
                <?php
                $rows_jatuh = [];
                while ($r = mysqli_fetch_assoc($q_jatuh)) $rows_jatuh[] = $r;
                if (empty($rows_jatuh)): ?>
                <div style="text-align:center;padding:40px;color:var(--text-muted);">
                    <i class="fas fa-check-circle" style="font-size:32px;opacity:0.3;margin-bottom:10px;display:block;color:#aadd55;"></i>
                    Tidak ada yang jatuh tempo dalam 3 hari
                </div>
                <?php else: ?>
                <?php foreach ($rows_jatuh as $r): ?>
                <div style="padding:14px 18px;border-bottom:1px solid var(--border);">
                    <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:10px;">
                        <div>
                            <div style="font-size:13px;font-weight:600;"><?= clean($r['nama']) ?>
                                <span style="font-size:11px;color:var(--text-muted);font-weight:400;"> · <?= $r['nim'] ?></span>
                            </div>
                            <div style="font-size:12px;color:var(--text-muted);margin-top:2px;">
                                📖 <?= clean($r['judul_buku']) ?>
                            </div>
                        </div>
                        <?php if ($r['sisa_hari'] <= 0): ?>
                        <span class="badge-danger-dark">Hari ini!</span>
                        <?php elseif ($r['sisa_hari'] == 1): ?>
                        <span class="badge-warning-dark">Besok</span>
                        <?php else: ?>
                        <span class="badge-gold"><?= $r['sisa_hari'] ?> hari</span>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php require_once '../includes/footer_admin.php'; ?>
