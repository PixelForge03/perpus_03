<?php
session_start();
require_once '../koneksi.php';
$page_title = 'Riwayat Peminjaman';

$id_mhs = $_SESSION['user_id'];

// ─── Filter & Pagination ───
$filter = clean($_GET['filter'] ?? 'semua');
$page   = max(1, (int)($_GET['page'] ?? 1));
$limit  = 10;
$offset = ($page - 1) * $limit;

$where = "WHERE p.id_mahasiswa = $id_mhs";
if ($filter !== 'semua') $where .= " AND p.status = '$filter'";

$total_rows = mysqli_fetch_assoc(mysqli_query($koneksi,
    "SELECT COUNT(DISTINCT p.id_peminjaman) as t FROM peminjaman p $where"))['t'];
$total_page = ceil($total_rows / $limit);

$q = mysqli_query($koneksi, "
    SELECT p.*,
           GROUP_CONCAT(b.judul  SEPARATOR '||') AS judul_buku,
           GROUP_CONCAT(b.penulis SEPARATOR '||') AS penulis_buku,
           GROUP_CONCAT(b.cover   SEPARATOR '||') AS covers,
           pg.tanggal_kembali, pg.terlambat, pg.denda
    FROM peminjaman p
    JOIN detail_peminjaman dp ON p.id_peminjaman = dp.id_peminjaman
    JOIN buku b ON dp.id_buku = b.id_buku
    LEFT JOIN pengembalian pg ON p.id_peminjaman = pg.id_peminjaman
    $where
    GROUP BY p.id_peminjaman
    ORDER BY p.created_at DESC
    LIMIT $limit OFFSET $offset
");

$rows = [];
while ($r = mysqli_fetch_assoc($q)) $rows[] = $r;

// ─── Statistik ringkasan ───
$stats_all = mysqli_fetch_assoc(mysqli_query($koneksi,
    "SELECT
        COUNT(*) as total,
        SUM(status='menunggu') as menunggu,
        SUM(status='disetujui') as disetujui,
        SUM(status='dikembalikan') as dikembalikan,
        SUM(status='ditolak') as ditolak
     FROM peminjaman WHERE id_mahasiswa=$id_mhs"));

require_once '../includes/header_mahasiswa.php';
?>

<div class="page-header">
    <div>
        <div class="page-header-title"><i class="fas fa-history me-2"></i>Riwayat Peminjaman</div>
        <div class="page-header-sub">Seluruh histori peminjaman buku kamu</div>
    </div>
    <a href="katalog.php" class="btn-gold" style="padding:9px 18px;font-size:13px;">
        <i class="fas fa-plus"></i> Pinjam Buku
    </a>
</div>

<!-- ─── STAT CARDS ─── -->
<div class="row g-3 mb-4">
    <?php
    $cards = [
        ['fa-list',        'Total',        $stats_all['total'],       'var(--gold)',    'semua'],
        ['fa-clock',       'Menunggu',     $stats_all['menunggu'],    '#ffb74d',        'menunggu'],
        ['fa-book-open',   'Aktif',        $stats_all['disetujui'],   '#64b5f6',        'disetujui'],
        ['fa-check-circle','Selesai',      $stats_all['dikembalikan'],'#aadd55',        'dikembalikan'],
        ['fa-times-circle','Ditolak',      $stats_all['ditolak'],     '#ff8855',        'ditolak'],
    ];
    foreach ($cards as $c): ?>
    <div class="col-6 col-md">
        <a href="?filter=<?= $c[4] ?>" style="text-decoration:none;">
            <div class="stat-card" style="<?= $filter===$c[4] ? 'border-color:'.$c[3].';box-shadow:0 0 0 1px '.$c[3].'40;' : '' ?>">
                <div class="stat-icon" style="color:<?= $c[3] ?>;background:<?= $c[3] ?>18;border-color:<?= $c[3] ?>30;">
                    <i class="fas <?= $c[0] ?>"></i>
                </div>
                <div class="stat-value" style="color:<?= $c[3] ?>"><?= $c[2] ?></div>
                <div class="stat-label"><?= $c[1] ?></div>
            </div>
        </a>
    </div>
    <?php endforeach; ?>
</div>

<!-- ─── FILTER CHIPS ─── -->
<div class="filter-chips mb-4">
    <?php
    $f_labels = [
        'semua'        => 'Semua',
        'menunggu'     => '⏳ Menunggu',
        'disetujui'    => '✅ Aktif',
        'dikembalikan' => '📦 Selesai',
        'ditolak'      => '❌ Ditolak',
    ];
    foreach ($f_labels as $k => $v): ?>
    <a href="?filter=<?= $k ?>" class="chip <?= $filter===$k ? 'active' : '' ?>"><?= $v ?></a>
    <?php endforeach; ?>
</div>

<!-- ─── DAFTAR RIWAYAT ─── -->
<?php if (empty($rows)): ?>
<div class="card-dark">
    <div class="card-body-dark" style="text-align:center;padding:60px;">
        <div style="font-size:52px;margin-bottom:16px;opacity:0.3;">📭</div>
        <h5 style="color:var(--text-muted);">Tidak ada data peminjaman</h5>
        <a href="katalog.php" class="btn-gold mt-3">Cari Buku</a>
    </div>
</div>
<?php else: ?>

<div style="display:flex;flex-direction:column;gap:12px;">
    <?php foreach ($rows as $r):
        $buku_arr   = explode('||', $r['judul_buku']);
        $penulis_arr= explode('||', $r['penulis_buku']);
        $terlambat  = (int)($r['terlambat'] ?? 0);
        $denda      = (float)($r['denda'] ?? 0);

        // Estimasi denda berjalan (jika masih dipinjam & sudah lewat jatuh tempo)
        $denda_est = 0;
        if ($r['status'] === 'disetujui' && $r['tanggal_jatuh_tempo']) {
            $denda_est = hitungDenda($r['tanggal_jatuh_tempo']);
        }

        $border_extra = '';
        if ($r['status'] === 'disetujui' && $denda_est > 0)  $border_extra = 'border-color:#4a1a1a;';
        if ($r['status'] === 'menunggu') $border_extra = 'border-color:rgba(201,168,76,0.3);';
    ?>
    <div class="card-dark" style="<?= $border_extra ?>">
        <div class="card-body-dark" style="padding:18px 20px;">
            <div style="display:flex;justify-content:space-between;align-items:flex-start;flex-wrap:wrap;gap:12px;">

                <!-- Kiri: Info Buku -->
                <div style="flex:1;min-width:200px;">
                    <!-- No. Transaksi -->
                    <div style="font-size:11px;color:var(--text-muted);margin-bottom:8px;font-family:monospace;">
                        #TRX<?= str_pad($r['id_peminjaman'], 5, '0', STR_PAD_LEFT) ?>
                        <span style="margin-left:8px;">·</span>
                        <span style="margin-left:8px;"><?= formatTanggal($r['tanggal_pengajuan']) ?></span>
                    </div>

                    <!-- Judul Buku -->
                    <?php foreach ($buku_arr as $idx => $judul): ?>
                    <div style="display:flex;align-items:flex-start;gap:8px;margin-bottom:5px;">
                        <span style="font-size:16px;flex-shrink:0;">📖</span>
                        <div>
                            <div style="font-size:14px;font-weight:600;color:var(--text-main);line-height:1.3;">
                                <?= clean($judul) ?>
                            </div>
                            <?php if (isset($penulis_arr[$idx])): ?>
                            <div style="font-size:11px;color:var(--text-muted);">
                                <?= clean($penulis_arr[$idx]) ?>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php endforeach; ?>

                    <!-- Timeline Info -->
                    <div style="display:flex;flex-wrap:wrap;gap:14px;margin-top:12px;font-size:12px;color:var(--text-muted);">
                        <span>
                            <i class="fas fa-paper-plane me-1" style="color:var(--gold-dark);"></i>
                            Diajukan: <?= formatTanggal($r['tanggal_pengajuan']) ?>
                        </span>
                        <?php if ($r['tanggal_pinjam']): ?>
                        <span>
                            <i class="fas fa-book-open me-1" style="color:#64b5f6;"></i>
                            Dipinjam: <?= formatTanggal($r['tanggal_pinjam']) ?>
                        </span>
                        <?php endif; ?>
                        <?php if ($r['tanggal_jatuh_tempo']): ?>
                        <span style="color:<?= ($r['status']==='disetujui' && $denda_est>0) ? '#ff8855' : 'var(--text-muted)' ?>">
                            <i class="fas fa-calendar-times me-1"></i>
                            Jatuh Tempo: <?= formatTanggal($r['tanggal_jatuh_tempo']) ?>
                        </span>
                        <?php endif; ?>
                        <?php if ($r['tanggal_kembali']): ?>
                        <span style="color:#aadd55;">
                            <i class="fas fa-undo me-1"></i>
                            Dikembalikan: <?= formatTanggal($r['tanggal_kembali']) ?>
                        </span>
                        <?php endif; ?>
                    </div>

                    <!-- Denda Info -->
                    <?php if ($denda > 0): ?>
                    <div style="margin-top:10px;display:inline-flex;align-items:center;gap:6px;background:rgba(198,40,40,0.08);border:1px solid rgba(198,40,40,0.2);border-radius:8px;padding:6px 12px;font-size:12px;">
                        <i class="fas fa-coins" style="color:#ff8855;"></i>
                        <span style="color:#ff8855;">Denda: <strong><?= formatRupiah($denda) ?></strong></span>
                        <span class="badge-success-dark" style="font-size:10px;padding:2px 7px;">Lunas</span>
                    </div>
                    <?php elseif ($denda_est > 0): ?>
                    <div style="margin-top:10px;display:inline-flex;align-items:center;gap:6px;background:rgba(198,40,40,0.08);border:1px solid rgba(198,40,40,0.2);border-radius:8px;padding:6px 12px;font-size:12px;">
                        <i class="fas fa-exclamation-triangle" style="color:#ff8855;"></i>
                        <span style="color:#ff8855;">Est. Denda Berjalan: <strong><?= formatRupiah($denda_est) ?></strong></span>
                    </div>
                    <?php endif; ?>

                    <!-- Catatan Penolakan -->
                    <?php if ($r['status'] === 'ditolak' && $r['catatan']): ?>
                    <div style="margin-top:10px;background:rgba(198,40,40,0.06);border:1px solid rgba(198,40,40,0.2);border-radius:8px;padding:8px 12px;font-size:12px;color:#ff8855;">
                        <i class="fas fa-comment-slash me-1"></i>
                        Alasan: <?= clean($r['catatan']) ?>
                    </div>
                    <?php endif; ?>
                </div>

                <!-- Kanan: Status + Aksi -->
                <div style="display:flex;flex-direction:column;align-items:flex-end;gap:10px;">
                    <?= getBadgeStatus($r['status']) ?>
                    <?php if ($r['status'] === 'disetujui'): ?>
                    <a href="detail_buku.php?id=<?= explode('||', $r['judul_buku'])[0] ?>"
                       class="btn-dark-sm" style="font-size:12px;">
                        <i class="fas fa-info-circle"></i> Detail
                    </a>
                    <?php endif; ?>
                    <?php if ($r['status'] === 'dikembalikan' && $terlambat === 0): ?>
                    <span style="font-size:11px;color:#aadd55;">
                        <i class="fas fa-medal me-1"></i>Tepat Waktu
                    </span>
                    <?php endif; ?>
                </div>

            </div>
        </div>
    </div>
    <?php endforeach; ?>
</div>

<!-- ─── PAGINATION ─── -->
<?php if ($total_page > 1): ?>
<div class="pagination-dark mt-4">
    <?php if ($page > 1): ?>
    <a href="?filter=<?= $filter ?>&page=<?= $page-1 ?>">‹ Prev</a>
    <?php endif; ?>
    <?php for ($i = 1; $i <= $total_page; $i++): ?>
    <a href="?filter=<?= $filter ?>&page=<?= $i ?>" class="<?= $i===$page ? 'active' : '' ?>"><?= $i ?></a>
    <?php endfor; ?>
    <?php if ($page < $total_page): ?>
    <a href="?filter=<?= $filter ?>&page=<?= $page+1 ?>">Next ›</a>
    <?php endif; ?>
</div>
<?php endif; ?>

<?php endif; ?>

<?php require_once '../includes/footer_mhs.php'; ?>
