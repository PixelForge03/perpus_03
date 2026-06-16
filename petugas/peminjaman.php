<?php
session_start();
require_once '../koneksi.php';
$page_title = 'Kelola Peminjaman';

$filter = clean($_GET['filter'] ?? 'disetujui');
$search = clean($_GET['search'] ?? '');

$where = "WHERE p.status='$filter'";
if ($search) $where .= " AND (m.nama LIKE '%$search%' OR m.nim LIKE '%$search%')";

$q = mysqli_query($koneksi, "
    SELECT p.*, m.nama, m.nim, m.foto,
           GROUP_CONCAT(b.judul SEPARATOR ', ') as judul_buku,
           DATEDIFF(CURDATE(), p.tanggal_jatuh_tempo) as hari_telat
    FROM peminjaman p
    JOIN mahasiswa m ON p.id_mahasiswa=m.id_mahasiswa
    JOIN detail_peminjaman dp ON p.id_peminjaman=dp.id_peminjaman
    JOIN buku b ON dp.id_buku=b.id_buku
    $where GROUP BY p.id_peminjaman
    ORDER BY p.tanggal_jatuh_tempo ASC");

require_once '../includes/header_admin.php';
?>

<div class="page-header">
    <div>
        <div class="page-header-title"><i class="fas fa-book-open me-2"></i>Kelola Peminjaman</div>
        <div class="page-header-sub">Monitor status peminjaman buku</div>
    </div>
</div>

<div class="card-dark mb-4">
    <div class="card-body-dark">
        <form method="GET" style="display:flex;gap:10px;flex-wrap:wrap;">
            <input type="hidden" name="filter" value="<?=$filter?>">
            <div class="search-dark" style="flex:1;">
                <input type="text" name="search" value="<?=$search?>" placeholder="Cari nama atau NIM mahasiswa...">
                <button type="submit"><i class="fas fa-search me-1"></i> Cari</button>
            </div>
        </form>
    </div>
</div>

<div class="filter-chips mb-4">
    <?php foreach(['disetujui'=>'✅ Aktif','menunggu'=>'⏳ Menunggu','dikembalikan'=>'📦 Selesai','ditolak'=>'❌ Ditolak'] as $k=>$v): ?>
    <a href="?filter=<?=$k?>&search=<?=$search?>" class="chip <?=$filter===$k?'active':''?>"><?=$v?></a>
    <?php endforeach; ?>
</div>

<div class="card-dark">
    <div class="card-body-dark p-0">
        <div class="table-responsive">
            <table class="table-dark-custom">
                <thead>
                    <tr><th>#</th><th>Mahasiswa</th><th>Buku</th><th>Dipinjam</th><th>Jatuh Tempo</th><th>Status</th></tr>
                </thead>
                <tbody>
                    <?php $no=1; while($r=mysqli_fetch_assoc($q)):
                        $telat = (int)$r['hari_telat'];
                    ?>
                    <tr style="<?=$telat>0&&$r['status']==='disetujui'?'background:rgba(198,40,40,0.04);':''?>">
                        <td style="color:var(--text-muted)"><?=$no++?></td>
                        <td>
                            <div style="display:flex;align-items:center;gap:8px;">
                                <img src="../uploads/foto/<?=$r['foto']?>" onerror="this.src='../assets/img/default.png'" class="avatar avatar-sm">
                                <div>
                                    <div style="font-weight:600;"><?=clean($r['nama'])?></div>
                                    <div style="font-size:11px;color:var(--text-muted)"><?=$r['nim']?></div>
                                </div>
                            </div>
                        </td>
                        <td style="font-size:13px;"><?=clean($r['judul_buku'])?></td>
                        <td style="font-size:12px;color:var(--text-muted)"><?=formatTanggal($r['tanggal_pinjam'])?></td>
                        <td>
                            <div style="font-size:12px;color:<?=$telat>0&&$r['status']==='disetujui'?'#ff8855':'var(--text-muted)'?>;">
                                <?=formatTanggal($r['tanggal_jatuh_tempo'])?>
                                <?php if($telat>0&&$r['status']==='disetujui'): ?>
                                <div style="font-size:11px;color:#ff8855;margin-top:2px;">⚠️ Terlambat <?=$telat?> hari</div>
                                <?php endif; ?>
                            </div>
                        </td>
                        <td>
                            <?=getBadgeStatus($r['status'])?>
                            <?php if($r['status']==='disetujui'): ?>
                            <div style="margin-top:4px;">
                                <a href="pengembalian.php" class="btn-dark-sm" style="font-size:11px;padding:4px 10px;">
                                    <i class="fas fa-undo"></i> Proses Kembali
                                </a>
                            </div>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once '../includes/footer_admin.php'; ?>
