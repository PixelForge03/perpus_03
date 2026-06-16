<?php
session_start();
require_once '../koneksi.php';
$page_title = 'Data Petugas';

// ─── Hanya admin yang boleh akses ───
if (!isAdmin()) {
    $_SESSION['flash_error'] = 'Akses ditolak. Hanya Admin yang dapat mengelola petugas.';
    redirect('dashboard.php');
}

// ─── PROSES CRUD ───
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi = $_POST['aksi'] ?? '';

    // ─── Tambah Petugas ───
    if ($aksi === 'tambah') {
        $nama     = clean($_POST['nama']);
        $username = clean($_POST['username']);
        $password = $_POST['password'];
        $role     = 'petugas';

        // Validasi duplikat username
        $cek = mysqli_fetch_assoc(mysqli_query($koneksi,
            "SELECT id_user FROM users WHERE username='$username'"));
        if ($cek) {
            $_SESSION['flash_error'] = "Username '$username' sudah digunakan!";
        } elseif (strlen($password) < 6) {
            $_SESSION['flash_error'] = 'Password minimal 6 karakter.';
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = mysqli_prepare($koneksi,
                "INSERT INTO users (nama, username, password, role) VALUES (?, ?, ?, 'petugas')");
            mysqli_stmt_bind_param($stmt, 'sss', $nama, $username, $hash);
            mysqli_stmt_execute($stmt);
            $_SESSION['flash_success'] = 'Petugas berhasil ditambahkan!';
        }
        redirect('petugas.php');
    }

    // ─── Edit Petugas ───
    if ($aksi === 'edit') {
        $id       = (int)$_POST['id_user'];
        $nama     = clean($_POST['nama']);
        $username = clean($_POST['username']);

        // Cek duplikat username (kecuali diri sendiri)
        $cek = mysqli_fetch_assoc(mysqli_query($koneksi,
            "SELECT id_user FROM users WHERE username='$username' AND id_user != $id"));
        if ($cek) {
            $_SESSION['flash_error'] = "Username '$username' sudah digunakan petugas lain!";
        } else {
            $stmt = mysqli_prepare($koneksi,
                "UPDATE users SET nama=?, username=? WHERE id_user=? AND role='petugas'");
            mysqli_stmt_bind_param($stmt, 'ssi', $nama, $username, $id);
            mysqli_stmt_execute($stmt);
            $_SESSION['flash_success'] = 'Data petugas berhasil diperbarui!';
        }
        redirect('petugas.php');
    }

    // ─── Reset Password ───
    if ($aksi === 'reset_password') {
        $id      = (int)$_POST['id_user'];
        $new_pwd = $_POST['new_password'] ?? 'petugas123';
        if (strlen($new_pwd) < 6) $new_pwd = 'petugas123';
        $hash = password_hash($new_pwd, PASSWORD_DEFAULT);
        $stmt = mysqli_prepare($koneksi, "UPDATE users SET password=? WHERE id_user=? AND role='petugas'");
        mysqli_stmt_bind_param($stmt, 'si', $hash, $id);
        mysqli_stmt_execute($stmt);
        $_SESSION['flash_success'] = "Password berhasil direset ke: $new_pwd";
        redirect('petugas.php');
    }

    // ─── Hapus Petugas ───
    if ($aksi === 'hapus') {
        $id = (int)$_POST['id_user'];
        // Jangan hapus diri sendiri
        if ($id === (int)$_SESSION['user_id']) {
            $_SESSION['flash_error'] = 'Tidak bisa menghapus akun yang sedang aktif!';
        } else {
            mysqli_query($koneksi, "DELETE FROM users WHERE id_user=$id AND role='petugas'");
            $_SESSION['flash_success'] = 'Petugas berhasil dihapus.';
        }
        redirect('petugas.php');
    }
}

// ─── Ambil Data Petugas ───
$search = clean($_GET['search'] ?? '');
$where  = $search
    ? "WHERE role='petugas' AND (nama LIKE '%$search%' OR username LIKE '%$search%')"
    : "WHERE role='petugas'";

$q_petugas = mysqli_query($koneksi,
    "SELECT * FROM users $where ORDER BY created_at DESC");

$total_petugas = mysqli_fetch_assoc(mysqli_query($koneksi,
    "SELECT COUNT(*) as t FROM users WHERE role='petugas'"))['t'];

require_once '../includes/header_admin.php';
?>

<!-- ─── PAGE HEADER ─── -->
<div class="page-header">
    <div>
        <div class="page-header-title"><i class="fas fa-user-tie me-2"></i>Data Petugas</div>
        <div class="page-header-sub">Kelola akun petugas perpustakaan</div>
    </div>
    <button class="btn-gold" data-bs-toggle="modal" data-bs-target="#modalTambah">
        <i class="fas fa-plus"></i> Tambah Petugas
    </button>
</div>

<!-- ─── STAT CARDS ─── -->
<div class="row g-3 mb-4">
    <div class="col-6 col-md-3">
        <div class="stat-card">
            <div class="stat-icon"><i class="fas fa-user-tie"></i></div>
            <div class="stat-value"><?= $total_petugas ?></div>
            <div class="stat-label">Total Petugas</div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="stat-card">
            <div class="stat-icon"><i class="fas fa-check-circle"></i></div>
            <div class="stat-value"><?= $total_petugas ?></div>
            <div class="stat-label">Petugas Aktif</div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="stat-card">
            <div class="stat-icon"><i class="fas fa-tasks"></i></div>
            <div class="stat-value">
                <?= mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(*) as t FROM peminjaman WHERE status='menunggu'"))['t'] ?>
            </div>
            <div class="stat-label">Tugas Pending</div>
            <div style="font-size:11px;color:var(--text-muted);margin-top:4px;">Pengajuan menunggu</div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="stat-card">
            <div class="stat-icon"><i class="fas fa-book-open"></i></div>
            <div class="stat-value">
                <?= mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(*) as t FROM peminjaman WHERE status='disetujui'"))['t'] ?>
            </div>
            <div class="stat-label">Pinjaman Aktif</div>
        </div>
    </div>
</div>

<!-- ─── SEARCH ─── -->
<div class="card-dark mb-4">
    <div class="card-body-dark">
        <form method="GET">
            <div class="search-dark">
                <input type="text" name="search" value="<?= $search ?>"
                       placeholder="Cari nama atau username petugas...">
                <button type="submit"><i class="fas fa-search me-1"></i> Cari</button>
            </div>
        </form>
    </div>
</div>

<!-- ─── TABEL PETUGAS ─── -->
<div class="card-dark">
    <div class="card-header-dark">
        <h5><i class="fas fa-list"></i> Daftar Petugas
            <span style="font-size:13px;font-weight:400;color:var(--text-muted);">
                (<?= $total_petugas ?> petugas)
            </span>
        </h5>
    </div>
    <div class="card-body-dark p-0">
        <div class="table-responsive">
            <table class="table-dark-custom">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Foto</th>
                        <th>Nama</th>
                        <th>Username</th>
                        <th>Role</th>
                        <th>Bergabung</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $no = 1;
                    $rows_petugas = [];
                    while ($p = mysqli_fetch_assoc($q_petugas)) $rows_petugas[] = $p;

                    if (empty($rows_petugas)): ?>
                    <tr>
                        <td colspan="7" style="text-align:center;padding:40px;color:var(--text-muted);">
                            <i class="fas fa-user-slash" style="font-size:32px;margin-bottom:10px;opacity:0.3;display:block;"></i>
                            Belum ada petugas terdaftar
                        </td>
                    </tr>
                    <?php else:
                    foreach ($rows_petugas as $p): ?>
                    <tr>
                        <td style="color:var(--text-muted)"><?= $no++ ?></td>
                        <td>
                            <img src="../uploads/foto/<?= $p['foto'] ?? 'default.png' ?>"
                                 onerror="this.src='../assets/img/default.png'"
                                 class="avatar avatar-sm">
                        </td>
                        <td>
                            <div style="font-weight:600;color:var(--text-main);">
                                <?= clean($p['nama']) ?>
                            </div>
                            <?php if ($p['id_user'] == $_SESSION['user_id']): ?>
                            <span style="font-size:10px;background:rgba(201,168,76,0.15);color:var(--gold);border:1px solid rgba(201,168,76,0.3);border-radius:10px;padding:1px 8px;">
                                Anda
                            </span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <code style="background:var(--dark2);color:var(--gold-dark);padding:3px 8px;border-radius:6px;font-size:13px;border:1px solid var(--border);">
                                <?= clean($p['username']) ?>
                            </code>
                        </td>
                        <td>
                            <span class="badge-gold">
                                <i class="fas fa-user-tie me-1"></i>Petugas
                            </span>
                        </td>
                        <td style="font-size:12px;color:var(--text-muted);">
                            <?= formatTanggal(date('Y-m-d', strtotime($p['created_at']))) ?>
                        </td>
                        <td>
                            <div style="display:flex;gap:6px;flex-wrap:wrap;">
                                <!-- Edit -->
                                <button class="btn-dark-sm" title="Edit Data"
                                    onclick="editPetugas(<?= htmlspecialchars(json_encode($p)) ?>)">
                                    <i class="fas fa-edit"></i>
                                </button>
                                <!-- Reset Password -->
                                <button class="btn-dark-sm" title="Reset Password"
                                    style="color:#ffb74d;border-color:#5a3800;"
                                    onclick="resetPassword(<?= $p['id_user'] ?>, '<?= addslashes($p['nama']) ?>')">
                                    <i class="fas fa-key"></i>
                                </button>
                                <!-- Hapus -->
                                <?php if ($p['id_user'] != $_SESSION['user_id']): ?>
                                <button class="btn-dark-sm btn-danger-sm" title="Hapus"
                                    onclick="hapusPetugas(<?= $p['id_user'] ?>, '<?= addslashes($p['nama']) ?>')">
                                    <i class="fas fa-trash"></i>
                                </button>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; endif; ?>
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
                <h5 class="modal-title">
                    <i class="fas fa-user-plus me-2"></i>Tambah Petugas Baru
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <input type="hidden" name="aksi" value="tambah">
                <div class="modal-body" style="padding:24px;">
                    <div style="margin-bottom:16px;">
                        <label class="form-label-dark">Nama Lengkap *</label>
                        <input type="text" name="nama" class="form-control-dark"
                               required placeholder="Nama lengkap petugas">
                    </div>
                    <div style="margin-bottom:16px;">
                        <label class="form-label-dark">Username *</label>
                        <input type="text" name="username" class="form-control-dark"
                               required placeholder="Username untuk login"
                               pattern="[a-zA-Z0-9_]{4,20}"
                               title="4-20 karakter, hanya huruf, angka, dan underscore">
                        <div style="font-size:11px;color:var(--text-muted);margin-top:4px;">
                            4-20 karakter, huruf/angka/underscore saja
                        </div>
                    </div>
                    <div style="margin-bottom:16px;">
                        <label class="form-label-dark">Password *</label>
                        <div style="position:relative;">
                            <input type="password" name="password" id="pwd_tambah"
                                   class="form-control-dark" required
                                   placeholder="Min. 6 karakter"
                                   style="padding-right:44px;">
                            <button type="button" onclick="togglePwd('pwd_tambah','eye_tambah')"
                                style="position:absolute;right:12px;top:50%;transform:translateY(-50%);background:none;border:none;color:var(--text-muted);cursor:pointer;">
                                <i class="fas fa-eye" id="eye_tambah"></i>
                            </button>
                        </div>
                    </div>
                    <div style="background:var(--dark2);border:1px solid var(--border);border-radius:10px;padding:12px;">
                        <div style="font-size:12px;font-weight:600;color:var(--gold-dark);margin-bottom:6px;">
                            <i class="fas fa-info-circle me-1"></i>Hak Akses Petugas
                        </div>
                        <div style="font-size:12px;color:var(--text-muted);display:flex;flex-wrap:wrap;gap:6px;">
                            <span>✓ Kelola Buku</span>
                            <span>✓ Approve Pengajuan</span>
                            <span>✓ Proses Pengembalian</span>
                            <span>✓ Lihat Mahasiswa</span>
                        </div>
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
                <h5 class="modal-title"><i class="fas fa-edit me-2"></i>Edit Data Petugas</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <input type="hidden" name="aksi" value="edit">
                <input type="hidden" name="id_user" id="edit_id">
                <div class="modal-body" style="padding:24px;">
                    <div style="margin-bottom:16px;">
                        <label class="form-label-dark">Nama Lengkap *</label>
                        <input type="text" name="nama" id="edit_nama"
                               class="form-control-dark" required>
                    </div>
                    <div>
                        <label class="form-label-dark">Username *</label>
                        <input type="text" name="username" id="edit_username"
                               class="form-control-dark" required>
                        <div style="font-size:11px;color:var(--text-muted);margin-top:4px;">
                            ⚠️ Mengubah username akan mempengaruhi login petugas
                        </div>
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

<!-- ─── MODAL RESET PASSWORD ─── -->
<div class="modal fade modal-dark" id="modalReset" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="fas fa-key me-2"></i>Reset Password Petugas</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <input type="hidden" name="aksi" value="reset_password">
                <input type="hidden" name="id_user" id="reset_id">
                <div class="modal-body" style="padding:24px;">
                    <div style="background:rgba(201,168,76,0.08);border:1px solid rgba(201,168,76,0.2);border-radius:10px;padding:12px 16px;margin-bottom:18px;">
                        <div style="font-size:13px;color:var(--gold-dark);">
                            <i class="fas fa-user me-1"></i>
                            Mereset password untuk: <strong id="reset_nama" style="color:var(--gold);"></strong>
                        </div>
                    </div>
                    <div>
                        <label class="form-label-dark">Password Baru *</label>
                        <div style="position:relative;">
                            <input type="password" name="new_password" id="pwd_reset"
                                   class="form-control-dark" required
                                   placeholder="Min. 6 karakter"
                                   value="petugas123"
                                   style="padding-right:44px;">
                            <button type="button" onclick="togglePwd('pwd_reset','eye_reset')"
                                style="position:absolute;right:12px;top:50%;transform:translateY(-50%);background:none;border:none;color:var(--text-muted);cursor:pointer;">
                                <i class="fas fa-eye" id="eye_reset"></i>
                            </button>
                        </div>
                        <div style="font-size:11px;color:var(--text-muted);margin-top:4px;">
                            Default: <code style="color:var(--gold-dark);">petugas123</code>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn-dark-sm" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn-gold">
                        <i class="fas fa-key"></i> Reset Password
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Form Hapus -->
<form method="POST" id="formHapus">
    <input type="hidden" name="aksi" value="hapus">
    <input type="hidden" name="id_user" id="hapus_id">
</form>

<script>
function editPetugas(data) {
    document.getElementById('edit_id').value       = data.id_user;
    document.getElementById('edit_nama').value     = data.nama;
    document.getElementById('edit_username').value = data.username;
    new bootstrap.Modal(document.getElementById('modalEdit')).show();
}

function resetPassword(id, nama) {
    document.getElementById('reset_id').value  = id;
    document.getElementById('reset_nama').textContent = nama;
    new bootstrap.Modal(document.getElementById('modalReset')).show();
}

function hapusPetugas(id, nama) {
    Swal.fire({
        title: 'Hapus Petugas?',
        html: `Akun petugas <strong>"${nama}"</strong> akan dihapus permanen.<br><small style="color:#aaa">Tindakan ini tidak bisa dibatalkan.</small>`,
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

function togglePwd(inputId, iconId) {
    const inp  = document.getElementById(inputId);
    const icon = document.getElementById(iconId);
    if (inp.type === 'password') {
        inp.type = 'text';
        icon.classList.replace('fa-eye', 'fa-eye-slash');
    } else {
        inp.type = 'password';
        icon.classList.replace('fa-eye-slash', 'fa-eye');
    }
}
</script>

<?php require_once '../includes/footer_admin.php'; ?>
