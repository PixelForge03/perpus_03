<?php
// mahasiswa/ajax_wishlist.php
session_start();
require_once '../koneksi.php';
header('Content-Type: application/json');

if (!isLoggedIn() || !isMahasiswa()) {
    echo json_encode(['status'=>'error']);
    exit;
}

$id_mhs  = $_SESSION['user_id'];
$id_buku = (int)($_POST['id_buku'] ?? 0);

if (!$id_buku) { echo json_encode(['status'=>'error']); exit; }

$cek = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT id_wishlist FROM wishlist WHERE id_mahasiswa=$id_mhs AND id_buku=$id_buku"));

if ($cek) {
    mysqli_query($koneksi, "DELETE FROM wishlist WHERE id_mahasiswa=$id_mhs AND id_buku=$id_buku");
    echo json_encode(['status'=>'removed']);
} else {
    $stmt = mysqli_prepare($koneksi, "INSERT INTO wishlist (id_mahasiswa,id_buku) VALUES (?,?)");
    mysqli_stmt_bind_param($stmt, 'ii', $id_mhs, $id_buku);
    mysqli_stmt_execute($stmt);
    echo json_encode(['status'=>'added']);
}
