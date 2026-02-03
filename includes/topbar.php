<div style="display: flex; align-items: center; gap: 1rem; flex-shrink: 0; margin-left: auto;">
   <span style="font-size: 0.9rem; background: white; padding: 0.5rem 1rem; border-radius: 20px; box-shadow: var(--shadow-sm); display: inline-flex; align-items: center; gap: 0.5rem;">
       <i class="far fa-calendar-alt"></i> <?= date('d F Y') ?>
   </span>
   
   <!-- Profile Dropdown -->
   <div class="user-dropdown" style="position: relative;">
        <button onclick="toggleUserDropdown()" style="background: white; border: none; padding: 0.4rem 0.8rem; border-radius: 30px; box-shadow: var(--shadow-sm); display: flex; align-items: center; gap: 0.75rem; cursor: pointer; transition: all 0.2s;">
            <?php if (!empty($_SESSION['profile_photo'])): ?>
                <img src="../<?= htmlspecialchars($_SESSION['profile_photo']) ?>" style="width: 32px; height: 32px; border-radius: 50%; object-fit: cover; border: 2px solid var(--primary-light);">
            <?php else: ?>
                <div style="width: 32px; height: 32px; border-radius: 50%; background: linear-gradient(135deg, var(--primary-color) 0%, var(--primary-light) 100%); color: white; display: flex; align-items: center; justify-content: center; font-size: 0.8rem; font-weight: bold;">
                    <?= strtoupper(substr($_SESSION['full_name'], 0, 1)) ?>
                </div>
            <?php endif; ?>
            <i class="fas fa-chevron-down" style="font-size: 0.8rem; color: var(--text-muted);"></i>
        </button>
        <div id="userDropdownContent" class="dropdown-content" style="display: none; position: absolute; right: 0; top: 110%; background: white; min-width: 200px; border-radius: var(--radius-md); box-shadow: var(--shadow-lg); z-index: 1000; padding: 0.5rem; border: 1px solid var(--glass-border); animation: slideDown 0.2s ease-out;">
            <div style="padding: 0.75rem; border-bottom: 1px solid #F3F4F6; margin-bottom: 0.5rem;">
                <div style="font-weight: 600; font-size: 0.9rem; color: var(--text-color);"><?= htmlspecialchars($_SESSION['full_name']) ?></div>
                <div style="font-size: 0.75rem; color: var(--text-muted); text-transform: capitalize;"><?= str_replace('_', ' ', $_SESSION['role']) ?></div>
            </div>
            <a href="profile.php" style="display: flex; align-items: center; gap: 0.75rem; padding: 0.6rem 0.75rem; color: var(--text-color); text-decoration: none; border-radius: var(--radius-sm); font-size: 0.9rem; transition: background 0.2s;" onmouseover="this.style.background='#F3F4F6'" onmouseout="this.style.background='transparent'">
                <i class="fas fa-user-circle" style="color: var(--primary-color);"></i> Profil Saya
            </a>
            <a href="../actions/logout.php" style="display: flex; align-items: center; gap: 0.75rem; padding: 0.6rem 0.75rem; color: var(--danger-color); text-decoration: none; border-radius: var(--radius-sm); font-size: 0.9rem; transition: background 0.2s;" onmouseover="this.style.background='#FEF2F2'" onmouseout="this.style.background='transparent'">
                <i class="fas fa-sign-out-alt"></i> Keluar
            </a>
        </div>
   </div>
</div>
