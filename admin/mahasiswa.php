<?php
session_start();
require_once '../koneksi.php';
$page_title = 'Data Mahasiswa';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi = $_POST['aksi'] ?? '';

    if ($aksi === 'tambah' || $aksi === 'edit') {
        $nim      = clean($_POST['nim']);
        $nama     = clean($_POST['nama']);
        $email    = clean($_POST['email']);
        $no_hp    = clean($_POST['no_hp']);
        $fakultas = clean($_POST['fakultas']);
        $prodi    = clean($_POST['prodi']);
        $status   = clean($_POST['status']);

        if ($aksi === 'tambah') {
            $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
            $stmt = mysqli_prepare($koneksi, "INSERT INTO mahasiswa (nim,nama,email,password,no_hp,fakultas,prodi,status) VALUES (?,?,?,?,?,?,?,?)");
            mysqli_stmt_bind_param($stmt, 'ssssssss', $nim,$nama,$email,$password,$no_hp,$fakultas,$prodi,$status);
        } else {
            $id = (int)$_POST['id_mahasiswa'];
            $stmt = mysqli_prepare($koneksi, "UPDATE mahasiswa SET nim=?,nama=?,email=?,no_hp=?,fakultas=?,prodi=?,status=? WHERE id_mahasiswa=?");
            mysqli_stmt_bind_param($stmt, 'sssssssi', $nim,$nama,$email,$no_hp,$fakultas,$prodi,$status,$id);
        }
        mysqli_stmt_execute($stmt);
        $_SESSION['flash_success'] = $aksi === 'tambah' ? 'Mahasiswa berhasil ditambahkan!' : 'Data mahasiswa diperbarui!';
        redirect('mahasiswa.php');
    }

    if ($aksi === 'hapus') {
        $id = (int)$_POST['id_mahasiswa'];
        mysqli_query($koneksi, "DELETE FROM mahasiswa WHERE id_mahasiswa=$id");
        $_SESSION['flash_success'] = 'Mahasiswa berhasil dihapus.';
        redirect('mahasiswa.php');
    }

    if ($aksi === 'reset_password') {
        $id  = (int)$_POST['id_mahasiswa'];
        $pwd = password_hash('mhs123', PASSWORD_DEFAULT);
        mysqli_query($koneksi, "UPDATE mahasiswa SET password='$pwd' WHERE id_mahasiswa=$id");
        $_SESSION['flash_success'] = 'Password direset ke: mhs123';
        redirect('mahasiswa.php');
    }
}

$search = clean($_GET['search'] ?? '');
$page   = max(1, (int)($_GET['page'] ?? 1));
$limit  = 10; $offset = ($page-1)*$limit;
$where  = $search ? "WHERE nim LIKE '%$search%' OR nama LIKE '%$search%' OR email LIKE '%$search%'" : '';
$total  = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(*) as t FROM mahasiswa $where"))['t'];
$total_page = ceil($total/$limit);

$q = mysqli_query($koneksi, "SELECT * FROM mahasiswa $where ORDER BY created_at DESC LIMIT $limit OFFSET $offset");

require_once '../includes/header_admin.php';
?>

<div class="page-header">
    <div>
        <div class="page-header-title"><i class="fas fa-users me-2"></i>Data Mahasiswa</div>
        <div class="page-header-sub">Kelola akun dan data mahasiswa</div>
    </div>
    <button class="btn-gold" data-bs-toggle="modal" data-bs-target="#modalTambah">
        <i class="fas fa-plus"></i> Tambah Mahasiswa
    </button>
</div>

<div class="card-dark mb-4">
    <div class="card-body-dark">
        <form method="GET">
            <div class="search-dark">
                <input type="text" name="search" value="<?= $search ?>" placeholder="Cari NIM, nama, atau email...">
                <button type="submit"><i class="fas fa-search me-1"></i> Cari</button>
            </div>
        </form>
    </div>
</div>

<div class="card-dark">
    <div class="card-header-dark">
        <h5><i class="fas fa-list"></i> Daftar Mahasiswa <span style="font-size:13px;font-weight:400;color:var(--text-muted);">(<?= $total ?> data)</span></h5>
    </div>
    <div class="card-body-dark p-0">
        <div class="table-responsive">
            <table class="table-dark-custom">
                <thead>
                    <tr><th>#</th><th>Foto</th><th>NIM</th><th>Nama</th><th>Email</th><th>Prodi</th><th>Status</th><th>Aksi</th></tr>
                </thead>
                <tbody>
                    <?php $no=$offset+1; while ($r = mysqli_fetch_assoc($q)): ?>
                    <tr>
                        <td style="color:var(--text-muted)"><?= $no++ ?></td>
                        <td>
                            <img src="../uploads/foto/<?= $r['foto'] ?>"
                                 onerror="this.src='../assets/img/default.png'"
                                 class="avatar avatar-sm">
                        </td>
                        <td style="font-family:monospace;color:var(--gold-dark)"><?= $r['nim'] ?></td>
                        <td style="font-weight:600;"><?= clean($r['nama']) ?></td>
                        <td style="font-size:12px;color:var(--text-muted)"><?= $r['email'] ?></td>
                        <td style="font-size:12px;"><?= clean($r['prodi'] ?? '-') ?></td>
                        <td><?= getBadgeStatus($r['status']) ?></td>
                        <td>
                            <button class="btn-dark-sm" onclick="editMhs(<?= htmlspecialchars(json_encode($r)) ?>)">
                                <i class="fas fa-edit"></i>
                            </button>
                            <form method="POST" style="display:inline;">
                                <input type="hidden" name="aksi" value="reset_password">
                                <input type="hidden" name="id_mahasiswa" value="<?= $r['id_mahasiswa'] ?>">
                                <button type="submit" class="btn-dark-sm ms-1" title="Reset Password" onclick="return confirm('Reset password ke mhs123?')">
                                    <i class="fas fa-key"></i>
                                </button>
                            </form>
                            <button class="btn-dark-sm btn-danger-sm ms-1" onclick="hapusMhs(<?= $r['id_mahasiswa'] ?>, '<?= addslashes($r['nama']) ?>')">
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

<?php if ($total_page > 1): ?>
<div class="pagination-dark mt-3">
    <?php for ($i=1;$i<=$total_page;$i++): ?>
    <a href="?page=<?=$i?>&search=<?=$search?>" class="<?=$i==$page?'active':''?>"><?=$i?></a>
    <?php endfor; ?>
</div>
<?php endif; ?>

<!-- Modal Tambah -->
<div class="modal fade modal-dark" id="modalTambah" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="fas fa-user-plus me-2"></i>Tambah Mahasiswa</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <input type="hidden" name="aksi" value="tambah">
                <div class="modal-body" style="padding:24px;">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label-dark">NIM *</label>
                            <input type="text" name="nim" class="form-control-dark" required placeholder="Nomor Induk Mahasiswa">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label-dark">Nama Lengkap *</label>
                            <input type="text" name="nama" class="form-control-dark" required placeholder="Nama lengkap">
                        </div>
                        <div class="col-12">
                            <label class="form-label-dark">Email *</label>
                            <input type="email" name="email" class="form-control-dark" required placeholder="email@domain.com">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label-dark">No. HP</label>
                            <input type="text" name="no_hp" class="form-control-dark" placeholder="08xxxxxxxxxx">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label-dark">Password *</label>
                            <input type="password" name="password" class="form-control-dark" required placeholder="Min. 6 karakter">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label-dark">Fakultas</label>
                            <input type="text" name="fakultas" class="form-control-dark" placeholder="Nama fakultas">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label-dark">Program Studi</label>
                            <input type="text" name="prodi" class="form-control-dark" placeholder="Nama prodi">
                        </div>
                        <div class="col-12">
                            <label class="form-label-dark">Status</label>
                            <select name="status" class="form-control-dark">
                                <option value="aktif">Aktif</option>
                                <option value="nonaktif">Nonaktif</option>
                            </select>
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

<!-- Modal Edit -->
<div class="modal fade modal-dark" id="modalEdit" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="fas fa-edit me-2"></i>Edit Mahasiswa</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <input type="hidden" name="aksi" value="edit">
                <input type="hidden" name="id_mahasiswa" id="e_id">
                <div class="modal-body" style="padding:24px;">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label-dark">NIM *</label>
                            <input type="text" name="nim" id="e_nim" class="form-control-dark" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label-dark">Nama Lengkap *</label>
                            <input type="text" name="nama" id="e_nama" class="form-control-dark" required>
                        </div>
                        <div class="col-12">
                            <label class="form-label-dark">Email *</label>
                            <input type="email" name="email" id="e_email" class="form-control-dark" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label-dark">No. HP</label>
                            <input type="text" name="no_hp" id="e_hp" class="form-control-dark">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label-dark">Fakultas</label>
                            <input type="text" name="fakultas" id="e_fak" class="form-control-dark">
                        </div>
                        <div class="col-12">
                            <label class="form-label-dark">Program Studi</label>
                            <input type="text" name="prodi" id="e_prodi" class="form-control-dark">
                        </div>
                        <div class="col-12">
                            <label class="form-label-dark">Status</label>
                            <select name="status" id="e_status" class="form-control-dark">
                                <option value="aktif">Aktif</option>
                                <option value="nonaktif">Nonaktif</option>
                            </select>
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

<form method="POST" id="formHapus">
    <input type="hidden" name="aksi" value="hapus">
    <input type="hidden" name="id_mahasiswa" id="hapus_id">
</form>

<script>
function editMhs(d) {
    document.getElementById('e_id').value    = d.id_mahasiswa;
    document.getElementById('e_nim').value   = d.nim;
    document.getElementById('e_nama').value  = d.nama;
    document.getElementById('e_email').value = d.email;
    document.getElementById('e_hp').value    = d.no_hp || '';
    document.getElementById('e_fak').value   = d.fakultas || '';
    document.getElementById('e_prodi').value = d.prodi || '';
    document.getElementById('e_status').value= d.status;
    new bootstrap.Modal(document.getElementById('modalEdit')).show();
}
function hapusMhs(id, nama) {
    Swal.fire({
        title: 'Hapus Mahasiswa?',
        html: `Data <strong>${nama}</strong> akan dihapus permanen.`,
        icon: 'warning', showCancelButton: true,
        confirmButtonText: 'Ya, Hapus!', cancelButtonText: 'Batal',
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
