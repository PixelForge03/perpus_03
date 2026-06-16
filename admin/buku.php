<?php
session_start();
require_once '../koneksi.php';
$page_title = 'Data Buku';

// ─── PROSES CRUD ───
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi = $_POST['aksi'] ?? '';

    if ($aksi === 'tambah' || $aksi === 'edit') {
        $judul       = clean($_POST['judul']);
        $penulis     = clean($_POST['penulis']);
        $penerbit    = clean($_POST['penerbit']);
        $tahun       = (int)$_POST['tahun_terbit'];
        $isbn        = clean($_POST['isbn']);
        $stok        = (int)$_POST['stok'];
        $deskripsi   = clean($_POST['deskripsi']);
        $id_kategori = (int)$_POST['id_kategori'];

        // Upload cover
        $cover = $_POST['cover_lama'] ?? 'default.jpg';
        if (!empty($_FILES['cover']['name'])) {
            $ext  = strtolower(pathinfo($_FILES['cover']['name'], PATHINFO_EXTENSION));
            $allowed = ['jpg','jpeg','png','webp'];
            if (in_array($ext, $allowed)) {
                $cover = 'cover_' . time() . '.' . $ext;
                move_uploaded_file($_FILES['cover']['tmp_name'], '../uploads/cover/' . $cover);
            }
        }

        if ($aksi === 'tambah') {
            $stmt = mysqli_prepare($koneksi, "INSERT INTO buku (judul,penulis,penerbit,tahun_terbit,isbn,stok,stok_tersedia,cover,deskripsi,id_kategori) VALUES (?,?,?,?,?,?,?,?,?,?)");
            mysqli_stmt_bind_param($stmt, 'ssssissssi', $judul,$penulis,$penerbit,$tahun,$isbn,$stok,$stok,$cover,$deskripsi,$id_kategori);
        } else {
            $id = (int)$_POST['id_buku'];
            $stmt = mysqli_prepare($koneksi, "UPDATE buku SET judul=?,penulis=?,penerbit=?,tahun_terbit=?,isbn=?,stok=?,cover=?,deskripsi=?,id_kategori=? WHERE id_buku=?");
            mysqli_stmt_bind_param($stmt, 'ssssisssii', $judul,$penulis,$penerbit,$tahun,$isbn,$stok,$cover,$deskripsi,$id_kategori,$id);
        }
        mysqli_stmt_execute($stmt);
        $_SESSION['flash_success'] = $aksi === 'tambah' ? 'Buku berhasil ditambahkan!' : 'Buku berhasil diperbarui!';
        redirect('buku.php');
    }

    if ($aksi === 'hapus') {
        $id = (int)$_POST['id_buku'];
        mysqli_query($koneksi, "DELETE FROM buku WHERE id_buku=$id");
        $_SESSION['flash_success'] = 'Buku berhasil dihapus.';
        redirect('buku.php');
    }
}

// ─── Pencarian & Pagination ───
$search = clean($_GET['search'] ?? '');
$page   = max(1, (int)($_GET['page'] ?? 1));
$limit  = 10; $offset = ($page - 1) * $limit;
$where  = $search ? "WHERE b.judul LIKE '%$search%' OR b.penulis LIKE '%$search%'" : '';

$total_rows = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(*) as t FROM buku b $where"))['t'];
$total_page = ceil($total_rows / $limit);

$q_buku = mysqli_query($koneksi, "
    SELECT b.*, k.nama_kategori FROM buku b
    LEFT JOIN kategori k ON b.id_kategori = k.id_kategori
    $where ORDER BY b.created_at DESC LIMIT $limit OFFSET $offset
");

$q_kategori = mysqli_query($koneksi, "SELECT * FROM kategori ORDER BY nama_kategori");

require_once '../includes/header_admin.php';
?>

<!-- Page Header -->
<div class="page-header">
    <div>
        <div class="page-header-title"><i class="fas fa-book me-2"></i>Data Buku</div>
        <div class="page-header-sub">Kelola koleksi buku perpustakaan</div>
    </div>
    <button class="btn-gold" data-bs-toggle="modal" data-bs-target="#modalTambah">
        <i class="fas fa-plus"></i> Tambah Buku
    </button>
</div>

<!-- Search -->
<div class="card-dark mb-4">
    <div class="card-body-dark">
        <form method="GET">
            <div class="search-dark">
                <input type="text" name="search" value="<?= $search ?>" placeholder="Cari judul atau penulis...">
                <button type="submit"><i class="fas fa-search me-1"></i> Cari</button>
            </div>
        </form>
    </div>
</div>

<!-- Tabel Buku -->
<div class="card-dark">
    <div class="card-header-dark">
        <h5><i class="fas fa-list"></i> Daftar Buku <span style="font-size:13px;font-weight:400;color:var(--text-muted);">(<?= $total_rows ?> data)</span></h5>
    </div>
    <div class="card-body-dark p-0">
        <div class="table-responsive">
            <table class="table-dark-custom">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Cover</th>
                        <th>Judul & Penulis</th>
                        <th>ISBN</th>
                        <th>Kategori</th>
                        <th>Stok</th>
                        <th>Tersedia</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php $no = $offset+1; while ($b = mysqli_fetch_assoc($q_buku)): ?>
                    <tr>
                        <td style="color:var(--text-muted)"><?= $no++ ?></td>
                        <td>
                            <img src="../uploads/cover/<?= $b['cover'] ?>"
                                 onerror="this.src='../assets/img/book_default.png'"
                                 style="width:40px;height:54px;object-fit:cover;border-radius:6px;border:1px solid var(--border);">
                        </td>
                        <td>
                            <div style="font-weight:600;"><?= clean($b['judul']) ?></div>
                            <div style="font-size:12px;color:var(--text-muted)"><?= clean($b['penulis']) ?> · <?= $b['tahun_terbit'] ?></div>
                        </td>
                        <td style="font-size:12px;color:var(--text-muted)"><?= $b['isbn'] ?: '-' ?></td>
                        <td><span class="badge-gold"><?= clean($b['nama_kategori'] ?? '-') ?></span></td>
                        <td style="font-weight:700;color:var(--gold)"><?= $b['stok'] ?></td>
                        <td>
                            <?php if ($b['stok_tersedia'] > 0): ?>
                                <span class="badge-success-dark"><?= $b['stok_tersedia'] ?></span>
                            <?php else: ?>
                                <span class="badge-danger-dark">Habis</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <button class="btn-dark-sm" onclick="editBuku(<?= htmlspecialchars(json_encode($b)) ?>)">
                                <i class="fas fa-edit"></i>
                            </button>
                            <button class="btn-dark-sm btn-danger-sm ms-1" onclick="hapusBuku(<?= $b['id_buku'] ?>, '<?= addslashes($b['judul']) ?>')">
                                <i class="fas fa-trash"></i>
                            </button>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Pagination -->
<?php if ($total_page > 1): ?>
<div class="pagination-dark mt-3">
    <?php for ($i=1; $i<=$total_page; $i++): ?>
        <a href="?page=<?=$i?>&search=<?=$search?>" class="<?= $i==$page ? 'active' : '' ?>"><?= $i ?></a>
    <?php endfor; ?>
</div>
<?php endif; ?>

<!-- ─── MODAL TAMBAH ─── -->
<div class="modal fade modal-dark" id="modalTambah" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="fas fa-plus-circle me-2"></i>Tambah Buku Baru</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" enctype="multipart/form-data">
                <input type="hidden" name="aksi" value="tambah">
                <div class="modal-body" style="padding:24px;">
                    <div class="row g-3">
                        <div class="col-12">
                            <label class="form-label-dark">Judul Buku *</label>
                            <input type="text" name="judul" class="form-control-dark" required placeholder="Masukkan judul buku">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label-dark">Penulis *</label>
                            <input type="text" name="penulis" class="form-control-dark" required placeholder="Nama penulis">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label-dark">Penerbit</label>
                            <input type="text" name="penerbit" class="form-control-dark" placeholder="Nama penerbit">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label-dark">Tahun Terbit</label>
                            <input type="number" name="tahun_terbit" class="form-control-dark" placeholder="2024" min="1900" max="2099">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label-dark">ISBN</label>
                            <input type="text" name="isbn" class="form-control-dark" placeholder="978-xxx-xxx-xxx">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label-dark">Stok *</label>
                            <input type="number" name="stok" class="form-control-dark" required min="0" value="1">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label-dark">Kategori</label>
                            <select name="id_kategori" class="form-control-dark">
                                <option value="">-- Pilih Kategori --</option>
                                <?php mysqli_data_seek($q_kategori, 0); while ($k = mysqli_fetch_assoc($q_kategori)): ?>
                                <option value="<?= $k['id_kategori'] ?>"><?= clean($k['nama_kategori']) ?></option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label-dark">Cover Buku</label>
                            <input type="file" name="cover" class="form-control-dark" accept="image/*">
                        </div>
                        <div class="col-12">
                            <label class="form-label-dark">Deskripsi</label>
                            <textarea name="deskripsi" class="form-control-dark" rows="3" placeholder="Deskripsi singkat buku..."></textarea>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn-dark-sm" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn-gold"><i class="fas fa-save"></i> Simpan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- ─── MODAL EDIT ─── -->
<div class="modal fade modal-dark" id="modalEdit" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="fas fa-edit me-2"></i>Edit Buku</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" enctype="multipart/form-data">
                <input type="hidden" name="aksi" value="edit">
                <input type="hidden" name="id_buku" id="edit_id">
                <input type="hidden" name="cover_lama" id="edit_cover_lama">
                <div class="modal-body" style="padding:24px;">
                    <div class="row g-3">
                        <div class="col-12">
                            <label class="form-label-dark">Judul Buku *</label>
                            <input type="text" name="judul" id="edit_judul" class="form-control-dark" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label-dark">Penulis *</label>
                            <input type="text" name="penulis" id="edit_penulis" class="form-control-dark" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label-dark">Penerbit</label>
                            <input type="text" name="penerbit" id="edit_penerbit" class="form-control-dark">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label-dark">Tahun Terbit</label>
                            <input type="number" name="tahun_terbit" id="edit_tahun" class="form-control-dark">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label-dark">ISBN</label>
                            <input type="text" name="isbn" id="edit_isbn" class="form-control-dark">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label-dark">Stok *</label>
                            <input type="number" name="stok" id="edit_stok" class="form-control-dark" required min="0">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label-dark">Kategori</label>
                            <select name="id_kategori" id="edit_kategori" class="form-control-dark">
                                <option value="">-- Pilih Kategori --</option>
                                <?php mysqli_data_seek($q_kategori, 0); while ($k = mysqli_fetch_assoc($q_kategori)): ?>
                                <option value="<?= $k['id_kategori'] ?>"><?= clean($k['nama_kategori']) ?></option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label-dark">Ganti Cover (opsional)</label>
                            <input type="file" name="cover" class="form-control-dark" accept="image/*">
                        </div>
                        <div class="col-12">
                            <label class="form-label-dark">Deskripsi</label>
                            <textarea name="deskripsi" id="edit_deskripsi" class="form-control-dark" rows="3"></textarea>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn-dark-sm" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn-gold"><i class="fas fa-save"></i> Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- ─── FORM HAPUS ─── -->
<form method="POST" id="formHapus">
    <input type="hidden" name="aksi" value="hapus">
    <input type="hidden" name="id_buku" id="hapus_id">
</form>

<script>
function editBuku(data) {
    document.getElementById('edit_id').value         = data.id_buku;
    document.getElementById('edit_judul').value      = data.judul;
    document.getElementById('edit_penulis').value    = data.penulis;
    document.getElementById('edit_penerbit').value   = data.penerbit || '';
    document.getElementById('edit_tahun').value      = data.tahun_terbit || '';
    document.getElementById('edit_isbn').value       = data.isbn || '';
    document.getElementById('edit_stok').value       = data.stok;
    document.getElementById('edit_deskripsi').value  = data.deskripsi || '';
    document.getElementById('edit_cover_lama').value = data.cover;
    document.getElementById('edit_kategori').value   = data.id_kategori || '';
    new bootstrap.Modal(document.getElementById('modalEdit')).show();
}

function hapusBuku(id, judul) {
    Swal.fire({
        title: 'Hapus Buku?',
        html: `Buku <strong>"${judul}"</strong> akan dihapus permanen.`,
        icon: 'warning',
        showCancelButton: true,
        confirmButtonText: 'Ya, Hapus!',
        cancelButtonText: 'Batal',
        background: '#141200', color: '#f0c040',
        confirmButtonColor: '#c62828', cancelButtonColor: '#333'
    }).then(r => {
        if (r.isConfirmed) {
            document.getElementById('hapus_id').value = id;
            document.getElementById('formHapus').submit();
        }
    });
}
</script>

<?php require_once '../includes/footer_admin.php'; ?>
