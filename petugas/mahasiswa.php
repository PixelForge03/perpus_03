<?php
session_start();
require_once '../koneksi.php';
$page_title = 'Daftar Mahasiswa';

$search = clean($_GET['search'] ?? '');
$page   = max(1, (int)($_GET['page'] ?? 1));
$limit  = 15; $offset = ($page-1)*$limit;
$where  = $search ? "WHERE nim LIKE '%$search%' OR nama LIKE '%$search%' OR prodi LIKE '%$search%'" : '';
$total  = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(*) as t FROM mahasiswa $where"))['t'];
$total_page = ceil($total/$limit);

$q = mysqli_query($koneksi,
    "SELECT m.*,
            (SELECT COUNT(*) FROM peminjaman WHERE id_mahasiswa=m.id_mahasiswa AND status='disetujui') as pinjam_aktif,
            (SELECT COUNT(*) FROM peminjaman WHERE id_mahasiswa=m.id_mahasiswa) as total_pinjam
     FROM mahasiswa m $where ORDER BY m.nama ASC LIMIT $limit OFFSET $offset");

require_once '../includes/header_admin.php';
?>

<div class="page-header">
    <div>
        <div class="page-header-title"><i class="fas fa-users me-2"></i>Daftar Mahasiswa</div>
        <div class="page-header-sub">Data anggota perpustakaan</div>
    </div>
    <div style="font-size:13px;color:var(--text-muted);">
        Total: <strong style="color:var(--gold);"><?=$total?></strong> mahasiswa
    </div>
</div>

<div class="card-dark mb-4">
    <div class="card-body-dark">
        <form method="GET">
            <div class="search-dark">
                <input type="text" name="search" value="<?=$search?>" placeholder="Cari NIM, nama, atau prodi...">
                <button type="submit"><i class="fas fa-search me-1"></i> Cari</button>
            </div>
        </form>
    </div>
</div>

<div class="card-dark">
    <div class="card-body-dark p-0">
        <div class="table-responsive">
            <table class="table-dark-custom">
                <thead>
                    <tr><th>#</th><th>Foto</th><th>NIM</th><th>Nama</th><th>Prodi</th><th>Pinjam Aktif</th><th>Total Pinjam</th><th>Status</th></tr>
                </thead>
                <tbody>
                    <?php $no=$offset+1; while($r=mysqli_fetch_assoc($q)): ?>
                    <tr>
                        <td style="color:var(--text-muted)"><?=$no++?></td>
                        <td><img src="../uploads/foto/<?=$r['foto']?>" onerror="this.src='../assets/img/default.png'" class="avatar avatar-sm"></td>
                        <td style="font-family:monospace;color:var(--gold-dark);"><?=$r['nim']?></td>
                        <td style="font-weight:600;"><?=clean($r['nama'])?></td>
                        <td style="font-size:12px;color:var(--text-muted)"><?=clean($r['prodi']??'-')?></td>
                        <td>
                            <?php if($r['pinjam_aktif']>0): ?>
                            <span class="badge-warning-dark"><?=$r['pinjam_aktif']?> aktif</span>
                            <?php else: ?>
                            <span style="color:var(--text-muted);font-size:12px;">-</span>
                            <?php endif; ?>
                        </td>
                        <td style="font-weight:600;color:var(--gold);"><?=$r['total_pinjam']?>x</td>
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
    <?php for($i=1;$i<=$total_page;$i++): ?>
    <a href="?page=<?=$i?>&search=<?=$search?>" class="<?=$i==$page?'active':''?>"><?=$i?></a>
    <?php endfor; ?>
</div>
<?php endif; ?>

<?php require_once '../includes/footer_admin.php'; ?>
