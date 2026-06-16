<?php
session_start();
require_once '../koneksi.php';
$page_title = 'Profil Saya';

$id_user = $_SESSION['user_id'];
$user    = mysqli_fetch_assoc(mysqli_query($koneksi,
    "SELECT * FROM users WHERE id_user=$id_user"));

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi = $_POST['aksi'] ?? '';

    // ─── Update Profil ───
    if ($aksi === 'update_profil') {
        $nama     = clean($_POST['nama']);
        $username = clean($_POST['username']);

        $cek = mysqli_fetch_assoc(mysqli_query($koneksi,
            "SELECT id_user FROM users WHERE username='$username' AND id_user != $id_user"));

        if (empty($nama) || empty($username)) {
            $error = 'Nama dan username wajib diisi.';
        } elseif ($cek) {
            $error = 'Username sudah digunakan akun lain.';
        } else {
            // Upload foto
            $foto = $user['foto'] ?? 'default.png';
            if (!empty($_FILES['foto']['name'])) {
                $ext  = strtolower(pathinfo($_FILES['foto']['name'], PATHINFO_EXTENSION));
                $allowed = ['jpg','jpeg','png','webp'];
                if (!in_array($ext, $allowed)) {
                    $error = 'Format foto tidak didukung.';
                } elseif ($_FILES['foto']['size'] > 2*1024*1024) {
                    $error = 'Foto maksimal 2MB.';
                } else {
                    $nama_file = 'foto_admin_' . $id_user . '_' . time() . '.' . $ext;
                    if (move_uploaded_file($_FILES['foto']['tmp_name'], '../uploads/foto/' . $nama_file)) {
                        if ($foto !== 'default.png' && file_exists('../uploads/foto/' . $foto)) {
                            @unlink('../uploads/foto/' . $foto);
                        }
                        $foto = $nama_file;
                    }
                }
            }

            if (empty($error)) {
                $stmt = mysqli_prepare($koneksi,
                    "UPDATE users SET nama=?, username=?, foto=? WHERE id_user=?");
                mysqli_stmt_bind_param($stmt, 'sssi', $nama, $username, $foto, $id_user);
                mysqli_stmt_execute($stmt);
                $_SESSION['nama'] = $nama;
                $_SESSION['foto'] = $foto;
                $_SESSION['flash_success'] = 'Profil berhasil diperbarui!';
                redirect('profil.php');
            }
        }
    }

    // ─── Ganti Password ───
    if ($aksi === 'ganti_password') {
        $lama    = $_POST['password_lama'];
        $baru    = $_POST['password_baru'];
        $konfirm = $_POST['password_konfirm'];

        if (!password_verify($lama, $user['password'])) {
            $error = 'Password lama tidak sesuai.';
        } elseif (strlen($baru) < 6) {
            $error = 'Password baru minimal 6 karakter.';
        } elseif ($baru !== $konfirm) {
            $error = 'Konfirmasi password tidak cocok.';
        } else {
            $hash = password_hash($baru, PASSWORD_DEFAULT);
            $stmt = mysqli_prepare($koneksi, "UPDATE users SET password=? WHERE id_user=?");
            mysqli_stmt_bind_param($stmt, 'si', $hash, $id_user);
            mysqli_stmt_execute($stmt);
            $_SESSION['flash_success'] = 'Password berhasil diubah!';
            redirect('profil.php');
        }
    }

    $user = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT * FROM users WHERE id_user=$id_user"));
}

require_once '../includes/header_admin.php';
?>

<div class="page-header">
    <div>
        <div class="page-header-title"><i class="fas fa-user-circle me-2"></i>Profil Saya</div>
        <div class="page-header-sub">Kelola informasi dan keamanan akun</div>
    </div>
</div>

<?php if ($error): ?>
<div class="alert-danger-dark mb-4">
    <i class="fas fa-exclamation-triangle me-2"></i><?= clean($error) ?>
</div>
<?php endif; ?>

<div class="row g-4">

    <!-- ─── KIRI: Foto ─── -->
    <div class="col-lg-4">
        <div class="card-dark">
            <div class="card-body-dark" style="text-align:center;padding:32px 20px;">

                <div style="position:relative;display:inline-block;margin-bottom:16px;">
                    <img src="../uploads/foto/<?= $user['foto'] ?? 'default.png' ?>"
                         onerror="this.src='../assets/img/default.png'"
                         class="avatar avatar-xl"
                         id="preview-foto"
                         style="box-shadow:0 8px 24px rgba(0,0,0,0.4);">
                    <label for="input-foto"
                        style="position:absolute;bottom:0;right:0;width:32px;height:32px;border-radius:50%;background:linear-gradient(135deg,var(--gold-dark),var(--gold));display:flex;align-items:center;justify-content:center;cursor:pointer;border:2px solid var(--black2);box-shadow:0 2px 8px rgba(0,0,0,0.4);">
                        <i class="fas fa-camera" style="color:#0a0a00;font-size:13px;"></i>
                    </label>
                </div>

                <div style="font-size:18px;font-weight:700;color:var(--text-main);margin-bottom:4px;">
                    <?= clean($user['nama']) ?>
                </div>
                <div style="font-size:13px;color:var(--gold-dark);margin-bottom:4px;">
                    @<?= clean($user['username']) ?>
                </div>
                <div class="divider-gold" style="margin:14px 0;"></div>
                <span class="badge-gold">
                    <i class="fas fa-<?= $user['role']==='admin'?'crown':'user-tie' ?> me-1"></i>
                    <?= ucfirst($user['role']) ?>
                </span>

                <!-- Form upload foto -->
                <form method="POST" enctype="multipart/form-data" id="form-foto">
                    <input type="hidden" name="aksi" value="update_profil">
                    <input type="hidden" name="nama"     value="<?= clean($user['nama']) ?>">
                    <input type="hidden" name="username" value="<?= clean($user['username']) ?>">
                    <input type="file" name="foto" id="input-foto" accept="image/*"
                           style="display:none;" onchange="previewFoto(this)">
                    <div id="tombol-upload" style="display:none;margin-top:14px;">
                        <button type="submit" class="btn-gold" style="padding:8px 20px;font-size:13px;">
                            <i class="fas fa-upload me-1"></i>Upload Foto
                        </button>
                        <button type="button" class="btn-dark-sm ms-2" onclick="batalFoto()">Batal</button>
                    </div>
                </form>
                <div style="font-size:11px;color:var(--text-muted);margin-top:8px;">JPG, PNG, WEBP — Maks. 2MB</div>

            </div>
        </div>

        <!-- Info Akun -->
        <div class="card-dark mt-3">
            <div class="card-header-dark">
                <h5><i class="fas fa-info-circle"></i> Info Akun</h5>
            </div>
            <div class="card-body-dark" style="padding:16px;">
                <?php
                $info = [
                    ['fa-id-badge',   'ID Akun',    '#'.$user['id_user']],
                    ['fa-user-shield','Role',        ucfirst($user['role'])],
                    ['fa-calendar',   'Bergabung',   formatTanggal(date('Y-m-d', strtotime($user['created_at'])))],
                ];
                foreach ($info as $inf): ?>
                <div style="display:flex;align-items:center;gap:10px;padding:9px 0;border-bottom:1px solid var(--border);">
                    <i class="fas <?= $inf[0] ?>" style="color:var(--gold-dark);width:16px;text-align:center;"></i>
                    <span style="font-size:12px;color:var(--text-muted);flex:1;"><?= $inf[1] ?></span>
                    <span style="font-size:13px;font-weight:600;color:var(--text-main);"><?= $inf[2] ?></span>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <!-- ─── KANAN: Form ─── -->
    <div class="col-lg-8">

        <!-- Edit Profil -->
        <div class="card-dark mb-4">
            <div class="card-header-dark">
                <h5><i class="fas fa-user-edit"></i> Edit Informasi</h5>
            </div>
            <div class="card-body-dark" style="padding:24px;">
                <form method="POST" enctype="multipart/form-data">
                    <input type="hidden" name="aksi" value="update_profil">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label-dark">Nama Lengkap *</label>
                            <input type="text" name="nama" class="form-control-dark"
                                   required value="<?= clean($user['nama']) ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label-dark">Username *</label>
                            <input type="text" name="username" class="form-control-dark"
                                   required value="<?= clean($user['username']) ?>">
                            <div style="font-size:11px;color:var(--text-muted);margin-top:4px;">
                                ⚠️ Mengubah username akan mempengaruhi login
                            </div>
                        </div>
                        <div class="col-12">
                            <label class="form-label-dark">Role</label>
                            <input type="text" class="form-control-dark"
                                   value="<?= ucfirst($user['role']) ?>" disabled
                                   style="opacity:0.6;cursor:not-allowed;">
                        </div>
                        <div class="col-12">
                            <button type="submit" class="btn-gold">
                                <i class="fas fa-save me-1"></i>Simpan Perubahan
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        <!-- Ganti Password -->
        <div class="card-dark">
            <div class="card-header-dark">
                <h5><i class="fas fa-lock"></i> Ganti Password</h5>
            </div>
            <div class="card-body-dark" style="padding:24px;">
                <div style="background:rgba(201,168,76,0.06);border:1px solid rgba(201,168,76,0.15);border-radius:10px;padding:12px 16px;margin-bottom:20px;">
                    <div style="font-size:12px;color:var(--gold-dark);display:flex;flex-wrap:wrap;gap:12px;">
                        <span><i class="fas fa-shield-alt me-1"></i>Min. 6 karakter</span>
                        <span><i class="fas fa-eye-slash me-1"></i>Jangan bagikan ke siapapun</span>
                    </div>
                </div>
                <form method="POST">
                    <input type="hidden" name="aksi" value="ganti_password">
                    <div class="row g-3">
                        <div class="col-12">
                            <label class="form-label-dark">Password Lama *</label>
                            <div style="position:relative;">
                                <input type="password" name="password_lama" id="pwd_lama"
                                       class="form-control-dark" required
                                       placeholder="Password saat ini"
                                       style="padding-right:44px;">
                                <button type="button" onclick="togglePwd('pwd_lama','eye_lama')"
                                    style="position:absolute;right:12px;top:50%;transform:translateY(-50%);background:none;border:none;color:var(--text-muted);cursor:pointer;">
                                    <i class="fas fa-eye" id="eye_lama"></i>
                                </button>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label-dark">Password Baru *</label>
                            <div style="position:relative;">
                                <input type="password" name="password_baru" id="pwd_baru"
                                       class="form-control-dark" required
                                       placeholder="Min. 6 karakter"
                                       style="padding-right:44px;"
                                       oninput="cekKekuatan(this.value)">
                                <button type="button" onclick="togglePwd('pwd_baru','eye_baru')"
                                    style="position:absolute;right:12px;top:50%;transform:translateY(-50%);background:none;border:none;color:var(--text-muted);cursor:pointer;">
                                    <i class="fas fa-eye" id="eye_baru"></i>
                                </button>
                            </div>
                            <div id="strength-bar" style="margin-top:6px;height:4px;border-radius:4px;background:var(--dark2);overflow:hidden;">
                                <div id="strength-fill" style="height:100%;width:0;transition:all 0.3s;border-radius:4px;"></div>
                            </div>
                            <div id="strength-text" style="font-size:11px;color:var(--text-muted);margin-top:3px;"></div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label-dark">Konfirmasi Password *</label>
                            <div style="position:relative;">
                                <input type="password" name="password_konfirm" id="pwd_konfirm"
                                       class="form-control-dark" required
                                       placeholder="Ulangi password baru"
                                       style="padding-right:44px;"
                                       oninput="cekKonfirm()">
                                <button type="button" onclick="togglePwd('pwd_konfirm','eye_konfirm')"
                                    style="position:absolute;right:12px;top:50%;transform:translateY(-50%);background:none;border:none;color:var(--text-muted);cursor:pointer;">
                                    <i class="fas fa-eye" id="eye_konfirm"></i>
                                </button>
                            </div>
                            <div id="match-text" style="font-size:11px;margin-top:3px;"></div>
                        </div>
                        <div class="col-12">
                            <button type="submit" class="btn-gold-outline">
                                <i class="fas fa-lock me-1"></i>Ganti Password
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>

    </div>
</div>

<script>
function previewFoto(input) {
    if (input.files && input.files[0]) {
        const reader = new FileReader();
        reader.onload = e => document.getElementById('preview-foto').src = e.target.result;
        reader.readAsDataURL(input.files[0]);
        document.getElementById('tombol-upload').style.display = 'block';
    }
}
function batalFoto() {
    document.getElementById('input-foto').value = '';
    document.getElementById('preview-foto').src = '../uploads/foto/<?= $user['foto'] ?? 'default.png' ?>';
    document.getElementById('tombol-upload').style.display = 'none';
}
function togglePwd(inputId, iconId) {
    const inp = document.getElementById(inputId);
    const icon = document.getElementById(iconId);
    inp.type = inp.type === 'password' ? 'text' : 'password';
    icon.classList.toggle('fa-eye'); icon.classList.toggle('fa-eye-slash');
}
function cekKekuatan(val) {
    let score = 0;
    if (val.length >= 6)  score++;
    if (val.length >= 10) score++;
    if (/[A-Z]/.test(val)) score++;
    if (/[0-9]/.test(val)) score++;
    if (/[^A-Za-z0-9]/.test(val)) score++;
    const levels = [
        {w:'0%',c:'transparent',t:''},
        {w:'20%',c:'#c62828',t:'Sangat Lemah'},
        {w:'40%',c:'#ff8855',t:'Lemah'},
        {w:'60%',c:'#ffb74d',t:'Cukup'},
        {w:'80%',c:'#c9a84c',t:'Kuat'},
        {w:'100%',c:'#aadd55',t:'Sangat Kuat'},
    ];
    document.getElementById('strength-fill').style.width = levels[score].w;
    document.getElementById('strength-fill').style.background = levels[score].c;
    document.getElementById('strength-text').textContent = levels[score].t;
    document.getElementById('strength-text').style.color = levels[score].c;
}
function cekKonfirm() {
    const baru = document.getElementById('pwd_baru').value;
    const konfirm = document.getElementById('pwd_konfirm').value;
    const el = document.getElementById('match-text');
    if (!konfirm) { el.textContent=''; return; }
    if (baru === konfirm) { el.textContent='✓ Password cocok'; el.style.color='#aadd55'; }
    else { el.textContent='✗ Tidak cocok'; el.style.color='#ff8855'; }
}
</script>

<?php require_once '../includes/footer_admin.php'; ?>
