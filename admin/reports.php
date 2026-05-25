<?php
require_once '../inc/config.php';
checkRole(['admin']);

// Gather summary safely
$totals = [];
$res = mysqli_query($conn, "SELECT COUNT(*) as total FROM dvds"); if ($res) { $totals['dvds'] = mysqli_fetch_assoc($res)['total']; } else { $totals['dvds'] = 0; }
$res = mysqli_query($conn, "SELECT COUNT(*) as total FROM users WHERE role = 'user'"); if ($res) { $totals['users'] = mysqli_fetch_assoc($res)['total']; } else { $totals['users'] = 0; }
$res = mysqli_query($conn, "SELECT COUNT(*) as total FROM rentals WHERE status = 'dipinjam'"); if ($res) { $totals['active_rentals'] = mysqli_fetch_assoc($res)['total']; } else { $totals['active_rentals'] = 0; }
$month = date('m');
$res = mysqli_query($conn, "SELECT SUM(total_cost) as total FROM rentals WHERE MONTH(rental_date) = $month"); if ($res) { $totals['revenue_month'] = mysqli_fetch_assoc($res)['total'] ?? 0; } else { $totals['revenue_month'] = 0; }

// Riwayat laporan / transaksi terbaru
$rentals = mysqli_query($conn, "SELECT r.id, d.title, u.full_name, r.rental_date, r.due_date, r.total_cost, r.status
    FROM rentals r
    LEFT JOIN dvds d ON r.dvd_id = d.id
    LEFT JOIN users u ON r.user_id = u.id
    ORDER BY r.created_at DESC LIMIT 100");
?>
<?php include __DIR__ . '/../inc/admin_header.php'; include __DIR__ . '/../inc/admin_sidebar.php'; ?>

    <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4 content">
        <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
            <h1 class="h2">Laporan</h1>
            <div>
                <a href="reports_print.php?auto_print=1" target="_blank" class="btn btn-outline-primary">
                    <i class="bi bi-printer"></i> Cetak / Simpan sebagai PDF
                </a>
            </div>
        </div>

        <div class="row">
            <div class="col-md-3">
                <div class="card p-3">
                    <h5>Total DVD</h5>
                    <h3><?php echo (int)$totals['dvds']; ?></h3>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card p-3">
                    <h5>Pengguna</h5>
                    <h3><?php echo (int)$totals['users']; ?></h3>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card p-3">
                    <h5>Peminjaman Aktif</h5>
                    <h3><?php echo (int)$totals['active_rentals']; ?></h3>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card p-3">
                    <h5>Pendapatan Bulan Ini</h5>
                    <h3>Rp <?php echo number_format($totals['revenue_month'] ?? 0, 0, ',', '.'); ?></h3>
                </div>
            </div>
        </div>

        <div class="card mt-4">
            <div class="card-header">
                <strong>Riwayat Laporan / Transaksi Terbaru</strong>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-sm table-bordered">
                        <thead>
                            <tr>
                                <th>Nomor</th>
                                <th>DVD</th>
                                <th>Peminjam</th>
                                <th>Tanggal Pinjam</th>
                                <th>Jatuh Tempo</th>
                                <th>Total</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($rentals && mysqli_num_rows($rentals) > 0): $nomor = 1; while($r = mysqli_fetch_assoc($rentals)): ?>
                            <tr>
                                <td><?php echo $nomor++; ?></td>
                                <td><?php echo htmlspecialchars($r['title']); ?></td>
                                <td><?php echo htmlspecialchars($r['full_name']); ?></td>
                                <td><?php echo date('d/m/Y', strtotime($r['rental_date'])); ?></td>
                                <td><?php echo date('d/m/Y', strtotime($r['due_date'])); ?></td>
                                <td>Rp <?php echo number_format($r['total_cost'] ?? 0, 0, ',', '.'); ?></td>
                                <td><?php echo htmlspecialchars($r['status']); ?></td>
                            </tr>
                            <?php endwhile; else: ?>
                            <tr><td colspan="7" class="text-center">Tidak ada transaksi.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

    </main>

<?php include __DIR__ . '/../inc/admin_footer.php'; ?>
