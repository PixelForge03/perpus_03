<?php
session_start();
require_once '../koneksi.php';
$page_title = 'Profil Saya';

$id_mhs = $_SESSION['user_id'];
$mhs    = mysqli_fetch_assoc(mysqli_query($koneksi,
    "SELECT * FROM mahasiswa WHERE id_mahasiswa=$id_mhs"));

$error   = '';
$success = '';

// ─── PROSES UPDATE PROFIL ───
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi = $_POST['aksi'] ?? '';

    // ─── Update Data Profil ───
    if ($aksi === 'update_profil') {
        $nama     = clean($_POST['nama']);
        $email    = clean($_POST['email']);
        $no_hp    = clean($_POST['no_hp']);
        $fakultas = clean($_POST['fakultas']);
        $prodi    = clean($_POST['prodi']);

        // Cek email duplikat (kecuali diri sendiri)
        $cek_email = mysqli_fetch_assoc(mysqli_query($koneksi,
            "SELECT id_mahasiswa FROM mahasiswa WHERE email='$email' AND id_mahasiswa != $id_mhs"));

        if (empty($nama) || empty($email)) {
            $error = 'Nama dan email wajib diisi.';
        } elseif ($cek_email) {
            $error = 'Email sudah digunakan akun lain.';
        } else {
            // Upload foto profil
            $foto = $mhs['foto'];
            if (!empty($_FILES['foto']['name'])) {
                $ext     = strtolower(pathinfo($_FILES['foto']['name'], PATHINFO_EXTENSION));
                $allowed = ['jpg', 'jpeg', 'png', 'webp'];
                $max_size = 2 * 1024 * 1024; // 2MB

                if (!in_array($ext, $allowed)) {
                    $error = 'Format foto tidak didukung. Gunakan JPG, PNG, atau WEBP.';
                } elseif ($_FILES['foto']['size'] > $max_size) {
                    $error = 'Ukuran foto maksimal 2MB.';
                } else {
                    $nama_file = 'foto_' . $id_mhs . '_' . time() . '.' . $ext;
                    $tujuan    = '../uploads/foto/' . $nama_file;
                    if (move_uploaded_file($_FILES['foto']['tmp_name'], $tujuan)) {
                        // Hapus foto lama jika bukan default
                        if ($foto !== 'default.png' && file_exists('../uploads/foto/' . $foto)) {
                            @unlink('../uploads/foto/' . $foto);
                        }
                        $foto = $nama_file;
                    } else {
                        $error = 'Gagal mengupload foto. Periksa izin folder uploads.';
                    }
                }
            }

            if (empty($error)) {
                $stmt = mysqli_prepare($koneksi,
                    "UPDATE mahasiswa SET nama=?, email=?, no_hp=?, fakultas=?, prodi=?, foto=? WHERE id_mahasiswa=?");
                mysqli_stmt_bind_param($stmt, 'ssssssi', $nama, $email, $no_hp, $fakultas, $prodi, $foto, $id_mhs);
                mysqli_stmt_execute($stmt);

                // Update session
                $_SESSION['nama'] = $nama;
                $_SESSION['foto'] = $foto;

                $_SESSION['flash_success'] = 'Profil berhasil diperbarui!';
                redirect('profil.php');
            }
        }
    }

    // ─── Ganti Password ───
    if ($aksi === 'ganti_password') {
        $pwd_lama   = $_POST['password_lama'];
        $pwd_baru   = $_POST['password_baru'];
        $pwd_konfirm = $_POST['password_konfirm'];

        if (!password_verify($pwd_lama, $mhs['password'])) {
            $error = 'Password lama tidak sesuai.';
        } elseif (strlen($pwd_baru) < 6) {
            $error = 'Password baru minimal 6 karakter.';
        } elseif ($pwd_baru !== $pwd_konfirm) {
            $error = 'Konfirmasi password baru tidak cocok.';
        } else {
            $hash = password_hash($pwd_baru, PASSWORD_DEFAULT);
            $stmt = mysqli_prepare($koneksi,
                "UPDATE mahasiswa SET password=? WHERE id_mahasiswa=?");
            mysqli_stmt_bind_param($stmt, 'si', $hash, $id_mhs);
            mysqli_stmt_execute($stmt);
            $_SESSION['flash_success'] = 'Password berhasil diubah!';
            redirect('profil.php');
        }
    }

    // Reload data setelah proses
    $mhs = mysqli_fetch_assoc(mysqli_query($koneksi,
        "SELECT * FROM mahasiswa WHERE id_mahasiswa=$id_mhs"));
}

// ─── Statistik Mahasiswa ───
$total_pinjam  = mysqli_fetch_assoc(mysqli_query($koneksi,
    "SELECT COUNT(*) as t FROM peminjaman WHERE id_mahasiswa=$id_mhs"))['t'];
$total_aktif   = mysqli_fetch_assoc(mysqli_query($koneksi,
    "SELECT COUNT(*) as t FROM peminjaman WHERE id_mahasiswa=$id_mhs AND status='disetujui'"))['t'];
$total_wishlist= mysqli_fetch_assoc(mysqli_query($koneksi,
    "SELECT COUNT(*) as t FROM wishlist WHERE id_mahasiswa=$id_mhs"))['t'];
$total_denda   = mysqli_fetch_assoc(mysqli_query($koneksi,
    "SELECT COALESCE(SUM(pg.denda),0) as t FROM pengembalian pg
     JOIN peminjaman p ON pg.id_peminjaman=p.id_peminjaman
     WHERE p.id_mahasiswa=$id_mhs"))['t'];

require_once '../includes/header_mahasiswa.php';
?>

<!-- ─── PAGE HEADER ─── -->
<div class="page-header">
    <div>
        <div class="page-header-title"><i class="fas fa-user-circle me-2"></i>Profil Saya</div>
        <div class="page-header-sub">Kelola informasi dan keamanan akun</div>
    </div>
</div>

<!-- ─── ALERT ─── -->
<?php if ($error): ?>
<div class="alert-danger-dark mb-4">
    <i class="fas fa-exclamation-triangle me-2"></i><?= clean($error) ?>
</div>
<?php endif; ?>

<div class="row g-4">

    <!-- ─── KOLOM KIRI: Foto & Ringkasan ─── -->
    <div class="col-lg-4">

        <!-- Card Foto Profil -->
        <div class="card-dark mb-4">
            <div class="card-body-dark" style="text-align:center;padding:32px 20px;">
                <!-- Avatar -->
                <div style="position:relative;display:inline-block;margin-bottom:16px;">
                    <img src="../uploads/foto/<?= $mhs['foto'] ?>"
                         onerror="this.src='../assets/img/default.png'"
                         class="avatar avatar-xl"
                         id="preview-foto"
                         style="box-shadow:0 8px 24px rgba(0,0,0,0.4);">
                    <label for="input-foto"
                        style="position:absolute;bottom:0;right:0;width:32px;height:32px;border-radius:50%;background:linear-gradient(135deg,var(--gold-dark),var(--gold));display:flex;align-items:center;justify-content:center;cursor:pointer;box-shadow:0 2px 8px rgba(0,0,0,0.4);border:2px solid var(--black2);">
                        <i class="fas fa-camera" style="color:#0a0a00;font-size:13px;"></i>
                    </label>
                </div>

                <div style="font-size:18px;font-weight:700;color:var(--text-main);margin-bottom:4px;">
                    <?= clean($mhs['nama']) ?>
                </div>
                <div style="font-size:13px;color:var(--gold-dark);margin-bottom:4px;">
                    <?= $mhs['nim'] ?>
                </div>
                <div style="font-size:12px;color:var(--text-muted);">
                    <?= clean($mhs['prodi'] ?? '-') ?>
                </div>

                <div class="divider-gold" style="margin:16px 0;"></div>

                <!-- Status Akun -->
                <div style="display:inline-flex;align-items:center;gap:6px;background:rgba(170,221,85,0.1);border:1px solid rgba(170,221,85,0.3);border-radius:20px;padding:6px 14px;font-size:12px;font-weight:600;color:#aadd55;">
                    <span style="width:6px;height:6px;background:#aadd55;border-radius:50%;display:inline-block;"></span>
                    Akun Aktif
                </div>

                <!-- Upload foto (hidden, dipicu label di atas) -->
                <form method="POST" enctype="multipart/form-data" id="form-foto">
                    <input type="hidden" name="aksi" value="update_profil">
                    <input type="hidden" name="nama"     value="<?= clean($mhs['nama']) ?>">
                    <input type="hidden" name="email"    value="<?= $mhs['email'] ?>">
                    <input type="hidden" name="no_hp"    value="<?= clean($mhs['no_hp'] ?? '') ?>">
                    <input type="hidden" name="fakultas" value="<?= clean($mhs['fakultas'] ?? '') ?>">
                    <input type="hidden" name="prodi"    value="<?= clean($mhs['prodi'] ?? '') ?>">
                    <input type="file" name="foto" id="input-foto" accept="image/*"
                           style="display:none;" onchange="previewFoto(this)">
                    <div id="tombol-upload" style="display:none;margin-top:12px;">
                        <button type="submit" class="btn-gold" style="padding:8px 20px;font-size:13px;">
                            <i class="fas fa-upload me-1"></i>Upload Foto
                        </button>
                        <button type="button" class="btn-dark-sm ms-2" onclick="batalFoto()">Batal</button>
                    </div>
                </form>
                <div style="font-size:11px;color:var(--text-muted);margin-top:8px;">
                    JPG, PNG, WEBP — Maks. 2MB
                </div>
            </div>
        </div>

        <!-- Card Statistik -->
        <div class="card-dark">
            <div class="card-header-dark">
                <h5><i class="fas fa-chart-bar"></i> Aktivitas Saya</h5>
            </div>
            <div class="card-body-dark" style="padding:16px;">
                <?php
                $stats = [
                    ['fa-book-open',  'Sedang Dipinjam', $total_aktif,          'var(--gold)'],
                    ['fa-history',    'Total Peminjaman', $total_pinjam,         '#64b5f6'],
                    ['fa-heart',      'Wishlist',         $total_wishlist,       '#f06292'],
                    ['fa-coins',      'Total Denda',      formatRupiah($total_denda), '#ff8855'],
                ];
                foreach ($stats as $s): ?>
                <div style="display:flex;align-items:center;justify-content:space-between;padding:10px 0;border-bottom:1px solid var(--border);">
                    <div style="display:flex;align-items:center;gap:10px;">
                        <div style="width:32px;height:32px;border-radius:8px;background:var(--dark2);border:1px solid var(--border);display:flex;align-items:center;justify-content:center;">
                            <i class="fas <?= $s[0] ?>" style="color:<?= $s[3] ?>;font-size:13px;"></i>
                        </div>
                        <span style="font-size:13px;color:var(--text-muted);"><?= $s[1] ?></span>
                    </div>
                    <span style="font-weight:700;color:<?= $s[3] ?>;font-size:14px;"><?= $s[2] ?></span>
                </div>
                <?php endforeach; ?>
            </div>
        </div>

    </div>

    <!-- ─── KOLOM KANAN: Form Edit & Password ─── -->
    <div class="col-lg-8">

        <!-- Card Edit Profil -->
        <div class="card-dark mb-4">
            <div class="card-header-dark">
                <h5><i class="fas fa-user-edit"></i> Edit Informasi Profil</h5>
            </div>
            <div class="card-body-dark" style="padding:24px;">
                <form method="POST" enctype="multipart/form-data">
                    <input type="hidden" name="aksi" value="update_profil">
                    <!-- Foto (dari form ini juga bisa, tapi yg utama pakai form-foto di atas) -->
                    <input type="hidden" name="foto_lama" value="<?= $mhs['foto'] ?>">

                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label-dark">NIM</label>
                            <input type="text" class="form-control-dark"
                                   value="<?= $mhs['nim'] ?>" disabled
                                   style="opacity:0.6;cursor:not-allowed;">
                            <div style="font-size:11px;color:var(--text-muted);margin-top:4px;">
                                NIM tidak dapat diubah
                            </div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label-dark">Nama Lengkap *</label>
                            <input type="text" name="nama" class="form-control-dark"
                                   required value="<?= clean($mhs['nama']) ?>"
                                   placeholder="Nama sesuai KTM">
                        </div>
                        <div class="col-12">
                            <label class="form-label-dark">Email *</label>
                            <input type="email" name="email" class="form-control-dark"
                                   required value="<?= $mhs['email'] ?>"
                                   placeholder="email@kampus.ac.id">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label-dark">No. HP / WhatsApp</label>
                            <input type="text" name="no_hp" class="form-control-dark"
                                   value="<?= clean($mhs['no_hp'] ?? '') ?>"
                                   placeholder="08xxxxxxxxxx">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label-dark">Fakultas</label>
                            <input type="text" name="fakultas" class="form-control-dark"
                                   value="<?= clean($mhs['fakultas'] ?? '') ?>"
                                   placeholder="Nama fakultas">
                        </div>
                        <div class="col-12">
                            <label class="form-label-dark">Program Studi</label>
                            <input type="text" name="prodi" class="form-control-dark"
                                   value="<?= clean($mhs['prodi'] ?? '') ?>"
                                   placeholder="Nama program studi">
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

        <!-- Card Ganti Password -->
        <div class="card-dark">
            <div class="card-header-dark">
                <h5><i class="fas fa-lock"></i> Ganti Password</h5>
            </div>
            <div class="card-body-dark" style="padding:24px;">
                <!-- Info keamanan -->
                <div style="background:rgba(201,168,76,0.06);border:1px solid rgba(201,168,76,0.15);border-radius:10px;padding:12px 16px;margin-bottom:20px;">
                    <div style="font-size:12px;color:var(--gold-dark);display:flex;flex-wrap:wrap;gap:12px;">
                        <span><i class="fas fa-shield-alt me-1"></i>Min. 6 karakter</span>
                        <span><i class="fas fa-font me-1"></i>Gunakan huruf & angka</span>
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
                                       placeholder="Masukkan password saat ini"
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
                            <!-- Indikator kekuatan password -->
                            <div id="strength-bar" style="margin-top:6px;height:4px;border-radius:4px;background:var(--dark2);overflow:hidden;">
                                <div id="strength-fill" style="height:100%;width:0;transition:all 0.3s;border-radius:4px;"></div>
                            </div>
                            <div id="strength-text" style="font-size:11px;color:var(--text-muted);margin-top:3px;"></div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label-dark">Konfirmasi Password Baru *</label>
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
// ─── Preview Foto ───
function previewFoto(input) {
    if (input.files && input.files[0]) {
        const reader = new FileReader();
        reader.onload = e => {
            document.getElementById('preview-foto').src = e.target.result;
        };
        reader.readAsDataURL(input.files[0]);
        document.getElementById('tombol-upload').style.display = 'block';
    }
}

function batalFoto() {
    document.getElementById('input-foto').value = '';
    document.getElementById('preview-foto').src = '../uploads/foto/<?= $mhs['foto'] ?>';
    document.getElementById('tombol-upload').style.display = 'none';
}

// ─── Toggle Password Visibility ───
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

// ─── Cek Kekuatan Password ───
function cekKekuatan(val) {
    const fill = document.getElementById('strength-fill');
    const text = document.getElementById('strength-text');
    let score  = 0;
    if (val.length >= 6)  score++;
    if (val.length >= 10) score++;
    if (/[A-Z]/.test(val)) score++;
    if (/[0-9]/.test(val)) score++;
    if (/[^A-Za-z0-9]/.test(val)) score++;

    const levels = [
        { w: '0%',   c: 'transparent', t: '' },
        { w: '20%',  c: '#c62828',     t: 'Sangat Lemah' },
        { w: '40%',  c: '#ff8855',     t: 'Lemah' },
        { w: '60%',  c: '#ffb74d',     t: 'Cukup' },
        { w: '80%',  c: '#c9a84c',     t: 'Kuat' },
        { w: '100%', c: '#aadd55',     t: 'Sangat Kuat' },
    ];
    fill.style.width      = levels[score].w;
    fill.style.background = levels[score].c;
    text.textContent      = levels[score].t;
    text.style.color      = levels[score].c;
}

// ─── Cek Kecocokan Password ───
function cekKonfirm() {
    const baru    = document.getElementById('pwd_baru').value;
    const konfirm = document.getElementById('pwd_konfirm').value;
    const el      = document.getElementById('match-text');
    if (!konfirm) { el.textContent = ''; return; }
    if (baru === konfirm) {
        el.textContent = '✓ Password cocok';
        el.style.color = '#aadd55';
    } else {
        el.textContent = '✗ Password tidak cocok';
        el.style.color = '#ff8855';
    }
}
</script>

<?php require_once '../includes/footer_mhs.php'; ?>
