<?php
require_once __DIR__ . '/../inc/config.php';
checkRole(['user']);

$user_id = $_SESSION['user_id'];

// Get user info
$user = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM users WHERE id = $user_id"));

// Get user rentals
$rentals = mysqli_query($conn, "
    SELECT r.*, d.title, d.cover_image 
    FROM rentals r 
    JOIN dvds d ON r.dvd_id = d.id 
    WHERE r.user_id = $user_id 
    ORDER BY r.created_at DESC 
    LIMIT 6
");

// Get statistics
$total_rentals = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM rentals WHERE user_id = $user_id"))['total'];
$active_rentals = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM rentals WHERE user_id = $user_id AND status = 'dipinjam'"))['total'];
$completed_rentals = $total_rentals - $active_rentals;

include __DIR__ . '/../inc/admin_header.php';
include __DIR__ . '/../inc/admin_sidebar.php';
?>

<main class="col-md-9 ms-sm-auto col-lg-10 px-md-4 content" style="animation: slideInUp 0.6s ease;">
    <!-- Welcome Section -->
    <div class="pt-4 pb-3">
        <div class="d-flex justify-content-between align-items-center">
            <div>
                <h1 class="h3 fw-bold text-dark mb-2" style="animation: slideInLeft 0.8s ease;">
                    <i class="bi bi-film text-primary"></i> Selamat datang, <?php echo htmlspecialchars($user['full_name']); ?>
                </h1>
                <p class="text-muted mb-0" style="animation: slideInLeft 0.9s ease;">Nikmati koleksi film favorit Anda</p>
            </div>
            <a href="browse_dvd.php" class="btn btn-primary btn-lg" style="animation: slideInUp 0.8s ease;">
                <i class="bi bi-plus-circle"></i> Sewa Sekarang
            </a>
        </div>
    </div>

    <!-- Statistics Section -->
    <div class="row g-4 mb-4">
        <div class="col-md-6 col-lg-3">
            <div class="stat-card" style="animation-delay: 0.05s;">
                <div class="stat-value"><?php echo $active_rentals; ?></div>
                <div class="stat-label"><i class="bi bi-play-circle me-2"></i>Sedang Dipinjam</div>
                <div class="stat-icon"><i class="bi bi-play-fill"></i></div>
            </div>
        </div>
        <div class="col-md-6 col-lg-3">
            <div class="stat-card" style="animation-delay: 0.1s;">
                <div class="stat-value"><?php echo $completed_rentals; ?></div>
                <div class="stat-label"><i class="bi bi-check-circle me-2"></i>Selesai</div>
                <div class="stat-icon"><i class="bi bi-check-lg"></i></div>
            </div>
        </div>
        <div class="col-md-6 col-lg-3">
            <div class="stat-card" style="animation-delay: 0.15s;">
                <div class="stat-value"><?php echo $total_rentals; ?></div>
                <div class="stat-label"><i class="bi bi-collection me-2"></i>Total Sewa</div>
                <div class="stat-icon"><i class="bi bi-collection-play"></i></div>
            </div>
        </div>
        <div class="col-md-6 col-lg-3">
            <div class="stat-card" style="animation-delay: 0.2s;">
                <div class="stat-value" id="memberDays">0</div>
                <div class="stat-label"><i class="bi bi-calendar me-2"></i>Hari Member</div>
                <div class="stat-icon"><i class="bi bi-calendar-check"></i></div>
            </div>
        </div>
    </div>

    <!-- Recent Rentals -->
    <div class="card mb-4" style="animation-delay: 0.25s;">
        <div class="card-header">
            <i class="bi bi-clock-history me-2"></i><strong>Peminjaman Terbaru</strong>
        </div>
        <div class="card-body">
            <?php if (mysqli_num_rows($rentals) > 0): ?>
                <div class="row g-3">
                    <?php $idx = 0; while ($rental = mysqli_fetch_assoc($rentals)): $idx++; ?>
                        <div class="col-md-6 col-lg-4">
                            <div class="dvd-card" style="animation-delay: <?php echo $idx * 0.05; ?>s;">
                                <div style="position: relative; height: 200px; overflow: hidden; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); border-radius: 8px 8px 0 0;">
                                    <?php if (!empty($rental['cover_image'])): ?>
                                        <img src="../assets/covers/<?php echo htmlspecialchars($rental['cover_image']); ?>" alt="<?php echo htmlspecialchars($rental['title']); ?>" class="dvd-image" style="height: 200px; object-fit: cover;">
                                    <?php else: ?>
                                        <div style="height: 200px; display: flex; align-items: center; justify-content: center; color: white;">
                                            <i class="bi bi-collection" style="font-size: 48px; opacity: 0.5;"></i>
                                        </div>
                                    <?php endif; ?>
                                    <div class="dvd-overlay">
                                        <a href="my_rentals.php" class="dvd-overlay-btn">Lihat Detail</a>
                                    </div>
                                </div>
                                <div class="dvd-info">
                                    <div class="dvd-title"><?php echo htmlspecialchars($rental['title']); ?></div>
                                    <div style="color: var(--primary); font-size: 14px; font-weight: 600;">
                                        Status: 
                                        <span class="badge" style="background: var(--<?php echo $rental['status'] == 'dipinjam' ? 'primary' : 'success'; ?>); color: white; font-size: 11px;">
                                            <?php 
                                                $status = $rental['status'];
                                                echo $status == 'dipinjam' ? '● Aktif' : '✓ Dikembalikan';
                                            ?>
                                        </span>
                                    </div>
                                    <div class="text-muted" style="font-size: 12px; margin-top: 8px;">
                                        Jatuh Tempo: <strong><?php echo date('d/m/Y', strtotime($rental['due_date'])); ?></strong>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endwhile; ?>
                </div>
                <div class="text-center mt-4">
                    <a href="my_rentals.php" class="btn btn-outline btn-primary">Lihat Semua Peminjaman</a>
                </div>
            <?php else: ?>
                <div style="text-align: center; padding: 40px 20px; opacity: 0.6;">
                    <i class="bi bi-inbox" style="font-size: 48px; display: block; margin-bottom: 16px;"></i>
                    <p>Belum ada peminjaman. <a href="browse_dvd.php" class="text-decoration-none fw-bold">Mulai jelajahi koleksi kami!</a></p>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Quick Actions -->
    <div class="row g-3 mb-4">
        <div class="col-md-6 col-lg-3">
            <a href="browse_dvd.php" class="card text-center p-4 text-decoration-none quick-action-card" style="border: 2px solid transparent; transition: all 0.3s ease;">
                <i class="bi bi-search" style="font-size: 32px; color: var(--primary); margin-bottom: 12px;"></i>
                <strong>Jelajahi DVD</strong>
                <small class="text-muted d-block mt-2">Lihat koleksi lengkap kami</small>
            </a>
        </div>
        <div class="col-md-6 col-lg-3">
            <a href="my_rentals.php" class="card text-center p-4 text-decoration-none quick-action-card" style="border: 2px solid transparent; transition: all 0.3s ease;">
                <i class="bi bi-bookmark" style="font-size: 32px; color: var(--success); margin-bottom: 12px;"></i>
                <strong>Peminjaman Saya</strong>
                <small class="text-muted d-block mt-2">Kelola semua peminjaman</small>
            </a>
        </div>
        <div class="col-md-6 col-lg-3">
            <a href="../profile.php" class="card text-center p-4 text-decoration-none quick-action-card" style="border: 2px solid transparent; transition: all 0.3s ease;">
                <i class="bi bi-person" style="font-size: 32px; color: var(--info); margin-bottom: 12px;"></i>
                <strong>Profil Saya</strong>
                <small class="text-muted d-block mt-2">Ubah informasi pribadi</small>
            </a>
        </div>
        <div class="col-md-6 col-lg-3">
            <a href="../logout.php" class="card text-center p-4 text-decoration-none quick-action-card" style="border: 2px solid transparent; transition: all 0.3s ease;">
                <i class="bi bi-box-arrow-right" style="font-size: 32px; color: var(--danger); margin-bottom: 12px;"></i>
                <strong>Keluar</strong>
                <small class="text-muted d-block mt-2">Keluar dari akun Anda</small>
            </a>
        </div>
    </div>

</main>

<script>
    // Calculate member days
    function calculateMemberDays() {
        const createdDate = new Date('<?php echo $user['created_at']; ?>');
        const today = new Date();
        const days = Math.floor((today - createdDate) / (1000 * 60 * 60 * 24));
        document.getElementById('memberDays').textContent = days || 1;
    }
    
    calculateMemberDays();

    // Add hover effect to quick action cards
    document.querySelectorAll('.quick-action-card').forEach(card => {
        card.addEventListener('mouseenter', function() {
            this.style.borderColor = 'var(--primary)';
            this.style.boxShadow = 'var(--shadow-lg)';
            this.style.transform = 'translateY(-4px)';
        });
        card.addEventListener('mouseleave', function() {
            this.style.borderColor = 'transparent';
            this.style.boxShadow = 'var(--shadow-md)';
            this.style.transform = 'translateY(0)';
        });
    });
</script>

<?php include __DIR__ . '/../inc/admin_footer.php'; ?>