<?php
require_once __DIR__ . '/../inc/config.php';
checkRole(['user']);

$user_id = $_SESSION['user_id'];
$msg = $_GET['msg'] ?? null;

// Handle actions: mark_return, delete_rental
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $action = $_POST['action'];
    $rental_id = intval($_POST['rental_id'] ?? 0);

    if ($action === 'mark_return' && $rental_id) {
        $rNow = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM rentals WHERE id = $rental_id AND user_id = $user_id LIMIT 1"));
        if ($rNow) {
            $return_date = date('Y-m-d');
            // Use DB enum value 'dikembalikan' for returned state
            $new_status = (strtotime($return_date) > strtotime($rNow['due_date'])) ? 'terlambat' : 'dikembalikan';
            mysqli_begin_transaction($conn);
            try {
                $stmt = mysqli_prepare($conn, "UPDATE rentals SET status = ?, return_date = ? WHERE id = ? AND user_id = ?");
                mysqli_stmt_bind_param($stmt, 'ssii', $new_status, $return_date, $rental_id, $user_id);
                mysqli_stmt_execute($stmt);

                // increment stock only if was still dipinjam (accept english 'rented' too)
                if ($rNow['status'] === 'dipinjam' || $rNow['status'] === 'rented') {
                    $upd = mysqli_prepare($conn, "UPDATE dvds SET available_quantity = available_quantity + 1 WHERE id = ?");
                    mysqli_stmt_bind_param($upd, 'i', $rNow['dvd_id']);
                    mysqli_stmt_execute($upd);
                }

                mysqli_commit($conn);
                redirect('user/my_rentals.php?msg=' . urlencode('Transaksi ditandai sebagai ' . $new_status));
            } catch (Exception $e) {
                mysqli_rollback($conn);
                $error = 'Gagal memproses pengembalian: ' . $e->getMessage();
            }
        }
    }

    if ($action === 'delete_rental' && $rental_id) {
        $rNow = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM rentals WHERE id = $rental_id AND user_id = $user_id LIMIT 1"));
        if ($rNow) {
            mysqli_begin_transaction($conn);
            try {
                if ($rNow['status'] === 'dipinjam' || $rNow['status'] === 'rented') {
                    $upd = mysqli_prepare($conn, "UPDATE dvds SET available_quantity = available_quantity + 1 WHERE id = ?");
                    mysqli_stmt_bind_param($upd, 'i', $rNow['dvd_id']);
                    mysqli_stmt_execute($upd);
                }
                $del = mysqli_prepare($conn, "DELETE FROM rentals WHERE id = ? AND user_id = ?");
                mysqli_stmt_bind_param($del, 'ii', $rental_id, $user_id);
                mysqli_stmt_execute($del);
                mysqli_commit($conn);
                redirect('user/my_rentals.php?msg=' . urlencode('Transaksi dihapus'));
            } catch (Exception $e) {
                mysqli_rollback($conn);
                $error = 'Gagal menghapus transaksi: ' . $e->getMessage();
            }
        }
    }
}

// Fetch rentals for user
$res = mysqli_query($conn, "SELECT r.*, d.title, d.cover_image FROM rentals r LEFT JOIN dvds d ON r.dvd_id = d.id WHERE r.user_id = $user_id ORDER BY r.created_at DESC");

include __DIR__ . '/../inc/admin_header.php'; include __DIR__ . '/../inc/admin_sidebar.php';
?>

<main class="col-md-9 ms-sm-auto col-lg-10 px-md-4 content" style="animation: slideInUp 0.6s ease;">
    <div class="pt-4 pb-3 d-flex align-items-center justify-content-between">
        <div>
            <h1 class="h3 fw-bold text-dark mb-2"><i class="bi bi-bookmark text-primary me-2"></i>Peminjaman Saya</h1>
            <p class="text-muted mb-0">Kelola dan pantau semua riwayat peminjaman DVD Anda</p>
        </div>
        <a href="dashboard.php" class="btn btn-outline btn-primary">
            <i class="bi bi-arrow-left me-2"></i>Kembali
        </a>
    </div>

    <?php if ($msg): ?>
    <div class="alert alert-success alert-dismissible fade show mb-4" role="alert">
        <i class="bi bi-check-circle me-2"></i><?php echo htmlspecialchars($msg, ENT_QUOTES, 'UTF-8'); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
    <?php endif; ?>

    <?php if (isset($error)): ?>
    <div class="alert alert-danger alert-dismissible fade show mb-4" role="alert">
        <i class="bi bi-exclamation-circle me-2"></i><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
    <?php endif; ?>

    <!-- Rental History Cards -->
    <?php if ($res && mysqli_num_rows($res) > 0): ?>
        <div class="row g-4">
            <?php $idx = 0; while($r = mysqli_fetch_assoc($res)): $idx++; 
                $status = $r['status'] ?? '';
                $isActive = ($status === 'dipinjam' || $status === 'rented');
                $isOverdue = ($status === 'terlambat');
                $isReturned = ($status === 'dikembalikan' || $status === 'returned');
            ?>
            <div class="col-md-6 col-lg-4">
                <div class="card" style="animation-delay: <?php echo ($idx * 0.05); ?>s; border: 2px solid transparent; transition: all 0.3s ease;">
                    <!-- Cover Image -->
                    <div style="position: relative; height: 200px; overflow: hidden; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);">
                        <?php if (!empty($r['cover_image']) && file_exists(__DIR__ . '/../assets/covers/' . $r['cover_image'])): ?>
                            <img src="../assets/covers/<?php echo htmlspecialchars($r['cover_image']); ?>" alt="Cover" style="height: 200px; object-fit: cover; width: 100%;">
                        <?php else: ?>
                            <img src="../assets/covers/default.jpg" alt="Cover" style="height: 200px; object-fit: cover; width: 100%;">
                        <?php endif; ?>
                        <!-- Status Badge -->
                        <span class="position-absolute" style="top: 12px; right: 12px;">
                            <?php if($isReturned): ?>
                                <span class="badge bg-success p-2"><i class="bi bi-check-lg me-1"></i>Dikembalikan</span>
                            <?php elseif($isActive): ?>
                                <span class="badge bg-warning text-dark p-2"><i class="bi bi-hourglass-split me-1"></i>Dipinjam</span>
                            <?php elseif($isOverdue): ?>
                                <span class="badge bg-danger p-2"><i class="bi bi-exclamation-circle me-1"></i>Terlambat</span>
                            <?php else: ?>
                                <span class="badge bg-secondary p-2"><?php echo htmlspecialchars($status); ?></span>
                            <?php endif; ?>
                        </span>
                    </div>

                    <!-- Card Body -->
                    <div class="card-body">
                        <h5 class="card-title fw-bold text-dark" style="line-height: 1.4; max-height: 3rem; overflow: hidden;">
                            <?php echo htmlspecialchars($r['title'] ?? '-', ENT_QUOTES, 'UTF-8'); ?>
                        </h5>

                        <!-- Dates Info -->
                        <div class="mt-3 pt-3 border-top">
                            <div class="row">
                                <div class="col-6">
                                    <small class="text-muted d-block">Tanggal Pinjam</small>
                                    <strong style="color: var(--primary);"><?php echo htmlspecialchars(date('d/m/Y', strtotime($r['rental_date'])), ENT_QUOTES, 'UTF-8'); ?></strong>
                                </div>
                                <div class="col-6">
                                    <small class="text-muted d-block">Jatuh Tempo</small>
                                    <strong <?php echo strtotime($r['due_date']) < time() && $isActive ? "style='color: var(--danger);'" : "style='color: var(--success);'"; ?>>
                                        <?php echo htmlspecialchars(date('d/m/Y', strtotime($r['due_date'])), ENT_QUOTES, 'UTF-8'); ?>
                                    </strong>
                                </div>
                            </div>
                        </div>

                        <!-- Price & Return Date -->
                        <div class="mt-3 pt-3 border-top d-flex justify-content-between align-items-center">
                            <div>
                                <small class="text-muted d-block">Total Biaya</small>
                                <strong style="color: var(--primary); font-size: 16px;">Rp <?php echo number_format($r['total_cost'] ?? 0, 0, ',', '.'); ?></strong>
                            </div>
                            <?php if($isReturned && !empty($r['return_date'])): ?>
                            <div class="text-end">
                                <small class="text-muted d-block">Dikembalikan</small>
                                <strong style="color: var(--success); font-size: 14px;"><?php echo htmlspecialchars(date('d/m/Y', strtotime($r['return_date'])), ENT_QUOTES, 'UTF-8'); ?></strong>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Card Footer - Actions -->
                    <div class="card-footer bg-light border-top" style="padding: 12px 16px;">
                        <div class="d-flex gap-2">
                            <?php if($isActive): ?>
                                <form method="post" class="flex-grow-1" onsubmit="return confirm('Konfirmasi: Tandai sebagai telah dikembalikan?');">
                                    <input type="hidden" name="action" value="mark_return">
                                    <input type="hidden" name="rental_id" value="<?php echo (int)$r['id']; ?>">
                                    <button type="submit" class="btn btn-success btn-sm w-100" style="font-size: 12px;">
                                        <i class="bi bi-check-lg me-1"></i>Dikembalikan
                                    </button>
                                </form>
                            <?php endif; ?>
                            <form method="post" class="flex-grow-1" onsubmit="return confirm('Hapus riwayat sewa ini?');">
                                <input type="hidden" name="action" value="delete_rental">
                                <input type="hidden" name="rental_id" value="<?php echo (int)$r['id']; ?>">
                                <button type="submit" class="btn btn-danger btn-sm w-100" style="font-size: 12px;">
                                    <i class="bi bi-trash me-1"></i>Hapus
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
            <?php endwhile; ?>
        </div>
    <?php else: ?>
        <!-- Empty State -->
        <div class="card text-center p-5" style="animation: fadeIn 0.6s ease;">
            <div style="opacity: 0.4; margin-bottom: 20px;">
                <i class="bi bi-inbox" style="font-size: 64px; display: block; margin-bottom: 12px;"></i>
            </div>
            <h4 class="text-muted mb-2">Belum ada peminjaman</h4>
            <p class="text-muted mb-4">Mulai jelajahi koleksi DVD kami dan sewa film favorit Anda sekarang</p>
            <a href="browse_dvd.php" class="btn btn-primary">
                <i class="bi bi-collection-play me-2"></i>Jelajahi Koleksi
            </a>
        </div>
    <?php endif; ?>
</main>

<script>
document.addEventListener('DOMContentLoaded', function(){
  document.querySelectorAll('.rental-row').forEach(function(tr){
    tr.style.cursor = 'pointer';
    tr.addEventListener('click', function(e){
      // ignore clicks on buttons/forms/links
      if (e.target.closest('form') || e.target.tagName === 'BUTTON' || e.target.closest('a')) return;
      this.classList.toggle('table-active');
      this.scrollIntoView({behavior:'smooth', block:'center'});
      var btn = this.querySelector('.btn');
      if (btn) btn.focus();
    });
  });
});
</script>

<?php include __DIR__ . '/../inc/admin_footer.php'; ?>
