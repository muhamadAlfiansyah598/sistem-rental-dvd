<?php
require_once __DIR__ . '/../inc/config.php';
checkRole(['admin']);

// Gather data
$totals = [];
$res = mysqli_query($conn, "SELECT COUNT(*) as total FROM dvds"); if ($res) { $totals['dvds'] = mysqli_fetch_assoc($res)['total']; } else { $totals['dvds'] = 0; }
$res = mysqli_query($conn, "SELECT COUNT(*) as total FROM users WHERE role = 'user'"); if ($res) { $totals['users'] = mysqli_fetch_assoc($res)['total']; } else { $totals['users'] = 0; }
$res = mysqli_query($conn, "SELECT COUNT(*) as total FROM rentals WHERE status = 'dipinjam'"); if ($res) { $totals['active_rentals'] = mysqli_fetch_assoc($res)['total']; } else { $totals['active_rentals'] = 0; }
$month = date('m');
$res = mysqli_query($conn, "SELECT SUM(total_cost) as total FROM rentals WHERE MONTH(rental_date) = $month"); if ($res) { $totals['revenue_month'] = mysqli_fetch_assoc($res)['total'] ?? 0; } else { $totals['revenue_month'] = 0; }

// Recent rentals (for detail)
$sql = "SELECT r.id, d.title, u.full_name, r.rental_date, r.due_date, r.total_cost, r.status
        FROM rentals r
        LEFT JOIN dvds d ON r.dvd_id = d.id
        LEFT JOIN users u ON r.user_id = u.id
        ORDER BY r.created_at DESC LIMIT 100";
$rentals = mysqli_query($conn, $sql);

// Optional auto-print
$autoPrint = isset($_GET['auto_print']) && $_GET['auto_print'] == '1';
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Laporan - RentalDVD</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif; }
        .report-header { margin-bottom: 20px; }
        .report-card { padding: 12px; border: 1px solid #e9ecef; border-radius: 6px; }
        table { font-size: 13px; }

        /* Print-specific styles */
        @media print {
            .no-print { display: none !important; }
            .report-card { box-shadow: none; border: none; }
            body { -webkit-print-color-adjust: exact; }
        }
    </style>
</head>
<body>
<div class="container my-3">
    <div class="d-flex justify-content-between align-items-center report-header">
        <div>
            <h3>Laporan Sistem - RentalDVD</h3>
            <div class="text-muted">Dicetak: <?php echo date('d/m/Y H:i'); ?></div>
        </div>
        <div class="no-print">
            <a href="#" onclick="window.print();return false;" class="btn btn-primary">Cetak / Simpan PDF</a>
        </div>
    </div>

    <div class="row mb-3">
        <div class="col-3">
            <div class="report-card text-center">
                <h6>Total DVD</h6>
                <h4><?php echo (int)$totals['dvds']; ?></h4>
            </div>
        </div>
        <div class="col-3">
            <div class="report-card text-center">
                <h6>Pengguna</h6>
                <h4><?php echo (int)$totals['users']; ?></h4>
            </div>
        </div>
        <div class="col-3">
            <div class="report-card text-center">
                <h6>Peminjaman Aktif</h6>
                <h4><?php echo (int)$totals['active_rentals']; ?></h4>
            </div>
        </div>
        <div class="col-3">
            <div class="report-card text-center">
                <h6>Pendapatan Bulan Ini</h6>
                <h4>Rp <?php echo number_format($totals['revenue_month'] ?? 0, 0, ',', '.'); ?></h4>
            </div>
        </div>
    </div>

    <div class="card mb-4">
        <div class="card-header">
            <strong>Transaksi Terbaru</strong>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-sm table-bordered">
                    <thead>
                        <tr>
                            <th>#ID</th>
                            <th>DVD</th>
                            <th>Peminjam</th>
                            <th>Tanggal Pinjam</th>
                            <th>Jatuh Tempo</th>
                            <th>Total</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($rentals && mysqli_num_rows($rentals) > 0): while($r = mysqli_fetch_assoc($rentals)): ?>
                        <tr>
                            <td>#<?php echo htmlspecialchars($r['id']); ?></td>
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

    <div class="text-muted text-small">Sistem Rental DVD &middot; Laporan singkat</div>
</div>

<?php if ($autoPrint): ?>
<script>
    // Auto print when opened via the special link
    window.addEventListener('load', function(){
        window.print();
        // Optional: close window after printing (commented out to avoid closing manual prints)
        // setTimeout(function(){ window.close(); }, 500);
    });
</script>
<?php endif; ?>
</body>
</html>
