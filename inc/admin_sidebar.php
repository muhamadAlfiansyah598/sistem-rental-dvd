<?php
// Sidebar partial - role-aware
$user_display = $_SESSION['full_name'] ?? 'Pengguna';
$role = $_SESSION['role'] ?? 'user';
$current = basename(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH));
?>
<nav class="col-md-3 col-lg-2 d-md-block sidebar" style="background: linear-gradient(180deg, #1e293b 0%, #0f172a 100%); border-right: 1px solid #e5e7eb; padding: 0; position: sticky; top: 0; max-height: 100vh; overflow-y: auto;">
    <div class="position-sticky pt-3" style="padding: 20px 15px;">
        <!-- Brand Section -->
        <div class="text-center mb-4 pb-4" style="border-bottom: 1px solid rgba(255,255,255,0.1);">
            <div style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); border-radius: 12px; padding: 12px; margin-bottom: 12px;">
                <i class="bi bi-disc" style="font-size: 28px; color: white;"></i>
            </div>
            <h5 class="text-white fw-bold mb-1">RentalDVD</h5>
            <small class="text-muted d-block"><?php echo ucfirst($role); ?> Panel</small>
            <div class="mt-2 text-white-50 small" style="color: #cbd5e1;">
                <i class="bi bi-person-circle me-1"></i><?php echo htmlspecialchars(substr($user_display, 0, 20), ENT_QUOTES, 'UTF-8'); ?>
            </div>
        </div>

        <!-- Navigation Menu -->
        <ul class="nav flex-column" style="gap: 8px;">
            <?php if ($role === 'admin'): ?>
                <li class="nav-item">
                    <a class="nav-link <?= ($current === 'dashboard.php') ? ' active' : '' ?>" href="<?php echo BASE_URL; ?>admin/dashboard.php" style="color: #cbd5e1; transition: all 0.3s ease; padding: 10px 12px; border-radius: 8px; display: flex; align-items: center; gap: 10px;">
                        <i class="bi bi-speedometer2" style="font-size: 18px;"></i> <span>Dashboard</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= ($current === 'manage_dvd.php') ? ' active' : '' ?>" href="<?php echo BASE_URL; ?>admin/manage_dvd.php" style="color: #cbd5e1; transition: all 0.3s ease; padding: 10px 12px; border-radius: 8px; display: flex; align-items: center; gap: 10px;">
                        <i class="bi bi-collection-play" style="font-size: 18px;"></i> <span>Kelola DVD</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= ($current === 'manage_users.php') ? ' active' : '' ?>" href="<?php echo BASE_URL; ?>admin/manage_users.php" style="color: #cbd5e1; transition: all 0.3s ease; padding: 10px 12px; border-radius: 8px; display: flex; align-items: center; gap: 10px;">
                        <i class="bi bi-people" style="font-size: 18px;"></i> <span>Kelola Pengguna</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= ($current === 'transactions.php') ? ' active' : '' ?>" href="<?php echo BASE_URL; ?>admin/transactions.php" style="color: #cbd5e1; transition: all 0.3s ease; padding: 10px 12px; border-radius: 8px; display: flex; align-items: center; gap: 10px;">
                        <i class="bi bi-arrow-left-right" style="font-size: 18px;"></i> <span>Transaksi</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= ($current === 'reports.php') ? ' active' : '' ?>" href="<?php echo BASE_URL; ?>admin/reports.php" style="color: #cbd5e1; transition: all 0.3s ease; padding: 10px 12px; border-radius: 8px; display: flex; align-items: center; gap: 10px;">
                        <i class="bi bi-bar-chart" style="font-size: 18px;"></i> <span>Laporan</span>
                    </a>
                </li>
            <?php elseif ($role === 'karyawan'): ?>
                <li class="nav-item">
                    <a class="nav-link <?= ($current === 'dashboard.php') ? ' active' : '' ?>" href="<?php echo BASE_URL; ?>karyawan/dashboard.php" style="color: #cbd5e1; transition: all 0.3s ease; padding: 10px 12px; border-radius: 8px; display: flex; align-items: center; gap: 10px;">
                        <i class="bi bi-speedometer2" style="font-size: 18px;"></i> <span>Dashboard</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= ($current === 'rental.php') ? ' active' : '' ?>" href="<?php echo BASE_URL; ?>karyawan/rental.php" style="color: #cbd5e1; transition: all 0.3s ease; padding: 10px 12px; border-radius: 8px; display: flex; align-items: center; gap: 10px;">
                        <i class="bi bi-cart-plus" style="font-size: 18px;"></i> <span>Proses Sewa</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= ($current === 'returns.php') ? ' active' : '' ?>" href="<?php echo BASE_URL; ?>karyawan/returns.php" style="color: #cbd5e1; transition: all 0.3s ease; padding: 10px 12px; border-radius: 8px; display: flex; align-items: center; gap: 10px;">
                        <i class="bi bi-arrow-return-left" style="font-size: 18px;"></i> <span>Proses Pengembalian</span>
                    </a>
                </li>
            <?php else: ?>
                <li class="nav-item">
                    <a class="nav-link <?= ($current === 'dashboard.php') ? ' active' : '' ?>" href="<?php echo BASE_URL; ?>user/dashboard.php" style="color: #cbd5e1; transition: all 0.3s ease; padding: 10px 12px; border-radius: 8px; display: flex; align-items: center; gap: 10px;">
                        <i class="bi bi-speedometer2" style="font-size: 18px;"></i> <span>Dashboard</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= ($current === 'browse_dvd.php') ? ' active' : '' ?>" href="<?php echo BASE_URL; ?>user/browse_dvd.php" style="color: #cbd5e1; transition: all 0.3s ease; padding: 10px 12px; border-radius: 8px; display: flex; align-items: center; gap: 10px;">
                        <i class="bi bi-search" style="font-size: 18px;"></i> <span>Cari DVD</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= ($current === 'my_rentals.php') ? ' active' : '' ?>" href="<?php echo BASE_URL; ?>user/my_rentals.php" style="color: #cbd5e1; transition: all 0.3s ease; padding: 10px 12px; border-radius: 8px; display: flex; align-items: center; gap: 10px;">
                        <i class="bi bi-film" style="font-size: 18px;"></i> <span>Peminjaman Saya</span>
                    </a>
                </li>
            <?php endif; ?>

            <!-- Divider -->
            <li style="border-top: 1px solid rgba(255,255,255,0.1); margin: 12px 0;"></li>

            <!-- Bottom Links -->
            <li class="nav-item">
                <a class="nav-link" href="<?php echo BASE_URL; ?>profile.php" style="color: #cbd5e1; transition: all 0.3s ease; padding: 10px 12px; border-radius: 8px; display: flex; align-items: center; gap: 10px;">
                    <i class="bi bi-person-circle" style="font-size: 18px;"></i> <span>Profile</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="<?php echo BASE_URL; ?>logout.php" style="color: #f87171; transition: all 0.3s ease; padding: 10px 12px; border-radius: 8px; display: flex; align-items: center; gap: 10px;">
                    <i class="bi bi-box-arrow-right" style="font-size: 18px;"></i> <span>Logout</span>
                </a>
            </li>
        </ul>
    </div>
</nav>

<style>
    .sidebar {
        padding: 0 !important;
    }
    .nav-link {
        border-left: 3px solid transparent !important;
        transition: all 0.3s cubic-bezier(0.34, 1.56, 0.64, 1) !important;
    }
    
    .nav-link:hover {
        color: white !important;
        background-color: rgba(102, 126, 234, 0.1) !important;
        border-left-color: #667eea !important;
        transform: translateX(4px);
    }
    
    .nav-link.active {
        background: linear-gradient(90deg, rgba(102, 126, 234, 0.2) 0%, transparent 100%) !important;
        color: white !important;
        border-left-color: #667eea !important;
        font-weight: 600;
    }
</style>
