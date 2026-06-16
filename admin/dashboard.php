<?php
session_start();
require_once '../koneksi.php';
$page_title = 'Dashboard';
require_once '../includes/header_admin.php';

// ─── Statistik ───
$total_buku      = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(*) as t FROM buku"))['t'];
$total_mahasiswa = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(*) as t FROM mahasiswa"))['t'];
$total_pinjam    = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(*) as t FROM peminjaman WHERE status='disetujui'"))['t'];
$total_tunggu    = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(*) as t FROM peminjaman WHERE status='menunggu'"))['t'];
$total_denda     = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COALESCE(SUM(denda),0) as t FROM pengembalian"))['t'];
$total_kembali   = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(*) as t FROM peminjaman WHERE status='dikembalikan'"))['t'];

// Peminjaman terbaru
$q_terbaru = mysqli_query($koneksi, "
    SELECT p.*, m.nama, m.nim,
           GROUP_CONCAT(b.judul SEPARATOR ', ') as judul_buku
    FROM peminjaman p
    JOIN mahasiswa m ON p.id_mahasiswa = m.id_mahasiswa
    JOIN detail_peminjaman dp ON p.id_peminjaman = dp.id_peminjaman
    JOIN buku b ON dp.id_buku = b.id_buku
    GROUP BY p.id_peminjaman
    ORDER BY p.created_at DESC LIMIT 7
");

// Buku terpopuler
$q_populer = mysqli_query($koneksi, "
    SELECT b.judul, b.penulis, COUNT(dp.id_buku) as total_pinjam
    FROM detail_peminjaman dp
    JOIN buku b ON dp.id_buku = b.id_buku
    GROUP BY dp.id_buku ORDER BY total_pinjam DESC LIMIT 5
");
?>

<!-- ─── BREADCRUMB ─── -->
<div class="breadcrumb-dark mb-4">
    <i class="fas fa-home" style="color:var(--gold-dark);"></i>
    <span class="separator">/</span>
    <span style="color:var(--text-main);">Dashboard</span>
</div>

<!-- ─── STAT CARDS ─── -->
<div class="row g-3 mb-4">
    <?php
    $stats = [
        ['icon'=>'fa-book','value'=>$total_buku,'label'=>'Total Buku','sub'=>'Koleksi tersedia'],
        ['icon'=>'fa-users','value'=>$total_mahasiswa,'label'=>'Mahasiswa','sub'=>'Terdaftar aktif'],
        ['icon'=>'fa-book-open','value'=>$total_pinjam,'label'=>'Sedang Dipinjam','sub'=>'Aktif saat ini'],
        ['icon'=>'fa-clock','value'=>$total_tunggu,'label'=>'Menunggu Approval','sub'=>'Perlu tindakan'],
        ['icon'=>'fa-undo','value'=>$total_kembali,'label'=>'Dikembalikan','sub'=>'Total pengembalian'],
        ['icon'=>'fa-coins','value'=>formatRupiah($total_denda),'label'=>'Total Denda','sub'=>'Akumulasi denda'],
    ];
    foreach ($stats as $s): ?>
    <div class="col-6 col-md-4 col-xl-2">
        <div class="stat-card">
            <div class="stat-icon"><i class="fas <?= $s['icon'] ?>"></i></div>
            <div class="stat-value"><?= $s['value'] ?></div>
            <div class="stat-label"><?= $s['label'] ?></div>
            <div style="font-size:11px;color:var(--text-muted);margin-top:4px;"><?= $s['sub'] ?></div>
        </div>
    </div>
    <?php endforeach; ?>
</div>

<!-- ─── PENGAJUAN MENUNGGU (alert) ─── -->
<?php if ($total_tunggu > 0): ?>
<div class="alert-gold mb-4" style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:10px;">
    <div><i class="fas fa-bell me-2"></i><strong><?= $total_tunggu ?> pengajuan</strong> sedang menunggu persetujuan Anda.</div>
    <a href="pengajuan.php" class="btn-gold" style="padding:8px 16px;font-size:13px;">Lihat Pengajuan</a>
</div>
<?php endif; ?>

<div class="row g-3">
    <!-- ─── Tabel Peminjaman Terbaru ─── -->
    <div class="col-lg-8">
        <div class="card-dark">
            <div class="card-header-dark">
                <h5><i class="fas fa-list-alt"></i> Transaksi Terbaru</h5>
                <a href="peminjaman.php" class="btn-dark-sm"><i class="fas fa-arrow-right"></i> Lihat Semua</a>
            </div>
            <div class="card-body-dark p-0">
                <div class="table-responsive">
                    <table class="table-dark-custom">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Mahasiswa</th>
                                <th>Buku</th>
                                <th>Tanggal</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php $no=1; while ($r = mysqli_fetch_assoc($q_terbaru)): ?>
                            <tr>
                                <td style="color:var(--text-muted)"><?= $no++ ?></td>
                                <td>
                                    <div style="font-weight:600;color:var(--text-main)"><?= clean($r['nama']) ?></div>
                                    <div style="font-size:11px;color:var(--text-muted)"><?= $r['nim'] ?></div>
                                </td>
                                <td style="max-width:200px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;" title="<?= clean($r['judul_buku']) ?>">
                                    <?= clean($r['judul_buku']) ?>
                                </td>
                                <td style="font-size:12px;color:var(--text-muted)"><?= formatTanggal($r['tanggal_pengajuan']) ?></td>
                                <td><?= getBadgeStatus($r['status']) ?></td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- ─── Buku Terpopuler ─── -->
    <div class="col-lg-4">
        <div class="card-dark h-100">
            <div class="card-header-dark">
                <h5><i class="fas fa-fire"></i> Buku Terpopuler</h5>
            </div>
            <div class="card-body-dark">
                <?php $rank=1; while ($b = mysqli_fetch_assoc($q_populer)): ?>
                <div style="display:flex;align-items:center;gap:12px;padding:10px 0;border-bottom:1px solid var(--border);">
                    <div style="width:28px;height:28px;border-radius:8px;background:rgba(201,168,76,0.1);border:1px solid rgba(201,168,76,0.2);display:flex;align-items:center;justify-content:center;font-size:12px;font-weight:700;color:var(--gold);flex-shrink:0;"><?= $rank++ ?></div>
                    <div style="flex:1;min-width:0;">
                        <div style="font-size:13px;font-weight:600;color:var(--text-main);overflow:hidden;text-overflow:ellipsis;white-space:nowrap;"><?= clean($b['judul']) ?></div>
                        <div style="font-size:11px;color:var(--text-muted)"><?= clean($b['penulis']) ?></div>
                    </div>
                    <div style="font-size:12px;font-weight:700;color:var(--gold);flex-shrink:0;"><?= $b['total_pinjam'] ?>x</div>
                </div>
                <?php endwhile; ?>
            </div>
        </div>
    </div>
</div>

<?php require_once '../includes/footer_admin.php'; ?>
