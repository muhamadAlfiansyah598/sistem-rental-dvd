<?php
require_once '../inc/config.php';
checkRole(['admin']);

$dbError = null;

// Handle bulk actions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['bulk_action'])) {
    $bulk_action = $_POST['bulk_action'];
    $selected_ids = isset($_POST['rental_ids']) ? array_map('intval', $_POST['rental_ids']) : [];

    if (!empty($selected_ids)) {
        $ids_string = implode(',', $selected_ids);

        if ($bulk_action === 'mark_return') {
            mysqli_begin_transaction($conn);
            try {
                $emp = $_SESSION['user_id'];
                // For each rental, check due date and set status accordingly
                $rentals = mysqli_query($conn, "SELECT id, due_date, status FROM rentals WHERE id IN ($ids_string) AND (status = 'dipinjam' OR status = 'terlambat')");
                
                while ($rental = mysqli_fetch_assoc($rentals)) {
                    $return_date = date('Y-m-d');
                    $new_status = (strtotime($return_date) > strtotime($rental['due_date'])) ? 'terlambat' : 'dikembalikan';
                    
                    $stmt = mysqli_prepare($conn, "UPDATE rentals SET status = ?, return_date = ?, employee_id = ? WHERE id = ?");
                    mysqli_stmt_bind_param($stmt, 'ssii', $new_status, $return_date, $emp, $rental['id']);
                    mysqli_stmt_execute($stmt);

                    // Increment stock for each returned rental
                    $dvd_data = mysqli_fetch_assoc(mysqli_query($conn, "SELECT dvd_id FROM rentals WHERE id = " . $rental['id']));
                    $upd = mysqli_prepare($conn, "UPDATE dvds SET available_quantity = available_quantity + 1 WHERE id = ?");
                    mysqli_stmt_bind_param($upd, 'i', $dvd_data['dvd_id']);
                    mysqli_stmt_execute($upd);
                }
                
                mysqli_commit($conn);
                redirect('admin/transactions.php?msg=' . urlencode('Berhasil menandai ' . count($selected_ids) . ' transaksi sebagai dikembalikan'));
            } catch (Exception $e) {
                mysqli_rollback($conn);
                $dbError = 'Gagal memproses pengembalian massal: ' . $e->getMessage();
            }
        }

        if ($bulk_action === 'mark_rented') {
            try {
                $emp = $_SESSION['user_id'];
                $stmt = mysqli_prepare($conn, "UPDATE rentals SET status = 'dipinjam', employee_id = ? WHERE id IN ($ids_string)");
                mysqli_stmt_bind_param($stmt, 'i', $emp);
                mysqli_stmt_execute($stmt);
                redirect('admin/transactions.php?msg=' . urlencode('Berhasil menandai ' . count($selected_ids) . ' transaksi sebagai dipinjam'));
            } catch (Exception $e) {
                $dbError = 'Gagal memperbarui status: ' . $e->getMessage();
            }
        }

        if ($bulk_action === 'delete_selected') {
            mysqli_begin_transaction($conn);
            try {
                // Get all rentals that will be deleted
                $rentals = mysqli_query($conn, "SELECT dvd_id, status FROM rentals WHERE id IN ($ids_string)");
                
                while ($rental = mysqli_fetch_assoc($rentals)) {
                    // Restore stock if still borrowed
                    if ($rental['status'] === 'dipinjam' || $rental['status'] === 'rented') {
                        $upd = mysqli_prepare($conn, "UPDATE dvds SET available_quantity = available_quantity + 1 WHERE id = ?");
                        mysqli_stmt_bind_param($upd, 'i', $rental['dvd_id']);
                        mysqli_stmt_execute($upd);
                    }
                }

                $del = mysqli_prepare($conn, "DELETE FROM rentals WHERE id IN ($ids_string)");
                mysqli_stmt_execute($del);
                mysqli_commit($conn);
                redirect('admin/transactions.php?msg=' . urlencode('Berhasil menghapus ' . count($selected_ids) . ' transaksi'));
            } catch (Exception $e) {
                mysqli_rollback($conn);
                $dbError = 'Gagal menghapus transaksi massal: ' . $e->getMessage();
            }
        }
    }
}

// Handle single actions (legacy support)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $action = $_POST['action'];
    $rental_id = intval($_POST['rental_id'] ?? 0);

    if ($action === 'mark_return' && $rental_id) {
        $rNow = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM rentals WHERE id = $rental_id LIMIT 1"));
        if ($rNow) {
            $return_date = date('Y-m-d');
            $new_status = (strtotime($return_date) > strtotime($rNow['due_date'])) ? 'terlambat' : 'dikembalikan';

            mysqli_begin_transaction($conn);
            try {
                $stmt = mysqli_prepare($conn, "UPDATE rentals SET status = ?, return_date = ?, employee_id = ? WHERE id = ?");
                $emp = $_SESSION['user_id'];
                mysqli_stmt_bind_param($stmt, 'ssii', $new_status, $return_date, $emp, $rental_id);
                mysqli_stmt_execute($stmt);

                if ($rNow['status'] === 'dipinjam' || $rNow['status'] === 'rented') {
                    $upd = mysqli_prepare($conn, "UPDATE dvds SET available_quantity = available_quantity + 1 WHERE id = ?");
                    mysqli_stmt_bind_param($upd, 'i', $rNow['dvd_id']);
                    mysqli_stmt_execute($upd);
                }

                mysqli_commit($conn);
                redirect('admin/transactions.php?msg=' . urlencode('Transaksi diperbarui sebagai ' . $new_status));
            } catch (Exception $e) {
                mysqli_rollback($conn);
                $dbError = 'Gagal memproses pengembalian: ' . $e->getMessage();
            }
        }
    }

    if ($action === 'delete_rental' && $rental_id) {
        $rNow = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM rentals WHERE id = $rental_id LIMIT 1"));
        if ($rNow) {
            mysqli_begin_transaction($conn);
            try {
                if ($rNow['status'] === 'dipinjam' || $rNow['status'] === 'rented') {
                    $upd = mysqli_prepare($conn, "UPDATE dvds SET available_quantity = available_quantity + 1 WHERE id = ?");
                    mysqli_stmt_bind_param($upd, 'i', $rNow['dvd_id']);
                    mysqli_stmt_execute($upd);
                }
                $del = mysqli_prepare($conn, "DELETE FROM rentals WHERE id = ?");
                mysqli_stmt_bind_param($del, 'i', $rental_id);
                mysqli_stmt_execute($del);
                mysqli_commit($conn);
                redirect('admin/transactions.php?msg=' . urlencode('Transaksi dihapus'));
            } catch (Exception $e) {
                mysqli_rollback($conn);
                $dbError = 'Gagal menghapus transaksi: ' . $e->getMessage();
            }
        }
    }

    if ($action === 'mark_rented' && $rental_id) {
        $emp = $_SESSION['user_id'];
        $stmt = mysqli_prepare($conn, "UPDATE rentals SET status = 'dipinjam', employee_id = ? WHERE id = ?");
        mysqli_stmt_bind_param($stmt, 'ii', $emp, $rental_id);
        if (mysqli_stmt_execute($stmt)) {
            redirect('admin/transactions.php?msg=' . urlencode('Transaksi ditandai sebagai telah dipinjam'));
        } else {
            $dbError = mysqli_error($conn);
        }
    }
}

// Fetch transactions
$sql = "SELECT r.*, d.title, u.full_name FROM rentals r JOIN dvds d ON r.dvd_id = d.id JOIN users u ON r.user_id = u.id ORDER BY r.created_at DESC";
$res = mysqli_query($conn, $sql);
if (!$res) $dbError = mysqli_error($conn);

?>
<?php include __DIR__ . '/../inc/admin_header.php'; include __DIR__ . '/../inc/admin_sidebar.php'; ?>

    <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4 content" style="animation: slideInUp 0.6s ease;">
        <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-4 pb-3 mb-4">
            <div>
                <h1 class="h3 fw-bold text-dark mb-1"><i class="bi bi-wallet2 text-primary"></i> Transaksi Peminjaman</h1>
                <p class="text-muted mb-0">Pantau dan kelola semua transaksi rental DVD secara real-time</p>
            </div>
        </div>

        <?php if (isset($_GET['msg'])): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <i class="bi bi-check-circle me-2"></i><?php echo htmlspecialchars($_GET['msg']); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
        <?php endif; ?>

        <?php if (isset($dbError)): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <i class="bi bi-exclamation-triangle me-2"></i><?php echo htmlspecialchars($dbError); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
        <?php endif; ?>

        <div class="card border-0 shadow-sm">
            <div class="card-header bg-light border-bottom">
                <div class="d-flex justify-content-between align-items-center">
                    <h5 class="mb-0 fw-bold"><i class="bi bi-list-ul me-2 text-primary"></i>Daftar Semua Transaksi</h5>
                    <span class="badge bg-info fs-6" id="selected-count" style="display:none; padding: 6px 12px;">0 dipilih</span>
                </div>
            </div>
            <div class="card-body">
                <!-- Bulk Action Bar -->
                <form method="post" id="bulk-form" style="display: none; margin-bottom: 20px;">
                    <div class="alert alert-info alert-dismissible fade show py-3" role="alert">
                        <div class="d-flex gap-2 flex-wrap align-items-center">
                            <span class="fw-semibold"><i class="bi bi-info-circle me-2"></i>Aksi untuk transaksi terpilih:</span>
                            <button type="submit" name="bulk_action" value="mark_rented" class="btn btn-sm btn-success" onclick="return confirm('Tandai semua transaksi terpilih sebagai sedang dipinjam?');">
                                <i class="bi bi-check-lg me-1"></i>Tandai Dipinjam
                            </button>
                            <button type="submit" name="bulk_action" value="mark_return" class="btn btn-sm btn-info" onclick="return confirm('Tandai semua transaksi terpilih sebagai dikembalikan?');">
                                <i class="bi bi-arrow-return-left me-1"></i>Tandai Kembali
                            </button>
                            <button type="submit" name="bulk_action" value="delete_selected" class="btn btn-sm btn-danger" onclick="return confirm('Hapus semua transaksi terpilih? Tindakan ini tidak dapat dibatalkan.');">
                                <i class="bi bi-trash me-1"></i>Hapus
                            </button>
                            <button type="button" class="btn btn-sm btn-outline-secondary ms-auto" onclick="clearAllCheckboxes();">
                                <i class="bi bi-x-lg me-1"></i>Batal
                            </button>
                        </div>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close" onclick="clearAllCheckboxes();"></button>
                    </div>
                </form>

                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th style="width: 40px;">
                                    <input type="checkbox" id="select-all" class="form-check-input" onchange="toggleAllCheckboxes(this);">
                                </th>
                                <th style="width: 50px;">No.</th>
                                <th>DVD</th>
                                <th style="width: 150px;">Peminjam</th>
                                <th style="width: 100px;">Tgl. Pinjam</th>
                                <th style="width: 100px;">Jatuh Tempo</th>
                                <th style="width: 130px;">Total Biaya</th>
                                <th style="width: 130px;">Status</th>
                                <th style="width: 130px;">Aksi</th>
                            </tr>
                        </thead>
                        <tbody id="transaction-table">
                            <?php if ($res && mysqli_num_rows($res) > 0): $no = 1; while($r = mysqli_fetch_assoc($res)): ?>
                            <tr class="transaction-row">
                                <td>
                                    <input type="checkbox" class="form-check-input transaction-checkbox" value="<?php echo $r['id']; ?>" onchange="updateBulkForm();">
                                </td>
                                <td class="fw-bold text-muted small">#<?php echo $no++; ?></td>
                                <td>
                                    <strong class="text-dark"><?php echo htmlspecialchars($r['title']); ?></strong>
                                </td>
                                <td>
                                    <i class="bi bi-person-circle me-2 text-primary"></i><strong><?php echo htmlspecialchars($r['full_name']); ?></strong>
                                </td>
                                <td>
                                    <small class="text-muted"><?php echo date('d/m/Y', strtotime($r['rental_date'])); ?></small>
                                </td>
                                <td>
                                    <small class="text-muted"><strong><?php echo date('d/m/Y', strtotime($r['due_date'])); ?></strong></small>
                                </td>
                                <td>
                                    <strong style="color: var(--primary); font-size: 15px;">Rp <?php echo number_format($r['total_cost'] ?? 0, 0, ',', '.'); ?></strong>
                                </td>
                                <?php
                                if ($r['status'] == 'dipinjam') { 
                                    $badge = 'bg-primary rounded-pill'; 
                                    $icon = 'bi-clock'; 
                                    $label = 'Sedang Dipinjam'; 
                                }
                                elseif ($r['status'] == 'terlambat') { 
                                    $badge = 'bg-danger rounded-pill'; 
                                    $icon = 'bi-exclamation-triangle'; 
                                    $label = 'Terlambat'; 
                                }
                                elseif ($r['status'] == 'dikembalikan') { 
                                    $badge = 'bg-success rounded-pill'; 
                                    $icon = 'bi-check-circle'; 
                                    $label = 'Telah Dikembalikan'; 
                                }
                                else { 
                                    $badge = 'bg-secondary rounded-pill'; 
                                    $icon = 'bi-question-circle'; 
                                    $label = htmlspecialchars($r['status']); 
                                }
                                ?>
                                <td>
                                    <span class="badge <?php echo $badge; ?>" style="padding: 8px 12px; font-size: 12px;">
                                        <i class="bi <?php echo $icon; ?> me-1"></i><?php echo $label; ?>
                                    </span>
                                </td>
                                <td>
                                    <div class="btn-group btn-group-sm" role="group">
                                        <form method="post" style="display:inline">
                                            <input type="hidden" name="rental_id" value="<?php echo $r['id']; ?>">
                                            <?php if ($r['status'] !== 'dipinjam'): ?>
                                            <button name="action" value="mark_rented" class="btn btn-outline-success" title="Tandai sebagai Sedang Dipinjam" type="submit" style="border-radius: 4px 0 0 4px;">
                                                <i class="bi bi-check-lg"></i>
                                            </button>
                                            <?php else: ?>
                                            <button class="btn btn-outline-secondary" disabled style="border-radius: 4px 0 0 4px;">
                                                <i class="bi bi-check-lg"></i>
                                            </button>
                                            <?php endif; ?>
                                        </form>
                                        <form method="post" style="display:inline">
                                            <input type="hidden" name="rental_id" value="<?php echo $r['id']; ?>">
                                            <?php if ($r['status'] === 'dipinjam' || $r['status'] === 'terlambat'): ?>
                                            <button name="action" value="mark_return" class="btn btn-outline-info" title="Tandai sebagai Dikembalikan" type="submit" onclick="return confirm('Tandai transaksi sebagai dikembalikan?');" style="border-radius: 0;">
                                                <i class="bi bi-arrow-return-left"></i>
                                            </button>
                                            <?php else: ?>
                                            <button class="btn btn-outline-secondary" disabled style="border-radius: 0;">
                                                <i class="bi bi-arrow-return-left"></i>
                                            </button>
                                            <?php endif; ?>
                                        </form>
                                        <form method="post" style="display:inline">
                                            <input type="hidden" name="rental_id" value="<?php echo $r['id']; ?>">
                                            <button name="action" value="delete_rental" class="btn btn-outline-danger" title="Hapus Transaksi" type="submit" onclick="return confirm('Hapus transaksi ini? Tindakan tidak dapat dibatalkan.');" style="border-radius: 0 4px 4px 0;">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                            <?php endwhile; else: ?>
                            <tr><td colspan="9" class="text-center py-5">
                                <i class="bi bi-inbox" style="font-size: 48px; opacity: 0.3; display: block; margin-bottom: 10px;"></i>
                                <p class="text-muted mb-0">Belum ada transaksi.</p>
                            </td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

    </main>

    <script>
    function toggleAllCheckboxes(selectAllCheckbox) {
        const checkboxes = document.querySelectorAll('.transaction-checkbox');
        checkboxes.forEach(checkbox => {
            checkbox.checked = selectAllCheckbox.checked;
        });
        updateBulkForm();
    }

    function updateBulkForm() {
        const checkboxes = document.querySelectorAll('.transaction-checkbox:checked');
        const bulkForm = document.getElementById('bulk-form');
        const selectedCount = document.getElementById('selected-count');
        const selectAllCheckbox = document.getElementById('select-all');

        if (checkboxes.length > 0) {
            bulkForm.style.display = 'block';
            selectedCount.style.display = 'inline-block';
            selectedCount.textContent = checkboxes.length + ' dipilih';
            
            // Clear hidden inputs and add selected IDs
            let existingInputs = bulkForm.querySelectorAll('input[name="rental_ids[]"]');
            existingInputs.forEach(input => input.remove());
            
            checkboxes.forEach(checkbox => {
                let input = document.createElement('input');
                input.type = 'hidden';
                input.name = 'rental_ids[]';
                input.value = checkbox.value;
                bulkForm.appendChild(input);
            });
        } else {
            bulkForm.style.display = 'none';
            selectedCount.style.display = 'none';
        }

        // Update select-all checkbox state
        const allCheckboxes = document.querySelectorAll('.transaction-checkbox');
        selectAllCheckbox.checked = allCheckboxes.length > 0 && allCheckboxes.length === checkboxes.length;
    }

    function clearAllCheckboxes() {
        document.querySelectorAll('.transaction-checkbox').forEach(checkbox => {
            checkbox.checked = false;
        });
        document.getElementById('select-all').checked = false;
        updateBulkForm();
    }
    </script>

<?php include __DIR__ . '/../inc/admin_footer.php'; ?>
