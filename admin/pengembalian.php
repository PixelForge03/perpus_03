<?php
session_start();
require_once '../koneksi.php';
$page_title = 'Pengembalian Buku';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id_peminjaman  = (int)$_POST['id_peminjaman'];
    $tanggal_kembali = $_POST['tanggal_kembali'];

    // Hitung keterlambatan
    $q = mysqli_query($koneksi, "SELECT tanggal_jatuh_tempo FROM peminjaman WHERE id_peminjaman=$id_peminjaman");
    $pinjam = mysqli_fetch_assoc($q);
    $jatuh  = new DateTime($pinjam['tanggal_jatuh_tempo']);
    $kembali = new DateTime($tanggal_kembali);
    $terlambat = 0; $denda = 0;
    if ($kembali > $jatuh) {
        $terlambat = $kembali->diff($jatuh)->days;
        $denda = $terlambat * 1000;
    }

    // Simpan pengembalian
    $stmt = mysqli_prepare($koneksi, "INSERT INTO pengembalian (id_peminjaman,tanggal_kembali,terlambat,denda) VALUES (?,?,?,?)");
    mysqli_stmt_bind_param($stmt, 'isid', $id_peminjaman, $tanggal_kembali, $terlambat, $denda);
    mysqli_stmt_execute($stmt);

    // Update status peminjaman
    mysqli_query($koneksi, "UPDATE peminjaman SET status='dikembalikan' WHERE id_peminjaman=$id_peminjaman");

    // Kembalikan stok
    mysqli_query($koneksi, "UPDATE buku b JOIN detail_peminjaman dp ON b.id_buku=dp.id_buku SET b.stok_tersedia = b.stok_tersedia + dp.jumlah WHERE dp.id_peminjaman=$id_peminjaman");

    $_SESSION['flash_success'] = 'Pengembalian berhasil dicatat!' . ($denda > 0 ? " Denda: " . formatRupiah($denda) : '');
    redirect('pengembalian.php');
}

// Data peminjaman aktif (disetujui)
$q_aktif = mysqli_query($koneksi, "
    SELECT p.*, m.nama, m.nim,
           GROUP_CONCAT(b.judul SEPARATOR ', ') as judul_buku
    FROM peminjaman p
    JOIN mahasiswa m ON p.id_mahasiswa = m.id_mahasiswa
    JOIN detail_peminjaman dp ON p.id_peminjaman = dp.id_peminjaman
    JOIN buku b ON dp.id_buku = b.id_buku
    WHERE p.status = 'disetujui'
    GROUP BY p.id_peminjaman
    ORDER BY p.tanggal_jatuh_tempo ASC
");

// Riwayat pengembalian
$q_riwayat = mysqli_query($koneksi, "
    SELECT pg.*, p.tanggal_jatuh_tempo, m.nama, m.nim,
           GROUP_CONCAT(b.judul SEPARATOR ', ') as judul_buku
    FROM pengembalian pg
    JOIN peminjaman p ON pg.id_peminjaman = p.id_peminjaman
    JOIN mahasiswa m ON p.id_mahasiswa = m.id_mahasiswa
    JOIN detail_peminjaman dp ON p.id_peminjaman = dp.id_peminjaman
    JOIN buku b ON dp.id_buku = b.id_buku
    GROUP BY pg.id_pengembalian
    ORDER BY pg.created_at DESC LIMIT 20
");

require_once '../includes/header_admin.php';
?>

<div class="page-header">
    <div>
        <div class="page-header-title"><i class="fas fa-undo me-2"></i>Pengembalian Buku</div>
        <div class="page-header-sub">Proses pengembalian dan hitung denda keterlambatan</div>
    </div>
</div>

<!-- Peminjaman Aktif -->
<div class="card-dark mb-4">
    <div class="card-header-dark">
        <h5><i class="fas fa-clock"></i> Peminjaman Aktif (Belum Dikembalikan)</h5>
    </div>
    <div class="card-body-dark p-0">
        <div class="table-responsive">
            <table class="table-dark-custom">
                <thead>
                    <tr><th>#</th><th>Mahasiswa</th><th>Buku</th><th>Jatuh Tempo</th><th>Denda Est.</th><th>Aksi</th></tr>
                </thead>
                <tbody>
                    <?php $no=1; while ($r = mysqli_fetch_assoc($q_aktif)):
                        $denda_est = hitungDenda($r['tanggal_jatuh_tempo']);
                        $terlambat = $denda_est > 0;
                    ?>
                    <tr <?= $terlambat ? 'style="background:rgba(198,40,40,0.05)"' : '' ?>>
                        <td style="color:var(--text-muted)"><?= $no++ ?></td>
                        <td>
                            <div style="font-weight:600;"><?= clean($r['nama']) ?></div>
                            <div style="font-size:11px;color:var(--text-muted)"><?= $r['nim'] ?></div>
                        </td>
                        <td style="font-size:13px;"><?= clean($r['judul_buku']) ?></td>
                        <td>
                            <span style="font-size:13px;color:<?= $terlambat ? '#ff8855' : 'var(--gold)' ?>;">
                                <?= formatTanggal($r['tanggal_jatuh_tempo']) ?>
                                <?= $terlambat ? '<br><span style="font-size:11px;color:#ff8855;">⚠️ Terlambat</span>' : '' ?>
                            </span>
                        </td>
                        <td>
                            <?php if ($denda_est > 0): ?>
                                <span class="badge-danger-dark"><?= formatRupiah($denda_est) ?></span>
                            <?php else: ?>
                                <span style="color:var(--text-muted);font-size:12px;">Tidak ada</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <button class="btn-gold" style="padding:6px 14px;font-size:12px;"
                                onclick="prosesKembali(<?= $r['id_peminjaman'] ?>, '<?= addslashes($r['nama']) ?>', '<?= $r['tanggal_jatuh_tempo'] ?>')">
                                <i class="fas fa-undo"></i> Proses
                            </button>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Riwayat -->
<div class="card-dark">
    <div class="card-header-dark">
        <h5><i class="fas fa-history"></i> Riwayat Pengembalian</h5>
    </div>
    <div class="card-body-dark p-0">
        <div class="table-responsive">
            <table class="table-dark-custom">
                <thead>
                    <tr><th>#</th><th>Mahasiswa</th><th>Buku</th><th>Jatuh Tempo</th><th>Tgl Kembali</th><th>Terlambat</th><th>Denda</th></tr>
                </thead>
                <tbody>
                    <?php $no=1; while ($r = mysqli_fetch_assoc($q_riwayat)): ?>
                    <tr>
                        <td style="color:var(--text-muted)"><?= $no++ ?></td>
                        <td>
                            <div style="font-weight:600;"><?= clean($r['nama']) ?></div>
                            <div style="font-size:11px;color:var(--text-muted)"><?= $r['nim'] ?></div>
                        </td>
                        <td style="font-size:13px;"><?= clean($r['judul_buku']) ?></td>
                        <td style="font-size:12px;color:var(--text-muted)"><?= formatTanggal($r['tanggal_jatuh_tempo']) ?></td>
                        <td style="font-size:12px;"><?= formatTanggal($r['tanggal_kembali']) ?></td>
                        <td>
                            <?php if ($r['terlambat'] > 0): ?>
                                <span class="badge-danger-dark"><?= $r['terlambat'] ?> hari</span>
                            <?php else: ?>
                                <span class="badge-success-dark">Tepat waktu</span>
                            <?php endif; ?>
                        </td>
                        <td style="font-weight:600;color:<?= $r['denda'] > 0 ? '#ff8855' : 'var(--gold)' ?>">
                            <?= $r['denda'] > 0 ? formatRupiah($r['denda']) : '-' ?>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Form Proses Kembali -->
<form method="POST" id="formKembali">
    <input type="hidden" name="id_peminjaman" id="kembali_id">
    <input type="hidden" name="tanggal_kembali" id="kembali_tgl">
</form>

<script>
function prosesKembali(id, nama, jatuhTempo) {
    Swal.fire({
        title: 'Proses Pengembalian',
        html: `Mahasiswa: <strong>${nama}</strong><br>Jatuh Tempo: <strong>${jatuhTempo}</strong><br><br>
               <label style="font-size:13px;color:#c9a84c;">Tanggal Kembali:</label><br>
               <input type="date" id="tgl_kembali" value="${new Date().toISOString().split('T')[0]}"
                      style="background:#141200;border:1px solid #3d3000;color:#f0c040;padding:8px 12px;border-radius:8px;font-size:14px;margin-top:6px;">`,
        showCancelButton: true,
        confirmButtonText: '📦 Proses Kembali',
        cancelButtonText: 'Batal',
        background: '#141200', color: '#f0c040',
        confirmButtonColor: '#c9a84c',
        preConfirm: () => document.getElementById('tgl_kembali').value
    }).then(r => {
        if (r.isConfirmed) {
            document.getElementById('kembali_id').value  = id;
            document.getElementById('kembali_tgl').value = r.value;
            document.getElementById('formKembali').submit();
        }
    });
}
</script>

<?php require_once '../includes/footer_admin.php'; ?>
