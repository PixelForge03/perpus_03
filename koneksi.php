<?php
// =====================================================
// KONEKSI DATABASE
// =====================================================
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'perpus_sip_kampus');

$koneksi = mysqli_connect(DB_HOST, DB_USER, DB_PASS, DB_NAME);

if (!$koneksi) {
    die("<div style='font-family:sans-serif;padding:20px;background:#1a0500;color:#ff8855;border:1px solid #5a2000;border-radius:8px;'>
        ❌ Koneksi database gagal: " . mysqli_connect_error() . "
    </div>");
}

mysqli_set_charset($koneksi, 'utf8mb4');

// ─── Helper Functions ───

function clean($data) {
    return htmlspecialchars(strip_tags(trim($data)));
}

function redirect($url) {
    header("Location: $url");
    exit;
}

function isLoggedIn() {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

function isMahasiswa() {
    return isset($_SESSION['role']) && $_SESSION['role'] === 'mahasiswa';
}

function isAdmin() {
    return isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
}

function isPetugas() {
    return isset($_SESSION['role']) && in_array($_SESSION['role'], ['admin', 'petugas']);
}

function formatRupiah($angka) {
    return 'Rp ' . number_format($angka, 0, ',', '.');
}

function formatTanggal($tanggal) {
    if (!$tanggal) return '-';
    $bulan = ['','Januari','Februari','Maret','April','Mei','Juni',
              'Juli','Agustus','September','Oktober','November','Desember'];
    $t = explode('-', $tanggal);
    return $t[2] . ' ' . $bulan[(int)$t[1]] . ' ' . $t[0];
}

function hitungDenda($tanggal_jatuh_tempo) {
    $jatuh_tempo = new DateTime($tanggal_jatuh_tempo);
    $sekarang    = new DateTime(date('Y-m-d'));
    $selisih     = $sekarang->diff($jatuh_tempo);
    if ($sekarang > $jatuh_tempo) {
        return $selisih->days * 1000;
    }
    return 0;
}

function getBadgeStatus($status) {
    $badges = [
        'menunggu'     => '<span class="badge bg-warning text-dark">⏳ Menunggu</span>',
        'disetujui'    => '<span class="badge bg-success">✅ Disetujui</span>',
        'ditolak'      => '<span class="badge bg-danger">❌ Ditolak</span>',
        'dikembalikan' => '<span class="badge bg-info text-dark">📦 Dikembalikan</span>',
        'aktif'        => '<span class="badge bg-success">✅ Aktif</span>',
        'nonaktif'     => '<span class="badge bg-secondary">🚫 Nonaktif</span>',
        'selesai'      => '<span class="badge bg-info">✔ Selesai</span>',
        'dibatalkan'   => '<span class="badge bg-danger">✖ Dibatalkan</span>',
    ];
    return $badges[$status] ?? '<span class="badge bg-secondary">' . $status . '</span>';
}
