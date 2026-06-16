<?php
session_start();
require_once '../koneksi.php';
$page_title = 'Wishlist Saya';

$id_mhs = $_SESSION['user_id'];

// ─── PROSES HAPUS WISHLIST ───
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi    = $_POST['aksi'] ?? '';
    $id_buku = (int)($_POST['id_buku'] ?? 0);

    if ($aksi === 'hapus' && $id_buku) {
        $stmt = mysqli_prepare($koneksi,
            "DELETE FROM wishlist WHERE id_mahasiswa=? AND id_buku=?");
        mysqli_stmt_bind_param($stmt, 'ii', $id_mhs, $id_buku);
        mysqli_stmt_execute($stmt);
        $_SESSION['flash_success'] = 'Buku dihapus dari wishlist.';
        redirect('wishlist.php');
    }

    // ─── Ajukan Peminjaman dari Wishlist ───
    if ($aksi === 'ajukan' && $id_buku) {
        // Cek stok
        $buku = mysqli_fetch_assoc(mysqli_query($koneksi,
            "SELECT stok_tersedia FROM buku WHERE id_buku=$id_buku"));

        if (!$buku || $buku['stok_tersedia'] < 1) {
            $_SESSION['flash_error'] = 'Stok buku sedang habis!';
            redirect('wishlist.php');
        }

        // Cek pengajuan aktif untuk buku ini
        $cek = mysqli_fetch_assoc(mysqli_query($koneksi,
            "SELECT p.id_peminjaman FROM peminjaman p
             JOIN detail_peminjaman dp ON p.id_peminjaman=dp.id_peminjaman
             WHERE p.id_mahasiswa=$id_mhs AND dp.id_buku=$id_buku
             AND p.status IN ('menunggu','disetujui') LIMIT 1"));

        if ($cek) {
            $_SESSION['flash_error'] = 'Kamu sudah memiliki pengajuan aktif untuk buku ini!';
            redirect('wishlist.php');
        }

        // Buat peminjaman
        $tgl   = date('Y-m-d');
        $stmt  = mysqli_prepare($koneksi,
            "INSERT INTO peminjaman (id_mahasiswa, tanggal_pengajuan, status) VALUES (?, ?, 'menunggu')");
        mysqli_stmt_bind_param($stmt, 'is', $id_mhs, $tgl);
        mysqli_stmt_execute($stmt);
        $id_pinjam = mysqli_insert_id($koneksi);

        $stmt2 = mysqli_prepare($koneksi,
            "INSERT INTO detail_peminjaman (id_peminjaman, id_buku, jumlah) VALUES (?, ?, 1)");
        mysqli_stmt_bind_param($stmt2, 'ii', $id_pinjam, $id_buku);
        mysqli_stmt_execute($stmt2);

        $_SESSION['flash_success'] = 'Pengajuan peminjaman berhasil dikirim! Tunggu konfirmasi petugas.';
        redirect('peminjaman.php');
    }
}

// ─── Ambil Data Wishlist ───
$q_wishlist = mysqli_query($koneksi, "
    SELECT w.*, b.judul, b.penulis, b.penerbit, b.tahun_terbit,
           b.stok_tersedia, b.cover, k.nama_kategori,
           (SELECT COUNT(*) FROM peminjaman p
            JOIN detail_peminjaman dp ON p.id_peminjaman=dp.id_peminjaman
            WHERE p.id_mahasiswa=$id_mhs AND dp.id_buku=b.id_buku
            AND p.status IN ('menunggu','disetujui')) as sudah_diajukan
    FROM wishlist w
    JOIN buku b ON w.id_buku = b.id_buku
    LEFT JOIN kategori k ON b.id_kategori = k.id_kategori
    WHERE w.id_mahasiswa = $id_mhs
    ORDER BY w.created_at DESC
");

$total_wishlist = mysqli_num_rows($q_wishlist);
$rows = [];
while ($r = mysqli_fetch_assoc($q_wishlist)) $rows[] = $r;

require_once '../includes/header_mahasiswa.php';
?>

<!-- ─── PAGE HEADER ─── -->
<div class="page-header">
    <div>
        <div class="page-header-title">
            <i class="fas fa-heart me-2" style="color:#f06292;"></i>Wishlist Saya
        </div>
        <div class="page-header-sub"><?= $total_wishlist ?> buku dalam wishlist</div>
    </div>
    <a href="katalog.php" class="btn-gold" style="padding:9px 18px;font-size:13px;">
        <i class="fas fa-plus"></i> Tambah Buku
    </a>
</div>

<?php if (empty($rows)): ?>
<!-- ─── EMPTY STATE ─── -->
<div class="card-dark">
    <div class="card-body-dark" style="text-align:center;padding:80px 20px;">
        <div style="font-size:64px;margin-bottom:20px;opacity:0.4;">💔</div>
        <h4 style="color:var(--text-muted);font-weight:600;margin-bottom:8px;">Wishlist masih kosong</h4>
        <p style="color:var(--text-muted);font-size:14px;margin-bottom:24px;">
            Temukan buku yang kamu suka dan tambahkan ke wishlist
        </p>
        <a href="katalog.php" class="btn-gold">
            <i class="fas fa-search me-2"></i>Jelajahi Katalog
        </a>
    </div>
</div>

<?php else: ?>

<!-- ─── SUMMARY BAR ─── -->
<div style="display:flex;gap:12px;margin-bottom:20px;flex-wrap:wrap;">
    <?php
    $tersedia  = count(array_filter($rows, fn($r) => $r['stok_tersedia'] > 0));
    $habis     = $total_wishlist - $tersedia;
    $bs_ajukan = count(array_filter($rows, fn($r) => $r['stok_tersedia'] > 0 && !$r['sudah_diajukan']));
    ?>
    <div style="background:var(--dark1);border:1px solid var(--border);border-radius:10px;padding:10px 16px;display:flex;align-items:center;gap:8px;">
        <i class="fas fa-heart" style="color:#f06292;"></i>
        <span style="font-size:13px;color:var(--text-muted);">Total:</span>
        <span style="font-weight:700;color:var(--text-main);"><?= $total_wishlist ?></span>
    </div>
    <div style="background:var(--dark1);border:1px solid rgba(170,221,85,0.3);border-radius:10px;padding:10px 16px;display:flex;align-items:center;gap:8px;">
        <i class="fas fa-check-circle" style="color:#aadd55;"></i>
        <span style="font-size:13px;color:var(--text-muted);">Tersedia:</span>
        <span style="font-weight:700;color:#aadd55;"><?= $tersedia ?></span>
    </div>
    <?php if ($habis > 0): ?>
    <div style="background:var(--dark1);border:1px solid rgba(255,136,85,0.3);border-radius:10px;padding:10px 16px;display:flex;align-items:center;gap:8px;">
        <i class="fas fa-times-circle" style="color:#ff8855;"></i>
        <span style="font-size:13px;color:var(--text-muted);">Habis:</span>
        <span style="font-weight:700;color:#ff8855;"><?= $habis ?></span>
    </div>
    <?php endif; ?>
</div>

<!-- ─── DAFTAR WISHLIST ─── -->
<div class="row g-3">
    <?php foreach ($rows as $r): ?>
    <div class="col-sm-6 col-lg-4">
        <div class="card-dark h-100" style="transition:all 0.25s;"
             onmouseover="this.style.transform='translateY(-3px)';this.style.borderColor='var(--gold-dark)'"
             onmouseout="this.style.transform='';this.style.borderColor=''">
            <div class="card-body-dark" style="padding:0;">

                <!-- Cover + Badge Stok -->
                <div style="position:relative;">
                    <?php if ($r['cover'] && $r['cover'] !== 'default.jpg'): ?>
                    <img src="../uploads/cover/<?= $r['cover'] ?>"
                         onerror="this.style.display='none';this.nextElementSibling.style.display='flex'"
                         style="width:100%;height:180px;object-fit:cover;border-radius:14px 14px 0 0;">
                    <div style="display:none;width:100%;height:180px;background:var(--dark2);border-radius:14px 14px 0 0;align-items:center;justify-content:center;font-size:52px;">📖</div>
                    <?php else: ?>
                    <div style="width:100%;height:180px;background:linear-gradient(135deg,var(--dark2),var(--dark1));border-radius:14px 14px 0 0;display:flex;align-items:center;justify-content:center;font-size:52px;">📖</div>
                    <?php endif; ?>

                    <!-- Badge Stok -->
                    <div style="position:absolute;top:10px;right:10px;">
                        <?php if ($r['stok_tersedia'] > 0): ?>
                        <span style="background:rgba(13,21,0,0.85);color:#aadd55;border:1px solid rgba(170,221,85,0.4);padding:3px 10px;border-radius:20px;font-size:11px;font-weight:600;backdrop-filter:blur(4px);">
                            ✓ Tersedia (<?= $r['stok_tersedia'] ?>)
                        </span>
                        <?php else: ?>
                        <span style="background:rgba(26,5,0,0.85);color:#ff8855;border:1px solid rgba(255,136,85,0.4);padding:3px 10px;border-radius:20px;font-size:11px;font-weight:600;backdrop-filter:blur(4px);">
                            ✗ Stok Habis
                        </span>
                        <?php endif; ?>
                    </div>

                    <!-- Tombol Hapus Wishlist -->
                    <button onclick="hapusWishlist(<?= $r['id_buku'] ?>, '<?= addslashes($r['judul']) ?>')"
                        style="position:absolute;top:10px;left:10px;width:30px;height:30px;border-radius:50%;background:rgba(26,5,5,0.85);border:1px solid rgba(198,40,40,0.4);color:#ff8855;font-size:13px;display:flex;align-items:center;justify-content:center;cursor:pointer;backdrop-filter:blur(4px);"
                        title="Hapus dari wishlist">
                        <i class="fas fa-heart-broken"></i>
                    </button>
                </div>

                <!-- Info Buku -->
                <div style="padding:14px 16px;">
                    <?php if ($r['nama_kategori']): ?>
                    <div style="font-size:10px;font-weight:700;color:var(--gold-dark);text-transform:uppercase;letter-spacing:0.5px;margin-bottom:6px;">
                        <?= clean($r['nama_kategori']) ?>
                    </div>
                    <?php endif; ?>
                    <div style="font-size:14px;font-weight:700;color:var(--text-main);margin-bottom:4px;
                                display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden;line-height:1.4;">
                        <?= clean($r['judul']) ?>
                    </div>
                    <div style="font-size:12px;color:var(--text-muted);margin-bottom:10px;">
                        <i class="fas fa-user-edit" style="font-size:11px;margin-right:4px;"></i>
                        <?= clean($r['penulis']) ?>
                        <?php if ($r['tahun_terbit']): ?>
                        <span style="margin-left:6px;"> · <?= $r['tahun_terbit'] ?></span>
                        <?php endif; ?>
                    </div>

                    <!-- Tombol Aksi -->
                    <div style="display:flex;gap:8px;">
                        <a href="detail_buku.php?id=<?= $r['id_buku'] ?>"
                           class="btn-dark-sm" style="flex:1;justify-content:center;padding:8px;font-size:12px;">
                            <i class="fas fa-eye"></i> Detail
                        </a>

                        <?php if ($r['sudah_diajukan']): ?>
                        <div style="flex:1;display:flex;align-items:center;justify-content:center;background:rgba(201,168,76,0.08);border:1px solid rgba(201,168,76,0.2);border-radius:8px;padding:8px;font-size:11px;color:var(--gold-dark);">
                            <i class="fas fa-clock me-1"></i>Diproses
                        </div>

                        <?php elseif ($r['stok_tersedia'] > 0): ?>
                        <form method="POST" style="flex:1;">
                            <input type="hidden" name="aksi" value="ajukan">
                            <input type="hidden" name="id_buku" value="<?= $r['id_buku'] ?>">
                            <button type="submit" class="btn-gold"
                                style="width:100%;justify-content:center;padding:8px;font-size:12px;">
                                <i class="fas fa-paper-plane"></i> Pinjam
                            </button>
                        </form>

                        <?php else: ?>
                        <button disabled
                            style="flex:1;padding:8px;border-radius:8px;border:1px solid var(--border);background:transparent;color:var(--text-muted);font-size:12px;cursor:not-allowed;">
                            <i class="fas fa-times"></i> Habis
                        </button>
                        <?php endif; ?>
                    </div>
                </div>

            </div>
        </div>
    </div>
    <?php endforeach; ?>
</div>

<!-- ─── BULK ACTION ─── -->
<?php if ($bs_ajukan > 0): ?>
<div style="margin-top:24px;background:linear-gradient(135deg,var(--dark1),var(--black2));border:1px solid rgba(201,168,76,0.2);border-radius:16px;padding:20px 24px;display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:12px;">
    <div>
        <div style="font-size:14px;font-weight:700;color:var(--gold);">
            <i class="fas fa-lightbulb me-2"></i><?= $bs_ajukan ?> buku tersedia untuk dipinjam
        </div>
        <div style="font-size:12px;color:var(--text-muted);margin-top:2px;">
            Klik tombol "Pinjam" pada buku yang ingin kamu ajukan peminjaman
        </div>
    </div>
    <a href="katalog.php" class="btn-gold-outline" style="padding:9px 18px;font-size:13px;">
        <i class="fas fa-search me-1"></i>Cari Buku Lain
    </a>
</div>
<?php endif; ?>

<?php endif; ?>

<!-- Form Hapus -->
<form method="POST" id="formHapus">
    <input type="hidden" name="aksi" value="hapus">
    <input type="hidden" name="id_buku" id="hapus_id_buku">
</form>

<script>
function hapusWishlist(idBuku, judul) {
    Swal.fire({
        title: 'Hapus dari Wishlist?',
        html: `<strong>"${judul}"</strong> akan dihapus dari wishlist kamu.`,
        icon: 'question',
        showCancelButton: true,
        confirmButtonText: '<i class="fas fa-heart-broken me-1"></i>Hapus',
        cancelButtonText: 'Batal',
        background: '#141200',
        color: '#f0c040',
        confirmButtonColor: '#c62828',
        cancelButtonColor: '#333'
    }).then(result => {
        if (result.isConfirmed) {
            document.getElementById('hapus_id_buku').value = idBuku;
            document.getElementById('formHapus').submit();
        }
    });
}
</script>

<?php require_once '../includes/footer_mhs.php'; ?>
