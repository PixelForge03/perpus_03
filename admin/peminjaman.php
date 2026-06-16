<?php
session_start();
require_once '../koneksi.php';
$page_title = 'Data Peminjaman';

$filter = clean($_GET['filter'] ?? 'semua');
$search = clean($_GET['search'] ?? '');
$page   = max(1, (int)($_GET['page'] ?? 1));
$limit  = 15; $offset = ($page-1)*$limit;

$where = "WHERE 1=1";
if ($filter !== 'semua') $where .= " AND p.status='$filter'";
if ($search) $where .= " AND (m.nama LIKE '%$search%' OR m.nim LIKE '%$search%')";

$total = mysqli_fetch_assoc(mysqli_query($koneksi,
    "SELECT COUNT(DISTINCT p.id_peminjaman) as t FROM peminjaman p
     JOIN mahasiswa m ON p.id_mahasiswa=m.id_mahasiswa $where"))['t'];
$total_page = ceil($total/$limit);

$q = mysqli_query($koneksi, "
    SELECT p.*, m.nama, m.nim, m.foto,
           GROUP_CONCAT(b.judul SEPARATOR ', ') as judul_buku,
           DATEDIFF(CURDATE(), p.tanggal_jatuh_tempo) as hari_telat
    FROM peminjaman p
    JOIN mahasiswa m ON p.id_mahasiswa=m.id_mahasiswa
    JOIN detail_peminjaman dp ON p.id_peminjaman=dp.id_peminjaman
    JOIN buku b ON dp.id_buku=b.id_buku
    $where GROUP BY p.id_peminjaman
    ORDER BY p.created_at DESC LIMIT $limit OFFSET $offset");

// Summary
$summary = mysqli_fetch_assoc(mysqli_query($koneksi,
    "SELECT SUM(status='menunggu') as menunggu, SUM(status='disetujui') as aktif,
            SUM(status='dikembalikan') as selesai, SUM(status='ditolak') as ditolak
     FROM peminjaman"));

require_once '../includes/header_admin.php';
?>

<div class="page-header">
    <div>
        <div class="page-header-title"><i class="fas fa-book-open me-2"></i>Data Peminjaman</div>
        <div class="page-header-sub">Monitor seluruh transaksi peminjaman</div>
    </div>
</div>

<!-- Summary chips -->
<div style="display:flex;gap:10px;flex-wrap:wrap;margin-bottom:20px;">
    <?php
    $chips = [
        ['semua',       'Semua',    null,               'var(--gold)'],
        ['menunggu',    'Menunggu', $summary['menunggu'],'#ffb74d'],
        ['disetujui',   'Aktif',    $summary['aktif'],   '#64b5f6'],
        ['dikembalikan','Selesai',  $summary['selesai'], '#aadd55'],
        ['ditolak',     'Ditolak',  $summary['ditolak'], '#ff8855'],
    ];
    foreach ($chips as $c): ?>
    <a href="?filter=<?=$c[0]?>&search=<?=$search?>" class="chip <?=$filter===$c[0]?'active':''?>">
        <?=$c[1]?>
        <?php if($c[2]): ?>
        <span style="background:<?=$c[3]?>30;color:<?=$c[3]?>;border-radius:10px;padding:1px 7px;font-size:10px;margin-left:4px;"><?=$c[2]?></span>
        <?php endif; ?>
    </a>
    <?php endforeach; ?>
</div>

<div class="card-dark mb-4">
    <div class="card-body-dark">
        <form method="GET" style="display:flex;gap:10px;flex-wrap:wrap;">
            <input type="hidden" name="filter" value="<?=$filter?>">
            <div class="search-dark" style="flex:1;">
                <input type="text" name="search" value="<?=$search?>" placeholder="Cari nama atau NIM...">
                <button type="submit"><i class="fas fa-search me-1"></i> Cari</button>
            </div>
        </form>
    </div>
</div>

<div class="card-dark">
    <div class="card-header-dark">
        <h5><i class="fas fa-table"></i> Daftar Peminjaman
            <span style="font-size:13px;font-weight:400;color:var(--text-muted);">(<?=$total?>)</span>
        </h5>
    </div>
    <div class="card-body-dark p-0">
        <div class="table-responsive">
            <table class="table-dark-custom">
                <thead>
                    <tr><th>#</th><th>Mahasiswa</th><th>Buku</th><th>Tgl Ajuan</th><th>Jatuh Tempo</th><th>Status</th></tr>
                </thead>
                <tbody>
                    <?php $no=$offset+1; while($r=mysqli_fetch_assoc($q)):
                        $telat = (int)$r['hari_telat'];
                    ?>
                    <tr style="<?=$telat>0&&$r['status']==='disetujui'?'background:rgba(198,40,40,0.03);':''?>">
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
                        <td style="font-size:12px;max-width:200px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;" title="<?=clean($r['judul_buku'])?>">
                            <?=clean($r['judul_buku'])?>
                        </td>
                        <td style="font-size:12px;color:var(--text-muted)"><?=formatTanggal($r['tanggal_pengajuan'])?></td>
                        <td>
                            <?php if($r['tanggal_jatuh_tempo']): ?>
                            <div style="font-size:12px;color:<?=$telat>0&&$r['status']==='disetujui'?'#ff8855':'var(--text-muted)'?>;">
                                <?=formatTanggal($r['tanggal_jatuh_tempo'])?>
                                <?php if($telat>0&&$r['status']==='disetujui'): ?>
                                <div style="font-size:10px;">⚠️ +<?=$telat?> hari</div>
                                <?php endif; ?>
                            </div>
                            <?php else: ?>
                            <span style="color:var(--text-muted);font-size:12px;">-</span>
                            <?php endif; ?>
                        </td>
                        <td><?=getBadgeStatus($r['status'])?></td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php if($total_page>1): ?>
<div class="pagination-dark mt-3">
    <?php if($page>1): ?><a href="?filter=<?=$filter?>&search=<?=$search?>&page=<?=$page-1?>">‹</a><?php endif; ?>
    <?php for($i=1;$i<=$total_page;$i++): ?>
    <a href="?filter=<?=$filter?>&search=<?=$search?>&page=<?=$i?>" class="<?=$i==$page?'active':''?>"><?=$i?></a>
    <?php endfor; ?>
    <?php if($page<$total_page): ?><a href="?filter=<?=$filter?>&search=<?=$search?>&page=<?=$page+1?>">›</a><?php endif; ?>
</div>
<?php endif; ?>

<?php require_once '../includes/footer_admin.php'; ?>
