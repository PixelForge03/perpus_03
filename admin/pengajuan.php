<?php
session_start();
require_once '../koneksi.php';
$page_title = 'Pengajuan Peminjaman';

// ─── PROSES APPROVE / TOLAK ───
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id  = (int)$_POST['id_peminjaman'];
    $aksi = $_POST['aksi'];

    if ($aksi === 'approve') {
        $tgl_pinjam = date('Y-m-d');
        $tgl_jatuh  = date('Y-m-d', strtotime('+7 days'));
        // Update status peminjaman
        $stmt = mysqli_prepare($koneksi, "UPDATE peminjaman SET status='disetujui', tanggal_pinjam=?, tanggal_jatuh_tempo=? WHERE id_peminjaman=?");
        mysqli_stmt_bind_param($stmt, 'ssi', $tgl_pinjam, $tgl_jatuh, $id);
        mysqli_stmt_execute($stmt);
        // Kurangi stok buku
        mysqli_query($koneksi, "UPDATE buku b JOIN detail_peminjaman dp ON b.id_buku=dp.id_buku SET b.stok_tersedia = b.stok_tersedia - dp.jumlah WHERE dp.id_peminjaman=$id AND b.stok_tersedia > 0");
        $_SESSION['flash_success'] = 'Pengajuan berhasil disetujui!';
    } elseif ($aksi === 'tolak') {
        $catatan = clean($_POST['catatan'] ?? 'Ditolak oleh petugas.');
        $stmt = mysqli_prepare($koneksi, "UPDATE peminjaman SET status='ditolak', catatan=? WHERE id_peminjaman=?");
        mysqli_stmt_bind_param($stmt, 'si', $catatan, $id);
        mysqli_stmt_execute($stmt);
        $_SESSION['flash_success'] = 'Pengajuan telah ditolak.';
    }
    redirect('pengajuan.php');
}

// ─── Filter ───
$filter = clean($_GET['filter'] ?? 'menunggu');
$where  = "WHERE p.status = '$filter'";

$q = mysqli_query($koneksi, "
    SELECT p.*, m.nama, m.nim, m.foto,
           GROUP_CONCAT(b.judul SEPARATOR '||') as judul_buku,
           GROUP_CONCAT(b.id_buku SEPARATOR ',') as id_buku
    FROM peminjaman p
    JOIN mahasiswa m ON p.id_mahasiswa = m.id_mahasiswa
    JOIN detail_peminjaman dp ON p.id_peminjaman = dp.id_peminjaman
    JOIN buku b ON dp.id_buku = b.id_buku
    $where
    GROUP BY p.id_peminjaman
    ORDER BY p.created_at DESC
");

$total_menunggu = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(*) as t FROM peminjaman WHERE status='menunggu'"))['t'];

require_once '../includes/header_admin.php';
?>

<div class="page-header">
    <div>
        <div class="page-header-title"><i class="fas fa-inbox me-2"></i>Pengajuan Peminjaman</div>
        <div class="page-header-sub">Kelola permohonan peminjaman dari mahasiswa</div>
    </div>
</div>

<!-- Filter Tabs -->
<div class="filter-chips mb-4">
    <?php
    $filters = ['menunggu'=>'⏳ Menunggu','disetujui'=>'✅ Disetujui','ditolak'=>'❌ Ditolak'];
    foreach ($filters as $k => $v):
    ?>
    <a href="?filter=<?= $k ?>" class="chip <?= $filter===$k ? 'active' : '' ?>">
        <?= $v ?>
        <?php if ($k==='menunggu' && $total_menunggu > 0): ?>
            <span style="background:var(--gold);color:#0a0a00;border-radius:10px;padding:1px 7px;font-size:10px;margin-left:4px;"><?= $total_menunggu ?></span>
        <?php endif; ?>
    </a>
    <?php endforeach; ?>
</div>

<div class="card-dark">
    <div class="card-body-dark p-0">
        <div class="table-responsive">
            <table class="table-dark-custom">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Pemohon</th>
                        <th>Buku Dipinjam</th>
                        <th>Tgl Pengajuan</th>
                        <?php if ($filter !== 'menunggu'): ?>
                        <th>Jatuh Tempo</th>
                        <?php endif; ?>
                        <th>Status</th>
                        <?php if ($filter === 'menunggu'): ?>
                        <th>Aksi</th>
                        <?php endif; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php $no=1; while ($r = mysqli_fetch_assoc($q)): ?>
                    <tr>
                        <td style="color:var(--text-muted)"><?= $no++ ?></td>
                        <td>
                            <div style="display:flex;align-items:center;gap:10px;">
                                <img src="../uploads/foto/<?= $r['foto'] ?>"
                                     onerror="this.src='../assets/img/default.png'"
                                     class="avatar avatar-sm">
                                <div>
                                    <div style="font-weight:600;"><?= clean($r['nama']) ?></div>
                                    <div style="font-size:11px;color:var(--text-muted)"><?= $r['nim'] ?></div>
                                </div>
                            </div>
                        </td>
                        <td>
                            <?php foreach (explode('||', $r['judul_buku']) as $judul): ?>
                            <div style="font-size:13px;">📖 <?= clean($judul) ?></div>
                            <?php endforeach; ?>
                        </td>
                        <td style="font-size:12px;color:var(--text-muted)"><?= formatTanggal($r['tanggal_pengajuan']) ?></td>
                        <?php if ($filter !== 'menunggu'): ?>
                        <td style="font-size:12px;color:var(--text-muted)"><?= $r['tanggal_jatuh_tempo'] ? formatTanggal($r['tanggal_jatuh_tempo']) : '-' ?></td>
                        <?php endif; ?>
                        <td><?= getBadgeStatus($r['status']) ?></td>
                        <?php if ($filter === 'menunggu'): ?>
                        <td>
                            <button class="btn-dark-sm btn-success-sm"
                                onclick="approveAjuan(<?= $r['id_peminjaman'] ?>, '<?= addslashes($r['nama']) ?>')">
                                <i class="fas fa-check"></i> Setujui
                            </button>
                            <button class="btn-dark-sm btn-danger-sm ms-1"
                                onclick="tolakAjuan(<?= $r['id_peminjaman'] ?>, '<?= addslashes($r['nama']) ?>')">
                                <i class="fas fa-times"></i> Tolak
                            </button>
                        </td>
                        <?php endif; ?>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Form Approve -->
<form method="POST" id="formApprove">
    <input type="hidden" name="aksi" value="approve">
    <input type="hidden" name="id_peminjaman" id="approve_id">
</form>

<!-- Form Tolak -->
<form method="POST" id="formTolak">
    <input type="hidden" name="aksi" value="tolak">
    <input type="hidden" name="id_peminjaman" id="tolak_id">
    <input type="hidden" name="catatan" id="tolak_catatan">
</form>

<script>
function approveAjuan(id, nama) {
    Swal.fire({
        title: 'Setujui Pengajuan?',
        html: `Pengajuan dari <strong>${nama}</strong> akan disetujui. Jatuh tempo: <strong>7 hari</strong>.`,
        icon: 'question',
        showCancelButton: true,
        confirmButtonText: '✅ Ya, Setujui',
        cancelButtonText: 'Batal',
        background: '#141200', color: '#f0c040',
        confirmButtonColor: '#2e7d32', cancelButtonColor: '#333'
    }).then(r => {
        if (r.isConfirmed) {
            document.getElementById('approve_id').value = id;
            document.getElementById('formApprove').submit();
        }
    });
}

function tolakAjuan(id, nama) {
    Swal.fire({
        title: 'Tolak Pengajuan?',
        html: `Pengajuan dari <strong>${nama}</strong>`,
        input: 'textarea',
        inputPlaceholder: 'Alasan penolakan (opsional)...',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonText: '❌ Ya, Tolak',
        cancelButtonText: 'Batal',
        background: '#141200', color: '#f0c040',
        confirmButtonColor: '#c62828', cancelButtonColor: '#333'
    }).then(r => {
        if (r.isConfirmed) {
            document.getElementById('tolak_id').value      = id;
            document.getElementById('tolak_catatan').value = r.value || 'Ditolak oleh petugas.';
            document.getElementById('formTolak').submit();
        }
    });
}
</script>

<?php require_once '../includes/footer_admin.php'; ?>
