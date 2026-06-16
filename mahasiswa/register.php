<?php
session_start();
require_once '../koneksi.php';

if (isLoggedIn()) redirect('../login.php');

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nim      = clean($_POST['nim']);
    $nama     = clean($_POST['nama']);
    $email    = clean($_POST['email']);
    $password = $_POST['password'];
    $konfirm  = $_POST['konfirm_password'];
    $no_hp    = clean($_POST['no_hp']);
    $fakultas = clean($_POST['fakultas']);
    $prodi    = clean($_POST['prodi']);

    if (empty($nim)||empty($nama)||empty($email)||empty($password)) {
        $error = 'Semua field wajib diisi.';
    } elseif ($password !== $konfirm) {
        $error = 'Konfirmasi password tidak cocok.';
    } elseif (strlen($password) < 6) {
        $error = 'Password minimal 6 karakter.';
    } else {
        // Cek duplikat
        $cek = mysqli_query($koneksi, "SELECT id_mahasiswa FROM mahasiswa WHERE nim='$nim' OR email='$email'");
        if (mysqli_num_rows($cek) > 0) {
            $error = 'NIM atau email sudah terdaftar.';
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = mysqli_prepare($koneksi, "INSERT INTO mahasiswa (nim,nama,email,password,no_hp,fakultas,prodi) VALUES (?,?,?,?,?,?,?)");
            mysqli_stmt_bind_param($stmt, 'sssssss', $nim,$nama,$email,$hash,$no_hp,$fakultas,$prodi);
            if (mysqli_stmt_execute($stmt)) {
                redirect('../login.php?pesan=register');
            } else {
                $error = 'Registrasi gagal. Coba lagi.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar Akun Mahasiswa — SIP Kampus</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
<div class="login-page">
    <div style="width:100%;max-width:600px;position:relative;z-index:1;">

        <!-- Header -->
        <div style="text-align:center;margin-bottom:28px;">
            <div style="font-size:44px;margin-bottom:10px;">📚</div>
            <h2 style="font-size:22px;font-weight:800;color:var(--gold);">Daftar Akun Mahasiswa</h2>
            <p style="font-size:13px;color:var(--text-muted);">Buat akun untuk mengakses layanan perpustakaan</p>
        </div>

        <div style="background:linear-gradient(145deg,var(--dark1),var(--black2));border:1px solid var(--border);border-radius:20px;padding:36px;position:relative;overflow:hidden;">
            <div style="position:absolute;top:0;left:0;right:0;height:3px;background:linear-gradient(90deg,var(--gold-dark),var(--gold),var(--gold-dark));"></div>

            <?php if ($error): ?>
            <div class="alert-danger-dark mb-4"><i class="fas fa-exclamation-triangle me-2"></i><?= $error ?></div>
            <?php endif; ?>

            <form method="POST">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label-dark">NIM *</label>
                        <input type="text" name="nim" class="form-control-dark" required
                               placeholder="Nomor Induk Mahasiswa"
                               value="<?= clean($_POST['nim'] ?? '') ?>">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label-dark">Nama Lengkap *</label>
                        <input type="text" name="nama" class="form-control-dark" required
                               placeholder="Nama sesuai KTM"
                               value="<?= clean($_POST['nama'] ?? '') ?>">
                    </div>
                    <div class="col-12">
                        <label class="form-label-dark">Email *</label>
                        <input type="email" name="email" class="form-control-dark" required
                               placeholder="email@kampus.ac.id"
                               value="<?= clean($_POST['email'] ?? '') ?>">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label-dark">Password *</label>
                        <input type="password" name="password" class="form-control-dark" required
                               placeholder="Min. 6 karakter">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label-dark">Konfirmasi Password *</label>
                        <input type="password" name="konfirm_password" class="form-control-dark" required
                               placeholder="Ulangi password">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label-dark">No. HP</label>
                        <input type="text" name="no_hp" class="form-control-dark"
                               placeholder="08xxxxxxxxxx"
                               value="<?= clean($_POST['no_hp'] ?? '') ?>">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label-dark">Fakultas</label>
                        <input type="text" name="fakultas" class="form-control-dark"
                               placeholder="Nama fakultas"
                               value="<?= clean($_POST['fakultas'] ?? '') ?>">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label-dark">Program Studi</label>
                        <input type="text" name="prodi" class="form-control-dark"
                               placeholder="Nama prodi"
                               value="<?= clean($_POST['prodi'] ?? '') ?>">
                    </div>
                    <div class="col-12 mt-2">
                        <button type="submit" class="btn-gold w-100 justify-content-center" style="padding:13px;font-size:15px;">
                            <i class="fas fa-user-plus me-2"></i>Daftar Sekarang
                        </button>
                    </div>
                </div>
            </form>

            <div class="divider-gold mt-4 mb-3"></div>
            <div style="text-align:center;">
                <span style="font-size:13px;color:var(--text-muted);">Sudah punya akun?</span>
                <a href="../login.php" style="color:var(--gold-dark);text-decoration:none;font-weight:600;font-size:13px;"> Masuk di sini</a>
            </div>
        </div>
    </div>
</div>
</body>
</html>
