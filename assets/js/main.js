// =====================================================
// main.js — SIP Kampus
// =====================================================

// ─── Sidebar Mobile ───
function openSidebar() {
    document.getElementById('sidebar')?.classList.add('show');
    document.getElementById('sidebarOverlay')?.classList.add('show');
}
function closeSidebar() {
    document.getElementById('sidebar')?.classList.remove('show');
    document.getElementById('sidebarOverlay')?.classList.remove('show');
}

// ─── SweetAlert theme helper ───
const swalDark = {
    background: '#141200',
    color: '#f0c040',
    confirmButtonColor: '#c9a84c',
};

// ─── Auto-hide alerts ───
document.addEventListener('DOMContentLoaded', function () {
    setTimeout(() => {
        document.querySelectorAll('.auto-hide').forEach(el => {
            el.style.transition = 'opacity 0.5s';
            el.style.opacity = '0';
            setTimeout(() => el.remove(), 500);
        });
    }, 3000);
});
