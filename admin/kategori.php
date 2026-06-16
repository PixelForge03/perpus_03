<?php
session_start();
require_once '../koneksi.php';
$page_title = 'Kategori Buku';

// ─── PROSES CRUD ───
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi = $_POST['aksi'] ?? '';

    if ($aksi === 'tambah') {
        $nama = clean($_POST['nama_kategori']);
        $desk = clean($_POST['deskripsi']);
        if (!empty($nama)) {
            $stmt = mysqli_prepare($koneksi, "INSERT INTO kategori (nama_kategori, deskripsi) VALUES (?, ?)");
            mysqli_stmt_bind_param($stmt, 'ss', $nama, $desk);
            mysqli_stmt_execute($stmt);
            $_SESSION['flash_success'] = 'Kategori berhasil ditambahkan!';
        }
        redirect('kategori.php');
    }

    if ($aksi === 'edit') {
        $id   = (int)$_POST['id_kategori'];
        $nama = clean($_POST['nama_kategori']);
        $desk = clean($_POST['deskripsi']);
        $stmt = mysqli_prepare($koneksi, "UPDATE kategori SET nama_kategori=?, deskripsi=? WHERE id_kategori=?");
        mysqli_stmt_bind_param($stmt, 'ssi', $nama, $desk, $id);
        mysqli_stmt_execute($stmt);
        $_SESSION['flash_success'] = 'Kategori berhasil diperbarui!';
        redirect('kategori.php');
    }

    if ($aksi === 'hapus') {
        $id = (int)$_POST['id_kategori'];
        // Cek apakah ada buku dalam kategori ini
        $cek = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(*) as t FROM buku WHERE id_kategori=$id"));
        if ($cek['t'] > 0) {
            $_SESSION['flash_error'] = 'Kategori tidak bisa dihapus karena masih memiliki ' . $cek['t'] . ' buku!';
        } else {
            mysqli_query($koneksi, "DELETE FROM kategori WHERE id_kategori=$id");
            $_SESSION['flash_success'] = 'Kategori berhasil dihapus.';
        }
        redirect('kategori.php');
    }
}

// ─── Ambil data kategori + jumlah buku ───
$search = clean($_GET['search'] ?? '');
$where  = $search ? "WHERE k.nama_kategori LIKE '%$search%'" : '';

$q_kategori = mysqli_query($koneksi, "
    SELECT k.*, COUNT(b.id_buku) as jumlah_buku,
           COALESCE(SUM(b.stok_tersedia), 0) as stok_tersedia
    FROM kategori k
    LEFT JOIN buku b ON k.id_kategori = b.id_kategori
    $where
    GROUP BY k.id_kategori
    ORDER BY k.nama_kategori ASC
");

$total_kategori = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(*) as t FROM kategori"))['t'];
$total_buku     = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(*) as t FROM buku"))['t'];

// ─── Warna badge per kategori (cycling) ───
$badge_colors = [
    'rgba(201,168,76,0.15)',   // gold
    'rgba(102,187,106,0.15)',  // green
    'rgba(100,140,255,0.15)',  // blue
    'rgba(255,138,101,0.15)',  // orange
    'rgba(206,147,216,0.15)',  // purple
    'rgba(77,208,225,0.15)',   // cyan
    'rgba(255,183,77,0.15)',   // amber
    'rgba(240,98,146,0.15)',   // pink
];
$border_colors = [
    'rgba(201,168,76,0.3)',
    'rgba(102,187,106,0.3)',
    'rgba(100,140,255,0.3)',
    'rgba(255,138,101,0.3)',
    'rgba(206,147,216,0.3)',
    'rgba(77,208,225,0.3)',
    'rgba(255,183,77,0.3)',
    'rgba(240,98,146,0.3)',
];
$text_colors = [
    '#f0c040', '#66bb6a', '#648cff', '#ff8a65',
    '#ce93d8', '#4dd0e1', '#ffb74d', '#f06292',
];

require_once '../includes/header_admin.php';
?>

<!-- ─── PAGE HEADER ─── -->
<div class="page-header">
    <div>
        <div class="page-header-title"><i class="fas fa-tags me-2"></i>Kategori Buku</div>
        <div class="page-header-sub">Kelola kategori koleksi perpustakaan</div>
    </div>
    <button class="btn-gold" data-bs-toggle="modal" data-bs-target="#modalTambah">
        <i class="fas fa-plus"></i> Tambah Kategori
    </button>
</div>

<!-- ─── STAT CARDS ─── -->
<div class="row g-3 mb-4">
    <div class="col-6 col-md-3">
        <div class="stat-card">
            <div class="stat-icon"><i class="fas fa-tags"></i></div>
            <div class="stat-value"><?= $total_kategori ?></div>
            <div class="stat-label">Total Kategori</div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="stat-card">
            <div class="stat-icon"><i class="fas fa-book"></i></div>
            <div class="stat-value"><?= $total_buku ?></div>
            <div class="stat-label">Total Buku</div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="stat-card">
            <div class="stat-icon"><i class="fas fa-check-circle"></i></div>
            <div class="stat-value">
                <?= mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(*) as t FROM kategori k WHERE EXISTS (SELECT 1 FROM buku b WHERE b.id_kategori=k.id_kategori)"))['t'] ?>
            </div>
            <div class="stat-label">Kategori Aktif</div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="stat-card">
            <div class="stat-icon"><i class="fas fa-box-open"></i></div>
            <div class="stat-value">
                <?= mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COALESCE(SUM(stok_tersedia),0) as t FROM buku"))['t'] ?>
            </div>
            <div class="stat-label">Stok Tersedia</div>
        </div>
    </div>
</div>

<!-- ─── SEARCH ─── -->
<div class="card-dark mb-4">
    <div class="card-body-dark">
        <form method="GET">
            <div class="search-dark">
                <input type="text" name="search" value="<?= $search ?>"
                       placeholder="Cari nama kategori...">
                <button type="submit"><i class="fas fa-search me-1"></i> Cari</button>
            </div>
        </form>
    </div>
</div>

<!-- ─── GRID KATEGORI ─── -->
<div class="row g-3 mb-4">
    <?php
    $ci = 0;
    $rows = [];
    while ($k = mysqli_fetch_assoc($q_kategori)) $rows[] = $k;

    if (empty($rows)): ?>
    <div class="col-12">
        <div class="card-dark">
            <div class="card-body-dark" style="text-align:center;padding:60px;">
                <i class="fas fa-tags" style="font-size:48px;color:var(--text-muted);margin-bottom:16px;opacity:0.3;"></i>
                <h5 style="color:var(--text-muted);">Belum ada kategori</h5>
                <button class="btn-gold mt-3" data-bs-toggle="modal" data-bs-target="#modalTambah">
                    <i class="fas fa-plus"></i> Tambah Kategori Pertama
                </button>
            </div>
        </div>
    </div>
    <?php else:
    foreach ($rows as $k):
        $bg  = $badge_colors[$ci % count($badge_colors)];
        $brd = $border_colors[$ci % count($border_colors)];
        $clr = $text_colors[$ci % count($text_colors)];
        $ci++;
        $pct = $total_buku > 0 ? round(($k['jumlah_buku'] / $total_buku) * 100) : 0;
    ?>
    <div class="col-sm-6 col-md-4 col-xl-3">
        <div class="card-dark h-100" style="border-color:<?= $brd ?>;transition:all 0.25s;" 
             onmouseover="this.style.transform='translateY(-4px)';this.style.boxShadow='0 12px 40px rgba(0,0,0,0.4)'"
             onmouseout="this.style.transform='';this.style.boxShadow=''">
            <div class="card-body-dark" style="padding:20px;">

                <!-- Icon & Badge -->
                <div style="display:flex;align-items:flex-start;justify-content:space-between;margin-bottom:14px;">
                    <div style="width:44px;height:44px;border-radius:12px;background:<?= $bg ?>;border:1px solid <?= $brd ?>;display:flex;align-items:center;justify-content:center;font-size:20px;">
                        <i class="fas fa-bookmark" style="color:<?= $clr ?>"></i>
                    </div>
                    <div style="display:flex;gap:6px;">
                        <button class="btn-dark-sm" title="Edit"
                            onclick="editKategori(<?= $k['id_kategori'] ?>, '<?= addslashes($k['nama_kategori']) ?>', '<?= addslashes($k['deskripsi'] ?? '') ?>')">
                            <i class="fas fa-edit"></i>
                        </button>
                        <button class="btn-dark-sm btn-danger-sm" title="Hapus"
                            onclick="hapusKategori(<?= $k['id_kategori'] ?>, '<?= addslashes($k['nama_kategori']) ?>', <?= $k['jumlah_buku'] ?>)">
                            <i class="fas fa-trash"></i>
                        </button>
                    </div>
                </div>

                <!-- Nama Kategori -->
                <div style="font-size:15px;font-weight:700;color:<?= $clr ?>;margin-bottom:4px;">
                    <?= clean($k['nama_kategori']) ?>
                </div>
                <?php if ($k['deskripsi']): ?>
                <div style="font-size:12px;color:var(--text-muted);margin-bottom:12px;line-height:1.5;
                            display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden;">
                    <?= clean($k['deskripsi']) ?>
                </div>
                <?php else: ?>
                <div style="font-size:12px;color:var(--text-muted);margin-bottom:12px;font-style:italic;">
                    Tidak ada deskripsi
                </div>
                <?php endif; ?>

                <!-- Stats -->
                <div style="display:flex;justify-content:space-between;margin-bottom:8px;">
                    <span style="font-size:12px;color:var(--text-muted);">
                        <i class="fas fa-book" style="color:<?= $clr ?>;margin-right:4px;"></i>
                        <?= $k['jumlah_buku'] ?> Buku
                    </span>
                    <span style="font-size:12px;color:var(--text-muted);">
                        <i class="fas fa-box-open" style="color:<?= $clr ?>;margin-right:4px;"></i>
                        <?= $k['stok_tersedia'] ?> Tersedia
                    </span>
                </div>

                <!-- Progress Bar -->
                <div class="progress-dark">
                    <div class="progress-bar" style="width:<?= $pct ?>%;background:linear-gradient(90deg,<?= $clr ?>,<?= $clr ?>aa);" 
                         title="<?= $pct ?>% dari total koleksi"></div>
                </div>
                <div style="font-size:11px;color:var(--text-muted);margin-top:4px;text-align:right;">
                    <?= $pct ?>% dari koleksi
                </div>

            </div>
        </div>
    </div>
    <?php endforeach; endif; ?>
</div>

<!-- ─── TABEL DETAIL ─── -->
<div class="card-dark">
    <div class="card-header-dark">
        <h5><i class="fas fa-table"></i> Detail Statistik Kategori</h5>
    </div>
    <div class="card-body-dark p-0">
        <div class="table-responsive">
            <table class="table-dark-custom">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Nama Kategori</th>
                        <th>Deskripsi</th>
                        <th>Jumlah Buku</th>
                        <th>Stok Tersedia</th>
                        <th>Porsi Koleksi</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $ci2 = 0;
                    foreach ($rows as $no => $k):
                        $clr2 = $text_colors[$ci2 % count($text_colors)];
                        $pct2 = $total_buku > 0 ? round(($k['jumlah_buku'] / $total_buku) * 100) : 0;
                        $ci2++;
                    ?>
                    <tr>
                        <td style="color:var(--text-muted)"><?= $no + 1 ?></td>
                        <td>
                            <div style="display:flex;align-items:center;gap:8px;">
                                <i class="fas fa-bookmark" style="color:<?= $clr2 ?>"></i>
                                <span style="font-weight:600;color:<?= $clr2 ?>"><?= clean($k['nama_kategori']) ?></span>
                            </div>
                        </td>
                        <td style="font-size:12px;color:var(--text-muted);max-width:200px;">
                            <?= $k['deskripsi'] ? clean($k['deskripsi']) : '<em>-</em>' ?>
                        </td>
                        <td>
                            <span class="badge-gold"><?= $k['jumlah_buku'] ?> buku</span>
                        </td>
                        <td>
                            <?php if ($k['stok_tersedia'] > 0): ?>
                                <span class="badge-success-dark"><?= $k['stok_tersedia'] ?></span>
                            <?php else: ?>
                                <span class="badge-danger-dark">0</span>
                            <?php endif; ?>
                        </td>
                        <td style="min-width:120px;">
                            <div style="display:flex;align-items:center;gap:8px;">
                                <div class="progress-dark" style="flex:1;height:6px;">
                                    <div class="progress-bar" style="width:<?= $pct2 ?>%;background:<?= $clr2 ?>;"></div>
                                </div>
                                <span style="font-size:11px;color:var(--text-muted);width:28px;"><?= $pct2 ?>%</span>
                            </div>
                        </td>
                        <td>
                            <button class="btn-dark-sm" title="Edit"
                                onclick="editKategori(<?= $k['id_kategori'] ?>, '<?= addslashes($k['nama_kategori']) ?>', '<?= addslashes($k['deskripsi'] ?? '') ?>')">
                                <i class="fas fa-edit"></i> Edit
                            </button>
                            <button class="btn-dark-sm btn-danger-sm ms-1" title="Hapus"
                                onclick="hapusKategori(<?= $k['id_kategori'] ?>, '<?= addslashes($k['nama_kategori']) ?>', <?= $k['jumlah_buku'] ?>)">
                                <i class="fas fa-trash"></i>
                            </button>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- ─── MODAL TAMBAH ─── -->
<div class="modal fade modal-dark" id="modalTambah" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="fas fa-plus-circle me-2"></i>Tambah Kategori</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <input type="hidden" name="aksi" value="tambah">
                <div class="modal-body" style="padding:24px;">
                    <div style="margin-bottom:18px;">
                        <label class="form-label-dark">Nama Kategori *</label>
                        <input type="text" name="nama_kategori" class="form-control-dark"
                               required placeholder="Contoh: Teknologi Informasi" maxlength="100">
                    </div>
                    <div>
                        <label class="form-label-dark">Deskripsi</label>
                        <textarea name="deskripsi" class="form-control-dark" rows="3"
                                  placeholder="Deskripsi singkat kategori ini..."></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn-dark-sm" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn-gold">
                        <i class="fas fa-save"></i> Simpan
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- ─── MODAL EDIT ─── -->
<div class="modal fade modal-dark" id="modalEdit" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="fas fa-edit me-2"></i>Edit Kategori</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <input type="hidden" name="aksi" value="edit">
                <input type="hidden" name="id_kategori" id="edit_id">
                <div class="modal-body" style="padding:24px;">
                    <div style="margin-bottom:18px;">
                        <label class="form-label-dark">Nama Kategori *</label>
                        <input type="text" name="nama_kategori" id="edit_nama"
                               class="form-control-dark" required maxlength="100">
                    </div>
                    <div>
                        <label class="form-label-dark">Deskripsi</label>
                        <textarea name="deskripsi" id="edit_deskripsi"
                                  class="form-control-dark" rows="3"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn-dark-sm" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn-gold">
                        <i class="fas fa-save"></i> Simpan Perubahan
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Form Hapus -->
<form method="POST" id="formHapus">
    <input type="hidden" name="aksi" value="hapus">
    <input type="hidden" name="id_kategori" id="hapus_id">
</form>

<script>
function editKategori(id, nama, deskripsi) {
    document.getElementById('edit_id').value        = id;
    document.getElementById('edit_nama').value      = nama;
    document.getElementById('edit_deskripsi').value = deskripsi;
    new bootstrap.Modal(document.getElementById('modalEdit')).show();
}

function hapusKategori(id, nama, jumlahBuku) {
    if (jumlahBuku > 0) {
        Swal.fire({
            icon: 'warning',
            title: 'Tidak Bisa Dihapus!',
            html: `Kategori <strong>"${nama}"</strong> masih memiliki <strong>${jumlahBuku} buku</strong>.<br>Pindahkan atau hapus buku terlebih dahulu.`,
            background: '#141200', color: '#f0c040',
            confirmButtonColor: '#c9a84c'
        });
        return;
    }
    Swal.fire({
        title: 'Hapus Kategori?',
        html: `Kategori <strong>"${nama}"</strong> akan dihapus permanen.`,
        icon: 'warning',
        showCancelButton: true,
        confirmButtonText: 'Ya, Hapus!',
        cancelButtonText: 'Batal',
        background: '#141200', color: '#f0c040',
        confirmButtonColor: '#c62828',
        cancelButtonColor: '#333'
    }).then(result => {
        if (result.isConfirmed) {
            document.getElementById('hapus_id').value = id;
            document.getElementById('formHapus').submit();
        }
    });
}
</script>

<?php require_once '../includes/footer_admin.php'; ?>
