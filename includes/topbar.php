<?php
$current_date = date('d F Y');
?>
<div class="user-dropdown" style="position: relative;">
    <button onclick="toggleUserDropdown()" style="display: flex; align-items: center; gap: 0.75rem; background: white; border: 1px solid #E5E7EB; padding: 0.5rem 1rem; border-radius: 20px; cursor: pointer; font-size: 0.875rem; box-shadow: var(--shadow-sm);">
        <i class="fas fa-calendar-alt" style="color: var(--text-muted);"></i>
        <span style="color: var(--text-muted);"><?= $current_date ?></span>
        <?php if (!empty($_SESSION['profile_photo'])): ?>
            <img src="../<?= htmlspecialchars($_SESSION['profile_photo']) ?>" style="width: 32px; height: 32px; border-radius: 50%; object-fit: cover; margin-left: 0.5rem;">
        <?php else: ?>
            <div style="width: 32px; height: 32px; border-radius: 50%; background: linear-gradient(135deg, var(--primary-color) 0%, var(--primary-light) 100%); color: white; display: flex; align-items: center; justify-content: center; font-weight: bold; font-size: 0.8rem; margin-left: 0.5rem;">
                <?= strtoupper(substr($_SESSION['full_name'] ?? 'U', 0, 1)) ?>
            </div>
        <?php endif; ?>
        <i class="fas fa-chevron-down" style="color: var(--text-muted); font-size: 0.75rem;"></i>
    </button>
    
    <div id="userDropdownContent" class="dropdown-content" style="display: none;">
        <a href="profile.php" style="display: flex; align-items: center; gap: 0.75rem; padding: 0.75rem; border-radius: var(--radius-sm); text-decoration: none; color: var(--text-color); transition: background 0.2s;">
            <i class="fas fa-user-cog"></i> Profil Saya
        </a>
        <hr style="border: none; border-top: 1px solid #E5E7EB; margin: 0.5rem 0;">
        <a href="../actions/logout.php" style="display: flex; align-items: center; gap: 0.75rem; padding: 0.75rem; border-radius: var(--radius-sm); text-decoration: none; color: var(--danger-color); transition: background 0.2s;">
            <i class="fas fa-sign-out-alt"></i> Keluar
        </a>
    </div>
</div>
