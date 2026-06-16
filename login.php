<?php
session_start();
require_once 'koneksi.php';

if (isLoggedIn()) {
    if (isMahasiswa()) redirect('mahasiswa/dashboard.php');
    else redirect('admin/dashboard.php');
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = trim($_POST['password'] ?? '');
    $role_req = $_POST['role'] ?? 'staff';

    if (empty($username) || empty($password)) {
        $error = 'Username dan password wajib diisi.';
    } else {
        if ($role_req === 'mahasiswa') {
            // Cek tabel mahasiswa
            $stmt = mysqli_prepare($koneksi, "SELECT * FROM mahasiswa WHERE nim=? OR email=? LIMIT 1");
            mysqli_stmt_bind_param($stmt, 'ss', $username, $username);
            mysqli_stmt_execute($stmt);
            $result = mysqli_stmt_get_result($stmt);
            $user = mysqli_fetch_assoc($result);
            if ($user && password_verify($password, $user['password'])) {
                if ($user['status'] === 'nonaktif') {
                    $error = 'Akun Anda dinonaktifkan. Hubungi admin.';
                } else {
                    $_SESSION['user_id']  = $user['id_mahasiswa'];
                    $_SESSION['nama']     = $user['nama'];
                    $_SESSION['role']     = 'mahasiswa';
                    $_SESSION['foto']     = $user['foto'];
                    $_SESSION['nim']      = $user['nim'];
                    redirect('mahasiswa/dashboard.php');
                }
            } else {
                $error = 'NIM/Email atau password salah.';
            }
        } else {
            // Cek tabel users (admin & petugas)
            $stmt = mysqli_prepare($koneksi, "SELECT * FROM users WHERE username=? LIMIT 1");
            mysqli_stmt_bind_param($stmt, 's', $username);
            mysqli_stmt_execute($stmt);
            $result = mysqli_stmt_get_result($stmt);
            $user = mysqli_fetch_assoc($result);
            if ($user && password_verify($password, $user['password'])) {
                $_SESSION['user_id'] = $user['id_user'];
                $_SESSION['nama']    = $user['nama'];
                $_SESSION['role']    = $user['role'];
                $_SESSION['foto']    = $user['foto'];
                redirect('admin/dashboard.php');
            } else {
                $error = 'Username atau password salah.';
            }
        }
    }
}

$pesan_get = '';
if (isset($_GET['pesan'])) {
    if ($_GET['pesan'] === 'belum_login') $pesan_get = 'Silakan login terlebih dahulu.';
    if ($_GET['pesan'] === 'logout') $pesan_get = 'Anda berhasil logout.';
    if ($_GET['pesan'] === 'register') $pesan_get = 'Registrasi berhasil! Silakan login.';
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login — SIP Kampus Perpustakaan</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<div class="login-page">
    <div class="login-container">

        <!-- ─── KIRI: Branding ─── -->
        <div class="login-left">
            <div style="font-size:52px;margin-bottom:20px;">📚</div>
            <h2 style="font-size:26px;font-weight:800;color:#f0c040;margin-bottom:8px;line-height:1.2;">
                Sistem Informasi<br>Perpustakaan Kampus
            </h2>
            <p style="font-size:14px;color:#888060;line-height:1.7;margin-bottom:32px;">
                Portal terpadu untuk manajemen buku, peminjaman, dan layanan perpustakaan digital.
            </p>

            <div style="display:flex;flex-direction:column;gap:12px;">
                <?php
                $fitur = [
                    ['fa-book','Katalog buku digital lengkap'],
                    ['fa-laptop','Pengajuan peminjaman online'],
                    ['fa-chart-bar','Laporan & statistik real-time'],
                    ['fa-bell','Notifikasi status peminjaman'],
                ];
                foreach ($fitur as $f): ?>
                <div style="display:flex;align-items:center;gap:12px;">
                    <div style="width:32px;height:32px;border-radius:8px;background:rgba(201,168,76,0.1);border:1px solid rgba(201,168,76,0.2);display:flex;align-items:center;justify-content:center;color:#c9a84c;font-size:13px;flex-shrink:0;">
                        <i class="fas <?= $f[0] ?>"></i>
                    </div>
                    <span style="font-size:13px;color:#aaa090;"><?= $f[1] ?></span>
                </div>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- ─── KANAN: Form ─── -->
        <div class="login-right">
            <h3 style="font-size:22px;font-weight:800;color:#f0c040;margin-bottom:4px;">Selamat Datang 👋</h3>
            <p style="font-size:13px;color:#888060;margin-bottom:28px;">Masuk ke akun Anda</p>

            <?php if ($error): ?>
                <div class="alert-danger-dark mb-3"><i class="fas fa-exclamation-triangle me-2"></i><?= clean($error) ?></div>
            <?php endif; ?>

            <?php if ($pesan_get): ?>
                <div class="alert-gold mb-3"><i class="fas fa-info-circle me-2"></i><?= clean($pesan_get) ?></div>
            <?php endif; ?>

            <!-- Tab Role -->
            <div style="display:flex;gap:8px;background:var(--dark2);border:1px solid var(--border);border-radius:12px;padding:4px;margin-bottom:24px;">
                <button type="button" onclick="setRole('staff')"
                    id="tab-staff"
                    style="flex:1;padding:9px;border-radius:9px;border:none;font-size:13px;font-weight:600;cursor:pointer;transition:all 0.2s;background:linear-gradient(135deg,#c9a84c,#f0c040);color:#0a0a00;">
                    <i class="fas fa-user-tie me-1"></i> Admin/Petugas
                </button>
                <button type="button" onclick="setRole('mahasiswa')"
                    id="tab-mhs"
                    style="flex:1;padding:9px;border-radius:9px;border:none;font-size:13px;font-weight:600;cursor:pointer;transition:all 0.2s;background:transparent;color:#888060;">
                    <i class="fas fa-user-graduate me-1"></i> Mahasiswa
                </button>
            </div>

            <form method="POST">
                <input type="hidden" name="role" id="role-input" value="staff">

                <div style="margin-bottom:16px;">
                    <label class="form-label-dark" id="label-user">Username</label>
                    <div style="position:relative;">
                        <i class="fas fa-user" style="position:absolute;left:14px;top:50%;transform:translateY(-50%);color:#555040;font-size:14px;"></i>
                        <input type="text" name="username" class="form-control-dark" style="padding-left:40px;"
                               placeholder="Masukkan username..." required
                               value="<?= clean($_POST['username'] ?? '') ?>">
                    </div>
                </div>

                <div style="margin-bottom:20px;">
                    <label class="form-label-dark">Password</label>
                    <div style="position:relative;">
                        <i class="fas fa-lock" style="position:absolute;left:14px;top:50%;transform:translateY(-50%);color:#555040;font-size:14px;"></i>
                        <input type="password" name="password" id="password-input" class="form-control-dark" style="padding-left:40px;padding-right:44px;"
                               placeholder="Masukkan password..." required>
                        <button type="button" onclick="togglePass()"
                            style="position:absolute;right:12px;top:50%;transform:translateY(-50%);background:none;border:none;color:#555040;cursor:pointer;padding:4px;">
                            <i class="fas fa-eye" id="eye-icon"></i>
                        </button>
                    </div>
                </div>

                <button type="submit" class="btn-gold w-100 justify-content-center" style="padding:12px;">
                    <i class="fas fa-sign-in-alt"></i> Masuk Sistem
                </button>
            </form>

            <div class="divider-gold mt-4 mb-3"></div>

            <div style="text-align:center;">
                <span style="font-size:13px;color:#555040;">Belum punya akun mahasiswa?</span>
                <a href="mahasiswa/register.php" style="color:#c9a84c;text-decoration:none;font-size:13px;font-weight:600;"> Daftar di sini</a>
            </div>
            <div style="text-align:center;margin-top:12px;">
                <a href="index.php" style="color:#555040;text-decoration:none;font-size:13px;">← Kembali ke Katalog</a>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
function setRole(role) {
    document.getElementById('role-input').value = role;
    const tabStaff = document.getElementById('tab-staff');
    const tabMhs   = document.getElementById('tab-mhs');
    const labelUser = document.getElementById('label-user');
    if (role === 'mahasiswa') {
        tabMhs.style.background   = 'linear-gradient(135deg,#c9a84c,#f0c040)';
        tabMhs.style.color        = '#0a0a00';
        tabStaff.style.background = 'transparent';
        tabStaff.style.color      = '#888060';
        labelUser.textContent = 'NIM / Email';
    } else {
        tabStaff.style.background = 'linear-gradient(135deg,#c9a84c,#f0c040)';
        tabStaff.style.color      = '#0a0a00';
        tabMhs.style.background   = 'transparent';
        tabMhs.style.color        = '#888060';
        labelUser.textContent = 'Username';
    }
}

function togglePass() {
    const inp  = document.getElementById('password-input');
    const icon = document.getElementById('eye-icon');
    if (inp.type === 'password') { inp.type = 'text'; icon.classList.replace('fa-eye','fa-eye-slash'); }
    else { inp.type = 'password'; icon.classList.replace('fa-eye-slash','fa-eye'); }
}
</script>
</body>
</html>
