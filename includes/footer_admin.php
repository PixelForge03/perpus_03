    </div><!-- end page-content -->
</div><!-- end main-wrapper -->

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.datatables.net/1.13.4/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.4/js/dataTables.bootstrap5.min.js"></script>
<script src="../assets/js/main.js"></script>
<script>
// ─── Sidebar Mobile ───
function openSidebar() {
    document.getElementById('sidebar').classList.add('show');
    document.getElementById('sidebarOverlay').classList.add('show');
}
function closeSidebar() {
    document.getElementById('sidebar').classList.remove('show');
    document.getElementById('sidebarOverlay').classList.remove('show');
}

// ─── DataTables ───
$(document).ready(function () {
    if ($('.datatable').length) {
        $('.datatable').DataTable({
            language: {
                url: 'https://cdn.datatables.net/plug-ins/1.13.4/i18n/id.json'
            },
            responsive: true,
            pageLength: 10,
        });
    }
});

// ─── SweetAlert Flash ───
<?php if (isset($_SESSION['flash_success'])): ?>
Swal.fire({ icon: 'success', title: 'Berhasil!', text: '<?= $_SESSION['flash_success'] ?>', timer: 2500, showConfirmButton: false, background: '#141200', color: '#f0c040', iconColor: '#aadd55' });
<?php unset($_SESSION['flash_success']); ?>
<?php endif; ?>

<?php if (isset($_SESSION['flash_error'])): ?>
Swal.fire({ icon: 'error', title: 'Gagal!', text: '<?= $_SESSION['flash_error'] ?>', background: '#141200', color: '#f0c040', confirmButtonColor: '#c9a84c' });
<?php unset($_SESSION['flash_error']); ?>
<?php endif; ?>
</script>
</body>
</html>
