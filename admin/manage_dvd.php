<?php
require_once '../inc/config.php';
checkRole(['admin']);

$deleteError = null;
$deleteSuccess = null;

// Handle delete via POST for safety
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete' && isset($_POST['id'])) {
    $id = intval($_POST['id']);
    
    // Check if DVD has any rentals
    $rentalCheck = mysqli_query($conn, "SELECT COUNT(*) as rental_count FROM rentals WHERE dvd_id = $id");
    $rentalData = mysqli_fetch_assoc($rentalCheck);
    
    if ($rentalData['rental_count'] > 0) {
        $deleteError = "Tidak dapat menghapus DVD ini karena masih ada " . $rentalData['rental_count'] . " transaksi peminjaman terkait. Mohon arsipkan atau tunda penghapusan.";
    } else {
        $stmt = mysqli_prepare($conn, "DELETE FROM dvds WHERE id = ?");
        mysqli_stmt_bind_param($stmt, 'i', $id);
        if (mysqli_stmt_execute($stmt)) {
            $deleteSuccess = 'DVD berhasil dihapus';
            redirect('admin/manage_dvd.php?msg=' . urlencode('DVD berhasil dihapus'));
        } else {
            $deleteError = 'Gagal menghapus DVD: ' . mysqli_error($conn);
        }
    }
}

// Fetch all DVDs
$dvds = mysqli_query($conn, "
    SELECT d.*, c.name as category_name 
    FROM dvds d 
    LEFT JOIN categories c ON d.category_id = c.id 
    ORDER BY d.created_at DESC
");
?>
<?php include __DIR__ . '/../inc/admin_header.php'; include __DIR__ . '/../inc/admin_sidebar.php'; ?>
    
    <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4 content" style="animation: slideInUp 0.6s ease;">
        <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-4 pb-3 mb-4">
            <div>
                <h1 class="h3 fw-bold text-dark mb-1"><i class="bi bi-collection-play text-primary"></i> Kelola DVD</h1>
                <p class="text-muted mb-0">Kelola seluruh koleksi DVD dalam sistem</p>
            </div>
            <div class="btn-toolbar mb-2 mb-md-0">
                <a href="add_dvd.php" class="btn btn-primary btn-lg">
                    <i class="bi bi-plus-circle"></i> Tambah DVD
                </a>
            </div>
        </div>

        <?php if(isset($_GET['msg'])): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <i class="bi bi-check-circle me-2"></i><?php echo htmlspecialchars($_GET['msg']); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
        <?php endif; ?>

        <?php if (!empty($deleteError)): ?>
        <div class="alert alert-warning alert-dismissible fade show" role="alert">
            <i class="bi bi-exclamation-triangle me-2"></i><?php echo htmlspecialchars($deleteError); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
        <?php endif; ?>

        <div class="card">
            <div class="card-header bg-light">
                <h5 class="mb-0"><i class="bi bi-list-ul me-2"></i>Daftar DVD</h5>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead class="table-light">
                            <tr>
                                <th style="width: 50px;">No.</th>
                                <th style="width: 70px;">Poster</th>
                                <th>Judul</th>
                                <th>Kategori</th>
                                <th style="width: 100px;">Stok</th>
                                <th style="width: 120px;">Harga Sewa</th>
                                <th style="width: 80px;">Tahun</th>
                                <th style="width: 100px;">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php $no = 1; while($dvd = mysqli_fetch_assoc($dvds)): 
                                // Check rental count for this DVD
                                $rentalCheckResult = mysqli_query($conn, "SELECT COUNT(*) as rental_count FROM rentals WHERE dvd_id = " . $dvd['id']);
                                $rentalInfo = mysqli_fetch_assoc($rentalCheckResult);
                                $hasRentals = $rentalInfo['rental_count'] > 0;
                            ?>
                            <tr>
                                <td class="fw-bold">#<?php echo $no++; ?></td>
                                <td>
                                    <?php if (!empty($dvd['cover_image']) && file_exists(__DIR__ . '/../assets/covers/' . $dvd['cover_image'])): ?>
                                        <img src="../assets/covers/<?php echo htmlspecialchars($dvd['cover_image']); ?>" alt="Cover" style="height:60px; object-fit:cover; border-radius: 4px;">
                                    <?php else: ?>
                                        <img src="../assets/covers/default.jpg" alt="Cover" style="height:60px; object-fit:cover; border-radius: 4px;">
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <strong><?php echo htmlspecialchars($dvd['title'] ?? ''); ?></strong><br>
                                    <small class="text-muted"><i class="bi bi-person me-1"></i><?php echo htmlspecialchars($dvd['director'] ?? '-'); ?></small>
                                </td>
                                <td>
                                    <span class="badge bg-info text-dark"><?php echo htmlspecialchars($dvd['category_name'] ?? '-'); ?></span>
                                </td>
                                <td>
                                    <span class="badge <?php echo ($dvd['available_quantity'] > 0) ? 'bg-success' : 'bg-danger'; ?>" style="font-size: 12px;">
                                        <?php echo $dvd['available_quantity']; ?> / <?php echo $dvd['quantity']; ?>
                                    </span>
                                </td>
                                <td><strong style="color: var(--primary);">Rp <?php echo number_format($dvd['rental_price'], 0, ',', '.'); ?></strong></td>
                                <td><?php echo htmlspecialchars($dvd['release_year'] ?? '-'); ?></td>
                                <td>
                                    <a href="edit_dvd.php?id=<?php echo $dvd['id']; ?>" class="btn btn-sm btn-warning" title="Edit DVD">
                                        <i class="bi bi-pencil"></i>
                                    </a>
                                    <?php if ($hasRentals): ?>
                                        <button class="btn btn-sm btn-secondary" disabled title="Tidak dapat menghapus (ada peminjaman terkait)">
                                            <i class="bi bi-lock"></i>
                                        </button>
                                    <?php else: ?>
                                        <form method="post" action="manage_dvd.php" style="display:inline" onsubmit="return confirm('Yakin ingin menghapus DVD ini?')">
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="id" value="<?php echo $dvd['id']; ?>">
                                            <button class="btn btn-sm btn-danger" type="submit" title="Hapus DVD">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </form>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </main>

<?php include __DIR__ . '/../inc/admin_footer.php'; ?>