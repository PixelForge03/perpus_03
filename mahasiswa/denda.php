<?php
session_start();
require_once '../koneksi.php';
$page_title = 'Denda Saya';

$id_mhs = $_SESSION['user_id'];

// ─── Ambil semua denda mahasiswa ini ───
$q_denda = mysqli_query($koneksi, "
    SELECT pg.*,
           p.tanggal_pinjam,
           p.tanggal_jatuh_tempo,
           p.status AS status_pinjam,
           GROUP_CONCAT(b.judul SEPARATOR '||') AS judul_buku
    FROM pengembalian pg
    JOIN peminjaman p  ON pg.id_peminjaman = p.id_peminjaman
    JOIN detail_peminjaman dp ON p.id_peminjaman = dp.id_peminjaman
    JOIN buku b ON dp.id_buku = b.id_buku
    WHERE p.id_mahasiswa = $id_mhs
    GROUP BY pg.id_pengembalian
    ORDER BY pg.created_at DESC
");

$rows = [];
while ($r = mysqli_fetch_assoc($q_denda)) $rows[] = $r;

// ─── Statistik Denda ───
$total_denda   = array_sum(array_column($rows, 'denda'));
$total_kasus   = count($rows);
$kasus_terlambat = count(array_filter($rows, fn($r) => $r['terlambat'] > 0));
$kasus_tepat   = $total_kasus - $kasus_terlambat;

// ─── Denda Berjalan (peminjaman aktif yang sudah melewati jatuh tempo) ───
$q_berjalan = mysqli_query($koneksi, "
    SELECT p.*,
           GROUP_CONCAT(b.judul SEPARATOR '||') AS judul_buku,
           DATEDIFF(CURDATE(), p.tanggal_jatuh_tempo) AS hari_telat
    FROM peminjaman p
    JOIN detail_peminjaman dp ON p.id_peminjaman = dp.id_peminjaman
    JOIN buku b ON dp.id_buku = b.id_buku
    WHERE p.id_mahasiswa = $id_mhs
      AND p.status = 'disetujui'
      AND p.tanggal_jatuh_tempo < CURDATE()
    GROUP BY p.id_peminjaman
    ORDER BY p.tanggal_jatuh_tempo ASC
");
$rows_berjalan = [];
while ($r = mysqli_fetch_assoc($q_berjalan)) $rows_berjalan[] = $r;
$total_denda_berjalan = array_sum(array_map(fn($r) => $r['hari_telat'] * 1000, $rows_berjalan));

require_once '../includes/header_mahasiswa.php';
?>

<!-- ─── PAGE HEADER ─── -->
<div class="page-header">
    <div>
        <div class="page-header-title">
            <i class="fas fa-coins me-2" style="color:var(--gold);"></i>Denda Saya
        </div>
        <div class="page-header-sub">Riwayat keterlambatan dan denda peminjaman</div>
    </div>
</div>

<!-- ─── DENDA BERJALAN (alert) ─── -->
<?php if (!empty($rows_berjalan)): ?>
<div style="background:linear-gradient(135deg,#1a0800,#0f0500);border:1px solid #5a2000;border-radius:16px;padding:20px 24px;margin-bottom:24px;position:relative;overflow:hidden;">
    <div style="position:absolute;top:0;left:0;right:0;height:3px;background:linear-gradient(90deg,#c62828,#ff5555,#c62828);"></div>
    <div style="display:flex;align-items:flex-start;gap:14px;flex-wrap:wrap;">
        <div style="width:44px;height:44px;border-radius:12px;background:rgba(198,40,40,0.15);border:1px solid rgba(198,40,40,0.3);display:flex;align-items:center;justify-content:center;flex-shrink:0;font-size:22px;">
            ⚠️
        </div>
        <div style="flex:1;">
            <div style="font-size:15px;font-weight:700;color:#ff8855;margin-bottom:6px;">
                Kamu memiliki <?= count($rows_berjalan) ?> peminjaman yang melewati jatuh tempo!
            </div>
            <?php foreach ($rows_berjalan as $rb): ?>
            <div style="background:rgba(198,40,40,0.08);border:1px solid rgba(198,40,40,0.2);border-radius:8px;padding:10px 14px;margin-bottom:8px;">
                <div style="font-size:13px;color:var(--text-main);font-weight:600;margin-bottom:4px;">
                    📖 <?= clean(str_replace('||', ', ', $rb['judul_buku'])) ?>
                </div>
                <div style="display:flex;flex-wrap:wrap;gap:12px;font-size:12px;color:var(--text-muted);">
                    <span><i class="fas fa-calendar-times me-1" style="color:#ff8855;"></i>
                        Jatuh tempo: <?= formatTanggal($rb['tanggal_jatuh_tempo']) ?>
                    </span>
                    <span style="color:#ff8855;font-weight:600;">
                        <i class="fas fa-clock me-1"></i>
                        Terlambat <?= $rb['hari_telat'] ?> hari
                    </span>
                    <span style="color:#ff8855;font-weight:700;">
                        <i class="fas fa-coins me-1"></i>
                        Estimasi denda: <?= formatRupiah($rb['hari_telat'] * 1000) ?>
                    </span>
                </div>
            </div>
            <?php endforeach; ?>
            <div style="font-size:12px;color:#ff8855;margin-top:4px;">
                Total estimasi denda berjalan: <strong><?= formatRupiah($total_denda_berjalan) ?></strong>
                · Segera kembalikan buku ke petugas.
            </div>
        </div>
    </div>
</div>
<?php endif; ?>

<!-- ─── STAT CARDS ─── -->
<div class="row g-3 mb-4">
    <div class="col-6 col-md-3">
        <div class="stat-card">
            <div class="stat-icon"><i class="fas fa-receipt"></i></div>
            <div class="stat-value"><?= $total_kasus ?></div>
            <div class="stat-label">Total Pengembalian</div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="stat-card" style="<?= $kasus_terlambat > 0 ? 'border-color:rgba(198,40,40,0.3);' : '' ?>">
            <div class="stat-icon" style="<?= $kasus_terlambat > 0 ? 'background:rgba(198,40,40,0.1);color:#ff8855;border-color:rgba(198,40,40,0.2);' : '' ?>">
                <i class="fas fa-clock"></i>
            </div>
            <div class="stat-value" style="<?= $kasus_terlambat > 0 ? 'color:#ff8855;' : '' ?>">
                <?= $kasus_terlambat ?>
            </div>
            <div class="stat-label">Kasus Terlambat</div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="stat-card" style="border-color:rgba(170,221,85,0.2);">
            <div class="stat-icon" style="background:rgba(170,221,85,0.08);color:#aadd55;border-color:rgba(170,221,85,0.2);">
                <i class="fas fa-check-circle"></i>
            </div>
            <div class="stat-value" style="color:#aadd55;"><?= $kasus_tepat ?></div>
            <div class="stat-label">Tepat Waktu</div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="stat-card" style="<?= $total_denda > 0 ? 'border-color:rgba(255,136,85,0.3);' : '' ?>">
            <div class="stat-icon" style="<?= $total_denda > 0 ? 'background:rgba(255,136,85,0.08);color:#ff8855;border-color:rgba(255,136,85,0.2);' : '' ?>">
                <i class="fas fa-coins"></i>
            </div>
            <div class="stat-value" style="font-size:<?= $total_denda > 99999 ? '16px' : '22px' ?>;<?= $total_denda > 0 ? 'color:#ff8855;' : '' ?>">
                <?= formatRupiah($total_denda) ?>
            </div>
            <div class="stat-label">Total Denda</div>
        </div>
    </div>
</div>

<!-- ─── TABEL RIWAYAT DENDA ─── -->
<div class="card-dark">
    <div class="card-header-dark">
        <h5><i class="fas fa-history"></i> Riwayat Pengembalian & Denda</h5>
        <?php if ($total_denda > 0): ?>
        <span class="badge-danger-dark">
            Total Denda: <?= formatRupiah($total_denda) ?>
        </span>
        <?php else: ?>
        <span class="badge-success-dark">
            <i class="fas fa-check me-1"></i>Tidak Ada Denda
        </span>
        <?php endif; ?>
    </div>
    <div class="card-body-dark p-0">

        <?php if (empty($rows)): ?>
        <div style="text-align:center;padding:60px;color:var(--text-muted);">
            <div style="font-size:52px;margin-bottom:16px;opacity:0.4;">🏆</div>
            <h5 style="color:var(--text-muted);font-weight:600;margin-bottom:6px;">Belum ada riwayat pengembalian</h5>
            <p style="font-size:13px;">Riwayat denda akan muncul setelah kamu mengembalikan buku</p>
        </div>

        <?php else: ?>
        <div class="table-responsive">
            <table class="table-dark-custom">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Buku Dipinjam</th>
                        <th>Jatuh Tempo</th>
                        <th>Tgl Kembali</th>
                        <th>Keterlambatan</th>
                        <th>Denda</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($rows as $i => $r):
                        $buku_list = explode('||', $r['judul_buku']);
                        $terlambat = (int)$r['terlambat'];
                        $denda     = (float)$r['denda'];
                    ?>
                    <tr style="<?= $terlambat > 0 ? 'background:rgba(198,40,40,0.03);' : '' ?>">
                        <td style="color:var(--text-muted)"><?= $i + 1 ?></td>
                        <td>
                            <?php foreach ($buku_list as $judul): ?>
                            <div style="display:flex;align-items:center;gap:6px;margin-bottom:3px;">
                                <i class="fas fa-book" style="color:var(--gold-dark);font-size:11px;flex-shrink:0;"></i>
                                <span style="font-size:13px;font-weight:500;"><?= clean($judul) ?></span>
                            </div>
                            <?php endforeach; ?>
                        </td>
                        <td style="font-size:12px;color:var(--text-muted);white-space:nowrap;">
                            <?= formatTanggal($r['tanggal_jatuh_tempo']) ?>
                        </td>
                        <td style="font-size:12px;white-space:nowrap;">
                            <?= formatTanggal($r['tanggal_kembali']) ?>
                        </td>
                        <td>
                            <?php if ($terlambat > 0): ?>
                            <div style="display:flex;align-items:center;gap:6px;">
                                <span class="badge-danger-dark">
                                    <i class="fas fa-clock me-1"></i><?= $terlambat ?> hari
                                </span>
                            </div>
                            <?php else: ?>
                            <span class="badge-success-dark">
                                <i class="fas fa-check me-1"></i>Tepat Waktu
                            </span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if ($denda > 0): ?>
                            <div style="font-weight:700;color:#ff8855;font-size:14px;">
                                <?= formatRupiah($denda) ?>
                            </div>
                            <div style="font-size:10px;color:var(--text-muted);margin-top:2px;">
                                <?= $terlambat ?> × Rp1.000
                            </div>
                            <?php else: ?>
                            <span style="color:var(--text-muted);font-size:13px;">—</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if ($denda > 0): ?>
                            <!-- Semua denda di sini dianggap sudah lunas karena dicatat saat proses pengembalian oleh petugas -->
                            <span class="badge-success-dark">
                                <i class="fas fa-check-circle me-1"></i>Lunas
                            </span>
                            <?php else: ?>
                            <span class="badge-success-dark">
                                <i class="fas fa-check-circle me-1"></i>Tidak Ada Denda
                            </span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <!-- ─── RINGKASAN TOTAL ─── -->
        <?php if ($total_denda > 0): ?>
        <div style="padding:16px 20px;border-top:1px solid var(--border);display:flex;justify-content:flex-end;">
            <div style="background:var(--dark2);border:1px solid rgba(255,136,85,0.3);border-radius:10px;padding:12px 24px;text-align:right;">
                <div style="font-size:12px;color:var(--text-muted);margin-bottom:4px;">Total Denda Keseluruhan</div>
                <div style="font-size:22px;font-weight:800;color:#ff8855;"><?= formatRupiah($total_denda) ?></div>
                <div style="font-size:11px;color:var(--text-muted);margin-top:2px;">
                    Dari <?= $kasus_terlambat ?> kasus keterlambatan
                </div>
            </div>
        </div>
        <?php endif; ?>

        <?php endif; ?>
    </div>
</div>

<!-- ─── INFO KETENTUAN DENDA ─── -->
<div class="card-dark mt-4">
    <div class="card-header-dark">
        <h5><i class="fas fa-info-circle"></i> Ketentuan Denda</h5>
    </div>
    <div class="card-body-dark">
        <div class="row g-3">
            <?php
            $ketentuan = [
                ['fa-calendar-check', 'Masa Pinjam', 'Buku dapat dipinjam selama 7 hari sejak pengajuan disetujui.', 'var(--gold)'],
                ['fa-coins',          'Tarif Denda',  'Keterlambatan dikenakan denda Rp1.000 per hari per transaksi.', '#ff8855'],
                ['fa-calculator',     'Cara Hitung',  'Denda = Jumlah hari terlambat × Rp1.000 (dihitung otomatis oleh sistem).', '#64b5f6'],
                ['fa-hand-holding-usd','Pembayaran',  'Denda dibayarkan langsung ke petugas saat mengembalikan buku.', '#aadd55'],
            ];
            foreach ($ketentuan as $k): ?>
            <div class="col-md-6">
                <div style="display:flex;gap:12px;padding:14px;background:var(--dark2);border:1px solid var(--border);border-radius:10px;height:100%;">
                    <div style="width:36px;height:36px;border-radius:10px;background:rgba(201,168,76,0.08);border:1px solid var(--border);display:flex;align-items:center;justify-content:center;flex-shrink:0;">
                        <i class="fas <?= $k[0] ?>" style="color:<?= $k[3] ?>;font-size:15px;"></i>
                    </div>
                    <div>
                        <div style="font-size:13px;font-weight:700;color:<?= $k[3] ?>;margin-bottom:4px;"><?= $k[1] ?></div>
                        <div style="font-size:12px;color:var(--text-muted);line-height:1.5;"><?= $k[2] ?></div>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<?php require_once '../includes/footer_mhs.php'; ?>
