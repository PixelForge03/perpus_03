<?php
session_start();
require_once '../koneksi.php';
$page_title = 'Katalog Buku';

$id_mhs    = $_SESSION['user_id'];
$search    = clean($_GET['search'] ?? '');
$kategori  = (int)($_GET['kategori'] ?? 0);
$page      = max(1, (int)($_GET['page'] ?? 1));
$limit     = 12; $offset = ($page-1)*$limit;

$where = "WHERE 1=1";
if ($search)   $where .= " AND (b.judul LIKE '%$search%' OR b.penulis LIKE '%$search%')";
if ($kategori) $where .= " AND b.id_kategori=$kategori";

$total = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(*) as t FROM buku b $where"))['t'];
$total_page = ceil($total/$limit);

$q_buku = mysqli_query($koneksi, "
    SELECT b.*, k.nama_kategori,
           (SELECT COUNT(*) FROM wishlist WHERE id_mahasiswa=$id_mhs AND id_buku=b.id_buku) as in_wishlist
    FROM buku b LEFT JOIN kategori k ON b.id_kategori=k.id_kategori
    $where ORDER BY b.created_at DESC LIMIT $limit OFFSET $offset
");

$q_kategori = mysqli_query($koneksi, "SELECT * FROM kategori ORDER BY nama_kategori");

require_once '../includes/header_mahasiswa.php';
?>

<div class="page-header">
    <div>
        <div class="page-header-title"><i class="fas fa-book me-2"></i>Katalog Buku</div>
        <div class="page-header-sub">Temukan dan pinjam buku yang kamu butuhkan</div>
    </div>
</div>

<!-- Search -->
<div class="card-dark mb-4">
    <div class="card-body-dark">
        <form method="GET">
            <div class="search-dark mb-3">
                <input type="text" name="search" value="<?= $search ?>" placeholder="Cari judul atau penulis...">
                <?php if ($kategori): ?>
                    <input type="hidden" name="kategori" value="<?= $kategori ?>">
                <?php endif; ?>
                <button type="submit"><i class="fas fa-search me-1"></i> Cari</button>
            </div>
        </form>
        <!-- Filter Kategori -->
        <div class="filter-chips">
            <a href="katalog.php" class="chip <?= !$kategori?'active':'' ?>">Semua</a>
            <?php while ($k = mysqli_fetch_assoc($q_kategori)): ?>
            <a href="?kategori=<?= $k['id_kategori'] ?>&search=<?= $search ?>" class="chip <?= $kategori==$k['id_kategori']?'active':'' ?>">
                <?= clean($k['nama_kategori']) ?>
            </a>
            <?php endwhile; ?>
        </div>
    </div>
</div>

<!-- Info hasil -->
<div style="font-size:13px;color:var(--text-muted);margin-bottom:16px;">
    Menampilkan <strong style="color:var(--gold)"><?= $total ?></strong> buku
    <?= $search ? "untuk pencarian \"<em>$search</em>\"" : '' ?>
    <?= $kategori ? "dalam kategori ini" : '' ?>
</div>

<!-- Grid Buku -->
<div class="row g-3">
    <?php if (mysqli_num_rows($q_buku) === 0): ?>
    <div class="col-12">
        <div style="text-align:center;padding:60px;color:var(--text-muted);">
            <i class="fas fa-search" style="font-size:48px;margin-bottom:16px;opacity:0.3;"></i>
            <h5 style="color:var(--text-muted);">Buku tidak ditemukan</h5>
            <p>Coba kata kunci yang berbeda</p>
            <a href="katalog.php" class="btn-gold-outline">Reset Pencarian</a>
        </div>
    </div>
    <?php endif; ?>

    <?php while ($b = mysqli_fetch_assoc($q_buku)): ?>
    <div class="col-6 col-md-4 col-lg-3">
        <div class="book-card">
            <!-- Cover -->
            <?php if ($b['cover'] && $b['cover'] !== 'default.jpg'): ?>
            <img src="../uploads/cover/<?= $b['cover'] ?>" class="book-cover"
                 onerror="this.style.display='none';this.nextElementSibling.style.display='flex'">
            <div class="book-cover-placeholder" style="display:none;">📖</div>
            <?php else: ?>
            <div class="book-cover-placeholder">📖</div>
            <?php endif; ?>

            <div class="book-info">
                <div class="book-title"><?= clean($b['judul']) ?></div>
                <div class="book-author"><i class="fas fa-user-edit" style="font-size:11px;"></i> <?= clean($b['penulis']) ?></div>
                <?php if ($b['nama_kategori']): ?>
                <span class="book-category"><?= clean($b['nama_kategori']) ?></span>
                <?php endif; ?>
                <div class="book-stok">
                    <?php if ($b['stok_tersedia'] > 0): ?>
                    <span style="color:#aadd55;"><i class="fas fa-check-circle"></i> Tersedia (<?= $b['stok_tersedia'] ?>)</span>
                    <?php else: ?>
                    <span style="color:#ff8855;"><i class="fas fa-times-circle"></i> Stok Habis</span>
                    <?php endif; ?>
                </div>
            </div>

            <div class="book-actions">
                <a href="detail_buku.php?id=<?= $b['id_buku'] ?>" class="btn-gold-outline" style="flex:1;justify-content:center;padding:7px;font-size:12px;">
                    <i class="fas fa-eye"></i> Detail
                </a>
                <button class="btn-wishlist <?= $b['in_wishlist']?'active':'' ?>"
                    onclick="toggleWishlist(<?= $b['id_buku'] ?>, this)"
                    title="<?= $b['in_wishlist']?'Hapus dari':'Tambah ke' ?> wishlist">
                    <i class="fas fa-heart"></i>
                </button>
            </div>
        </div>
    </div>
    <?php endwhile; ?>
</div>

<!-- Pagination -->
<?php if ($total_page > 1): ?>
<div class="pagination-dark mt-4">
    <?php for ($i=1;$i<=$total_page;$i++): ?>
    <a href="?page=<?=$i?>&search=<?=$search?>&kategori=<?=$kategori?>" class="<?=$i==$page?'active':''?>"><?=$i?></a>
    <?php endfor; ?>
</div>
<?php endif; ?>

<script>
function toggleWishlist(idBuku, btn) {
    fetch('ajax_wishlist.php', {
        method: 'POST',
        headers: {'Content-Type':'application/x-www-form-urlencoded'},
        body: 'id_buku=' + idBuku
    })
    .then(r => r.json())
    .then(data => {
        if (data.status === 'added') {
            btn.classList.add('active');
            Swal.fire({icon:'success',title:'Ditambahkan!',text:'Buku masuk wishlist.',timer:1500,showConfirmButton:false,background:'#141200',color:'#f0c040',iconColor:'#aadd55'});
        } else {
            btn.classList.remove('active');
            Swal.fire({icon:'info',title:'Dihapus',text:'Buku dihapus dari wishlist.',timer:1500,showConfirmButton:false,background:'#141200',color:'#f0c040'});
        }
    });
}
</script>

<?php require_once '../includes/footer_mhs.php'; ?>
