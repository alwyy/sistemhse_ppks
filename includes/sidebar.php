<?php
$current_page = basename($_SERVER['PHP_SELF']);
$role = $_SESSION['role'] ?? 'karyawan';

// Emergency Contact Configuration
$emergency_phone = '62895414553396';
$emergency_whatsapp = '62895414553396';
$user_division = $_SESSION['division_name'] ?? 'Kantor Pusat';
$whatsapp_message = urlencode("DARURAT HSE\n\nPelapor: " . ($_SESSION['full_name'] ?? 'Staf') . "\nUnit: $user_division\nWaktu: " . date('d/m/Y H:i') . "\n\nTerjadi keadaan darurat. Mohon segera ditindaklanjuti.");
?>
<!-- Mobile Header -->
<div class="mobile-header">
    <div style="display: flex; align-items: center; gap: 0.75rem;">
        <img src="../assets/img/logo.png" alt="Logo" style="height: 32px;" onerror="this.style.display='none'">
        <span style="font-weight: 700; color: var(--primary-color);">HSE PPKS</span>
    </div>
    <button class="menu-toggle" id="menuToggle">
        <i class="fas fa-bars"></i>
    </button>
</div>

<!-- Sidebar Overlay -->
<div class="sidebar-overlay" id="sidebarOverlay"></div>

<aside class="sidebar" id="sidebar">
    <!-- Logo Section -->
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem;">
        <a href="dashboard.php" class="sidebar-logo" style="margin-bottom: 0;">
            <img src="../assets/img/logo.png" alt="HSE Logo" style="height: 40px; width: auto;" onerror="this.style.display='none'">
            <span style="font-weight: 700; font-size: 1.25rem;">HSE PPKS</span>
        </a>
        <button class="menu-toggle" id="closeSidebar" style="display: none;">
            <i class="fas fa-times"></i>
        </button>
    </div>
    
    <!-- Emergency Contact Header -->
    <div class="emergency-contact-header" style="background: linear-gradient(135deg, #DC2626 0%, #991B1B 100%); border-radius: var(--radius-md); padding: 0.75rem; margin-bottom: 1.5rem; color: white;">
        <div style="display: flex; align-items: center; gap: 0.5rem; margin-bottom: 0.5rem;">
            <i class="fas fa-bell" style="animation: shake 0.5s infinite;"></i>
            <span style="font-weight: 600; font-size: 0.8rem;">LAYANAN DARURAT</span>
        </div>
        <div style="display: flex; gap: 0.5rem;">
            <a href="tel:<?= $emergency_phone ?>" 
               onclick="logEmergencyAction('phone_call')" 
               class="emergency-btn" 
               style="flex: 1; display: flex; align-items: center; justify-content: center; gap: 0.25rem; background: white; color: #DC2626; padding: 0.5rem; border-radius: var(--radius-sm); text-decoration: none; font-size: 0.75rem; font-weight: 600;">
                <i class="fas fa-phone-alt"></i> Telepon
            </a>
            <a href="https://wa.me/<?= $emergency_whatsapp ?>?text=<?= $whatsapp_message ?>" 
               target="_blank"
               onclick="logEmergencyAction('whatsapp')" 
               class="emergency-btn" 
               style="flex: 1; display: flex; align-items: center; justify-content: center; gap: 0.25rem; background: #25D366; color: white; padding: 0.5rem; border-radius: var(--radius-sm); text-decoration: none; font-size: 0.75rem; font-weight: 600;">
                <i class="fab fa-whatsapp"></i> WhatsApp
            </a>
        </div>
    </div>
    
    <!-- User Profile Section -->
    <div style="margin-bottom: 1.5rem; display: flex; align-items: center; gap: 1rem; padding: 0.75rem; background: rgba(46, 125, 50, 0.05); border-radius: var(--radius-md);">
        <?php if (!empty($_SESSION['profile_photo'])): ?>
            <img src="../<?= htmlspecialchars($_SESSION['profile_photo']) ?>" style="width: 48px; height: 48px; border-radius: 50%; object-fit: cover; border: 2px solid white; box-shadow: var(--shadow-sm);">
        <?php else: ?>
            <div style="width: 48px; height: 48px; border-radius: 50%; background: linear-gradient(135deg, var(--primary-color) 0%, var(--primary-light) 100%); color: white; display: flex; align-items: center; justify-content: center; font-weight: bold; font-size: 1.25rem; border: 2px solid white; box-shadow: var(--shadow-sm);">
                <?= strtoupper(substr($_SESSION['full_name'] ?? 'U', 0, 1)) ?>
            </div>
        <?php endif; ?>
        <div style="overflow: hidden; flex: 1;">
            <div style="font-weight: 600; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; font-size: 0.9rem;"><?= htmlspecialchars($_SESSION['full_name'] ?? 'User') ?></div>
            <div style="font-size: 0.75rem; color: var(--text-muted); text-transform: capitalize;">
                <?= str_replace('_', ' ', $role) ?>
            </div>
        </div>
    </div>

    <ul class="nav-menu">
        <li class="nav-item">
            <a href="dashboard.php" class="<?= $current_page == 'dashboard.php' ? 'active' : '' ?>">
                <i class="fas fa-home"></i> Dashboard
            </a>
        </li>
        
        <!-- All users can report -->
        <li class="nav-item">
            <a href="report.php" class="<?= $current_page == 'report.php' && !isset($_GET['emergency']) ? 'active' : '' ?>">
                <i class="fas fa-plus-circle"></i> Buat Laporan
            </a>
        </li>
        
        <!-- Emergency Report Button -->
        <li class="nav-item">
            <a href="report.php?emergency=1" style="background: linear-gradient(135deg, #FEE2E2 0%, #FECACA 100%); color: #DC2626; <?= isset($_GET['emergency']) ? 'border-left: 3px solid #DC2626;' : '' ?>">
                <i class="fas fa-exclamation-triangle"></i> Laporan Darurat
            </a>
        </li>

        <?php if ($role === 'karyawan'): ?>
            <li class="nav-item">
                <a href="monitor.php?mode=my" class="<?= $current_page == 'monitor.php' ? 'active' : '' ?>">
                    <i class="fas fa-history"></i> Riwayat Laporan
                </a>
            </li>
        <?php endif; ?>

        <?php if ($role === 'admin_hse' || $role === 'kepala_bagian' || $role === 'manajemen'): ?>
            <li class="nav-item">
                <a href="monitor.php" class="<?= $current_page == 'monitor.php' ? 'active' : '' ?>">
                    <i class="fas fa-list"></i> Monitoring
                </a>
            </li>
        <?php endif; ?>

        <?php if ($role === 'manajemen' || $role === 'admin_hse'): ?>
            <li class="nav-item">
                <a href="rekap.php" class="<?= $current_page == 'rekap.php' ? 'active' : '' ?>">
                    <i class="fas fa-chart-bar"></i> Rekap & Statistik
                </a>
            </li>
        <?php endif; ?>

        <?php if ($role === 'admin_hse'): ?>
            <li class="nav-item">
                <a href="admin_users.php" class="<?= $current_page == 'admin_users.php' ? 'active' : '' ?>">
                    <i class="fas fa-users-cog"></i> Kelola User
                </a>
            </li>
            <li class="nav-item">
                <a href="logs.php" class="<?= $current_page == 'logs.php' ? 'active' : '' ?>">
                    <i class="fas fa-shield-alt"></i> Audit Logs
                </a>
            </li>
            <li class="nav-item">
                <a href="admin_divisions.php" class="<?= $current_page == 'admin_divisions.php' ? 'active' : '' ?>">
                    <i class="fas fa-building"></i> Data Divisi
                </a>
            </li>
        <?php endif; ?>

        <li class="nav-item" style="margin-top: auto; padding-top: 1rem; border-top: 1px solid #E5E7EB;">
            <a href="profile.php" class="<?= $current_page == 'profile.php' ? 'active' : '' ?>">
                <i class="fas fa-user-cog"></i> Profil Saya
            </a>
        </li>
        
        <li class="nav-item">
            <a href="../actions/logout.php" style="color: var(--danger-color);">
                <i class="fas fa-sign-out-alt"></i> Keluar
            </a>
        </li>
    </ul>
</aside>

<script>
function logEmergencyAction(type) {
    fetch('../actions/log_emergency.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: 'action_type=' + type
    }).catch(err => console.log('Log error:', err));
}

document.addEventListener('DOMContentLoaded', function() {
    const menuToggle = document.getElementById('menuToggle');
    const closeSidebar = document.getElementById('closeSidebar');
    const sidebar = document.getElementById('sidebar');
    const overlay = document.getElementById('sidebarOverlay');

    function toggleSidebar() {
        sidebar.classList.toggle('active');
        overlay.classList.toggle('active');
        document.body.style.overflow = sidebar.classList.contains('active') ? 'hidden' : '';
    }

    if (menuToggle) menuToggle.addEventListener('click', toggleSidebar);
    if (closeSidebar) closeSidebar.addEventListener('click', toggleSidebar);
    if (overlay) overlay.addEventListener('click', toggleSidebar);

    // Close sidebar on link click (mobile)
    const navLinks = sidebar.querySelectorAll('.nav-item a');
    navLinks.forEach(link => {
        link.addEventListener('click', () => {
            if (window.innerWidth <= 1024) {
                toggleSidebar();
            }
        });
    });
});

function toggleUserDropdown() {
    const dropdown = document.getElementById('userDropdownContent');
    if (dropdown) {
        dropdown.style.display = dropdown.style.display === 'none' ? 'block' : 'none';
    }
}

window.addEventListener('click', function(e) {
    const dropdown = document.getElementById('userDropdownContent');
    const dropdownButton = document.querySelector('.user-dropdown button');
    if (dropdown && dropdown.style.display === 'block') {
        if (!dropdown.contains(e.target) && !dropdownButton.contains(e.target)) {
            dropdown.style.display = 'none';
        }
    }
});
</script>

<style>
@media (max-width: 1024px) {
    #closeSidebar {
        display: flex !important;
    }
}
</style>
