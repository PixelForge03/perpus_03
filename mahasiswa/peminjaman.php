<?php
session_start();
require_once '../koneksi.php';
$page_title = 'Peminjaman Saya';

$id_mhs = $_SESSION['user_id'];
$filter = clean($_GET['filter'] ?? 'semua');

$where = "WHERE p.id_mahasiswa=$id_mhs";
if ($filter !== 'semua') $where .= " AND p.status='$filter'";

$q = mysqli_query($koneksi, "
    SELECT p.*, GROUP_CONCAT(b.judul SEPARATOR '||') as judul_buku,
           GROUP_CONCAT(b.cover SEPARATOR '||') as covers
    FROM peminjaman p
    JOIN detail_peminjaman dp ON p.id_peminjaman=dp.id_peminjaman
    JOIN buku b ON dp.id_buku=b.id_buku
    $where
    GROUP BY p.id_peminjaman ORDER BY p.created_at DESC
");

require_once '../includes/header_mahasiswa.php';
?>

<div class="page-header">
    <div>
        <div class="page-header-title"><i class="fas fa-book-open me-2"></i>Peminjaman Saya</div>
        <div class="page-header-sub">Pantau status dan riwayat peminjaman buku</div>
    </div>
    <a href="katalog.php" class="btn-gold" style="padding:9px 18px;font-size:13px;">
        <i class="fas fa-plus"></i> Pinjam Buku
    </a>
</div>

<!-- Filter -->
<div class="filter-chips mb-4">
    <?php
    $filters = ['semua'=>'Semua','menunggu'=>'⏳ Menunggu','disetujui'=>'✅ Aktif','dikembalikan'=>'📦 Selesai','ditolak'=>'❌ Ditolak'];
    foreach ($filters as $k=>$v):
    ?>
    <a href="?filter=<?=$k?>" class="chip <?=$filter===$k?'active':''?>"><?=$v?></a>
    <?php endforeach; ?>
</div>

<!-- Daftar Peminjaman -->
<div style="display:flex;flex-direction:column;gap:12px;">
    <?php if (mysqli_num_rows($q) === 0): ?>
    <div class="card-dark">
        <div class="card-body-dark" style="text-align:center;padding:60px;">
            <i class="fas fa-book" style="font-size:48px;color:var(--text-muted);margin-bottom:16px;opacity:0.3;"></i>
            <h5 style="color:var(--text-muted);">Belum ada peminjaman</h5>
            <a href="katalog.php" class="btn-gold mt-3" style="padding:10px 20px;">Cari Buku Sekarang</a>
        </div>
    </div>
    <?php endif; ?>

    <?php while ($r = mysqli_fetch_assoc($q)):
        $denda_est = ($r['status']==='disetujui' && $r['tanggal_jatuh_tempo']) ? hitungDenda($r['tanggal_jatuh_tempo']) : 0;
        $terlambat = $denda_est > 0;
        $buku_list = explode('||', $r['judul_buku']);
    ?>
    <div class="card-dark" style="<?= $terlambat ? 'border-color:#4a1a1a;' : '' ?>">
        <?php if ($terlambat): ?>
        <div style="position:absolute;top:0;left:0;right:0;height:3px;background:linear-gradient(90deg,#c62828,#ff5555,#c62828);border-radius:16px 16px 0 0;"></div>
        <?php endif; ?>
        <div class="card-body-dark">
            <div style="display:flex;justify-content:space-between;align-items:flex-start;flex-wrap:wrap;gap:12px;">
                <div style="flex:1;min-width:200px;">
                    <!-- Buku -->
                    <?php foreach ($buku_list as $judul): ?>
                    <div style="display:flex;align-items:center;gap:8px;margin-bottom:6px;">
                        <span style="font-size:18px;">📖</span>
                        <span style="font-size:14px;font-weight:600;color:var(--text-main);"><?= clean($judul) ?></span>
                    </div>
                    <?php endforeach; ?>

                    <div style="display:flex;flex-wrap:wrap;gap:16px;margin-top:10px;font-size:12px;color:var(--text-muted);">
                        <span><i class="fas fa-calendar-plus me-1"></i>Diajukan: <?= formatTanggal($r['tanggal_pengajuan']) ?></span>
                        <?php if ($r['tanggal_pinjam']): ?>
                        <span><i class="fas fa-calendar-check me-1"></i>Dipinjam: <?= formatTanggal($r['tanggal_pinjam']) ?></span>
                        <?php endif; ?>
                        <?php if ($r['tanggal_jatuh_tempo']): ?>
                        <span style="color:<?= $terlambat?'#ff8855':'var(--gold-dark)' ?>;">
                            <i class="fas fa-clock me-1"></i>Jatuh Tempo: <?= formatTanggal($r['tanggal_jatuh_tempo']) ?>
                        </span>
                        <?php endif; ?>
                    </div>

                    <?php if ($terlambat): ?>
                    <div style="margin-top:10px;background:#1a0505;border:1px solid #4a1a1a;border-radius:8px;padding:8px 12px;font-size:13px;color:#ff8855;">
                        <i class="fas fa-exclamation-triangle me-1"></i>
                        <strong>Terlambat!</strong> Estimasi denda: <strong><?= formatRupiah($denda_est) ?></strong>
                    </div>
                    <?php endif; ?>

                    <?php if ($r['catatan'] && $r['status']==='ditolak'): ?>
                    <div style="margin-top:8px;background:#1a0505;border:1px solid #3d1500;border-radius:8px;padding:8px 12px;font-size:12px;color:#ff8855;">
                        <i class="fas fa-comment me-1"></i>Alasan: <?= clean($r['catatan']) ?>
                    </div>
                    <?php endif; ?>
                </div>

                <div style="display:flex;flex-direction:column;align-items:flex-end;gap:8px;">
                    <?= getBadgeStatus($r['status']) ?>
                    <div style="font-size:11px;color:var(--text-muted);">#<?= str_pad($r['id_peminjaman'],5,'0',STR_PAD_LEFT) ?></div>
                </div>
            </div>
        </div>
    </div>
    <?php endwhile; ?>
</div>

<?php require_once '../includes/footer_mhs.php'; ?>
