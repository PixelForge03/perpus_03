<?php
session_start();
require_once '../koneksi.php';
$page_title = 'Laporan';

$bulan = (int)($_GET['bulan'] ?? date('m'));
$tahun = (int)($_GET['tahun'] ?? date('Y'));
$jenis = $_GET['jenis'] ?? 'peminjaman';

$filter_tgl = "AND MONTH(p.created_at)=$bulan AND YEAR(p.created_at)=$tahun";

if ($jenis === 'peminjaman') {
    $q = mysqli_query($koneksi, "
        SELECT p.*, m.nama, m.nim, m.prodi,
               GROUP_CONCAT(b.judul SEPARATOR ', ') as judul_buku
        FROM peminjaman p
        JOIN mahasiswa m ON p.id_mahasiswa = m.id_mahasiswa
        JOIN detail_peminjaman dp ON p.id_peminjaman = dp.id_peminjaman
        JOIN buku b ON dp.id_buku = b.id_buku
        WHERE 1=1 $filter_tgl
        GROUP BY p.id_peminjaman ORDER BY p.created_at DESC
    ");
} else {
    $q = mysqli_query($koneksi, "
        SELECT pg.*, p.tanggal_jatuh_tempo, m.nama, m.nim, m.prodi,
               GROUP_CONCAT(b.judul SEPARATOR ', ') as judul_buku
        FROM pengembalian pg
        JOIN peminjaman p ON pg.id_peminjaman = p.id_peminjaman
        JOIN mahasiswa m ON p.id_mahasiswa = m.id_mahasiswa
        JOIN detail_peminjaman dp ON p.id_peminjaman = dp.id_peminjaman
        JOIN buku b ON dp.id_buku = b.id_buku
        WHERE 1=1 AND MONTH(pg.created_at)=$bulan AND YEAR(pg.created_at)=$tahun
        GROUP BY pg.id_pengembalian ORDER BY pg.created_at DESC
    ");
}

// Ringkasan
$total_pinjam  = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(*) as t FROM peminjaman WHERE MONTH(created_at)=$bulan AND YEAR(created_at)=$tahun"))['t'];
$total_kembali = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(*) as t FROM pengembalian WHERE MONTH(created_at)=$bulan AND YEAR(created_at)=$tahun"))['t'];
$total_denda   = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COALESCE(SUM(denda),0) as t FROM pengembalian WHERE MONTH(created_at)=$bulan AND YEAR(created_at)=$tahun"))['t'];

$nama_bulan = ['','Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];

require_once '../includes/header_admin.php';
?>

<div class="page-header">
    <div>
        <div class="page-header-title"><i class="fas fa-file-alt me-2"></i>Laporan</div>
        <div class="page-header-sub">Laporan peminjaman & pengembalian buku</div>
    </div>
    <button class="btn-gold" onclick="window.print()">
        <i class="fas fa-print"></i> Cetak / Export PDF
    </button>
</div>

<!-- Filter -->
<div class="card-dark mb-4">
    <div class="card-body-dark">
        <form method="GET" style="display:flex;gap:12px;flex-wrap:wrap;align-items:flex-end;">
            <div>
                <label class="form-label-dark">Jenis Laporan</label>
                <select name="jenis" class="form-control-dark" style="min-width:160px;">
                    <option value="peminjaman" <?= $jenis==='peminjaman'?'selected':'' ?>>Peminjaman</option>
                    <option value="pengembalian" <?= $jenis==='pengembalian'?'selected':'' ?>>Pengembalian</option>
                </select>
            </div>
            <div>
                <label class="form-label-dark">Bulan</label>
                <select name="bulan" class="form-control-dark">
                    <?php for ($i=1;$i<=12;$i++): ?>
                    <option value="<?=$i?>" <?= $i==$bulan?'selected':'' ?>><?= $nama_bulan[$i] ?></option>
                    <?php endfor; ?>
                </select>
            </div>
            <div>
                <label class="form-label-dark">Tahun</label>
                <select name="tahun" class="form-control-dark">
                    <?php for ($y=date('Y');$y>=2020;$y--): ?>
                    <option value="<?=$y?>" <?= $y==$tahun?'selected':'' ?>><?=$y?></option>
                    <?php endfor; ?>
                </select>
            </div>
            <div>
                <button type="submit" class="btn-gold"><i class="fas fa-filter"></i> Filter</button>
            </div>
        </form>
    </div>
</div>

<!-- Ringkasan -->
<div class="row g-3 mb-4">
    <div class="col-md-4">
        <div class="stat-card">
            <div class="stat-icon"><i class="fas fa-book-open"></i></div>
            <div class="stat-value"><?= $total_pinjam ?></div>
            <div class="stat-label">Total Peminjaman</div>
            <div style="font-size:11px;color:var(--text-muted);margin-top:4px;"><?= $nama_bulan[$bulan] ?> <?= $tahun ?></div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="stat-card">
            <div class="stat-icon"><i class="fas fa-undo"></i></div>
            <div class="stat-value"><?= $total_kembali ?></div>
            <div class="stat-label">Total Pengembalian</div>
            <div style="font-size:11px;color:var(--text-muted);margin-top:4px;"><?= $nama_bulan[$bulan] ?> <?= $tahun ?></div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="stat-card">
            <div class="stat-icon"><i class="fas fa-coins"></i></div>
            <div class="stat-value" style="font-size:18px;"><?= formatRupiah($total_denda) ?></div>
            <div class="stat-label">Total Denda</div>
            <div style="font-size:11px;color:var(--text-muted);margin-top:4px;"><?= $nama_bulan[$bulan] ?> <?= $tahun ?></div>
        </div>
    </div>
</div>

<!-- Tabel Laporan -->
<div class="card-dark">
    <div class="card-header-dark">
        <h5><i class="fas fa-table"></i> Laporan <?= ucfirst($jenis) ?> — <?= $nama_bulan[$bulan] ?> <?= $tahun ?></h5>
    </div>
    <div class="card-body-dark p-0">
        <div class="table-responsive">
            <table class="table-dark-custom" id="tabel-laporan">
                <thead>
                    <?php if ($jenis === 'peminjaman'): ?>
                    <tr><th>#</th><th>NIM</th><th>Nama</th><th>Prodi</th><th>Buku</th><th>Tgl Ajuan</th><th>Jatuh Tempo</th><th>Status</th></tr>
                    <?php else: ?>
                    <tr><th>#</th><th>NIM</th><th>Nama</th><th>Buku</th><th>Jatuh Tempo</th><th>Tgl Kembali</th><th>Terlambat</th><th>Denda</th></tr>
                    <?php endif; ?>
                </thead>
                <tbody>
                    <?php $no=1; while ($r = mysqli_fetch_assoc($q)): ?>
                    <tr>
                        <td style="color:var(--text-muted)"><?= $no++ ?></td>
                        <td style="font-family:monospace;color:var(--gold-dark)"><?= $r['nim'] ?></td>
                        <td style="font-weight:600;"><?= clean($r['nama']) ?></td>
                        <?php if ($jenis === 'peminjaman'): ?>
                        <td style="font-size:12px;color:var(--text-muted)"><?= clean($r['prodi'] ?? '-') ?></td>
                        <td style="font-size:12px;"><?= clean($r['judul_buku']) ?></td>
                        <td style="font-size:12px;color:var(--text-muted)"><?= formatTanggal($r['tanggal_pengajuan']) ?></td>
                        <td style="font-size:12px;"><?= $r['tanggal_jatuh_tempo'] ? formatTanggal($r['tanggal_jatuh_tempo']) : '-' ?></td>
                        <td><?= getBadgeStatus($r['status']) ?></td>
                        <?php else: ?>
                        <td style="font-size:12px;"><?= clean($r['judul_buku']) ?></td>
                        <td style="font-size:12px;color:var(--text-muted)"><?= formatTanggal($r['tanggal_jatuh_tempo']) ?></td>
                        <td style="font-size:12px;"><?= formatTanggal($r['tanggal_kembali']) ?></td>
                        <td>
                            <?php if ($r['terlambat'] > 0): ?>
                                <span class="badge-danger-dark"><?= $r['terlambat'] ?> hari</span>
                            <?php else: ?>
                                <span class="badge-success-dark">Tepat</span>
                            <?php endif; ?>
                        </td>
                        <td style="font-weight:600;color:<?= $r['denda']>0?'#ff8855':'var(--gold)' ?>">
                            <?= $r['denda'] > 0 ? formatRupiah($r['denda']) : '-' ?>
                        </td>
                        <?php endif; ?>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<style>
@media print {
    .sidebar, .topbar, .page-header .btn-gold, .card-dark:first-of-type { display: none !important; }
    .main-wrapper { margin-left: 0 !important; }
    body { background: white !important; color: black !important; }
    .table-dark-custom thead tr { background: #1a1a1a !important; color: white !important; -webkit-print-color-adjust: exact; }
    .card-dark { border: 1px solid #ccc !important; box-shadow: none !important; }
}
</style>

<?php require_once '../includes/footer_admin.php'; ?>
