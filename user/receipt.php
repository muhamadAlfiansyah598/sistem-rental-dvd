<?php
require_once __DIR__ . '/../inc/config.php';
checkRole(['user']);

$rental_id = intval($_GET['rental_id'] ?? 0);
if (!$rental_id) {
    redirect('user/my_rentals.php?msg=' . urlencode('ID struk tidak valid'));
}

$user_id = $_SESSION['user_id'];

$sql = "SELECT r.*, d.title AS dvd_title, d.rental_price, u.full_name, u.email
        FROM rentals r
        LEFT JOIN dvds d ON r.dvd_id = d.id
        LEFT JOIN users u ON r.user_id = u.id
        WHERE r.id = ? AND r.user_id = ?
        LIMIT 1";
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, 'ii', $rental_id, $user_id);
mysqli_stmt_execute($stmt);
$res = mysqli_stmt_get_result($stmt);
$rental = mysqli_fetch_assoc($res);

if (!$rental) {
    redirect('user/my_rentals.php?msg=' . urlencode('Struk tidak ditemukan atau tidak berhak mengakses'));
}

// Format data
$rental_date = date('d/m/Y H:i', strtotime($rental['rental_date']));
$due_date = date('d/m/Y', strtotime($rental['due_date']));
$total_cost = number_format($rental['total_cost'] ?? 0, 0, ',', '.');
$status = ucfirst($rental['status']);

$autoPrint = isset($_GET['auto_print']) && $_GET['auto_print'] == '1';
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Struk Pembayaran #<?php echo htmlspecialchars($rental_id); ?> - RentalDVD</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { font-family: Arial, sans-serif; background-color: #f4f6fb; }
        .receipt-box { max-width: 720px; margin: 30px auto; background: white; border-radius: 10px; box-shadow: 0 2px 14px rgba(0,0,0,0.08); }
        .receipt-header { border-bottom: 1px solid #dee2e6; padding: 20px; }
        .receipt-body { padding: 20px; }
        .receipt-footer { border-top: 1px solid #dee2e6; padding: 20px; text-align: center; color: #6c757d; font-size: 0.9rem; }
        .no-print { margin: 16px; }
        @media print { .no-print { display: none !important; } }
    </style>
</head>
<body>
<div class="container">
    <div class="no-print d-flex justify-content-end">
        <a href="?rental_id=<?php echo urlencode($rental_id); ?>&auto_print=1" class="btn btn-primary btn-sm me-2">Auto Cetak</a>
        <button onclick="window.print();" class="btn btn-success btn-sm">Cetak Struk</button>
    </div>
    <div class="receipt-box">
        <div class="receipt-header">
            <h3 class="mb-1">Struk Pembayaran Rental DVD</h3>
            <p class="text-muted mb-0">Nomor Struk: <strong>#<?php echo htmlspecialchars($rental_id); ?></strong></p>
            <p class="text-muted mb-0">Tanggal Transaksi: <strong><?php echo $rental_date; ?></strong></p>
        </div>
        <div class="receipt-body">
            <div class="row mb-3">
                <div class="col-md-6">
                    <p class="mb-1"><strong>Pelanggan:</strong> <?php echo htmlspecialchars($rental['full_name'] ?? ''); ?></p>
                    <p class="mb-1"><strong>Email:</strong> <?php echo htmlspecialchars($rental['email'] ?? ''); ?></p>
                </div>
                <div class="col-md-6">
                    <p class="mb-1"><strong>Status:</strong> <?php echo htmlspecialchars($status); ?></p>
                    <p class="mb-1"><strong>Diperbarui:</strong> <?php echo date('d/m/Y H:i', strtotime($rental['created_at'] ?? $rental_date)); ?></p>
                </div>
            </div>
            <h5 class="mb-3">Detail DVD</h5>
            <table class="table table-sm">
                <tbody>
                    <tr>
                        <td><strong>Judul</strong></td>
                        <td><?php echo htmlspecialchars($rental['dvd_title'] ?? ''); ?></td>
                    </tr>
                    <tr>
                        <td><strong>Tanggal Pinjam</strong></td>
                        <td><?php echo $rental_date; ?></td>
                    </tr>
                    <tr>
                        <td><strong>Jatuh Tempo</strong></td>
                        <td><?php echo $due_date; ?></td>
                    </tr>
                    <tr>
                        <td><strong>Harga per Hari</strong></td>
                        <td>Rp <?php echo number_format($rental['rental_price'] ?? 0, 0, ',', '.'); ?></td>
                    </tr>
                    <tr>
                        <td><strong>Total Biaya</strong></td>
                        <td>Rp <?php echo $total_cost; ?></td>
                    </tr>
                </tbody>
            </table>
        </div>
        <div class="receipt-footer">
            Terima kasih telah menggunakan RentalDVD. Simpan struk ini sebagai bukti transaksi.
        </div>
    </div>
</div>

<?php if ($autoPrint): ?>
<script>window.addEventListener('load', function() { window.print(); });</script>
<?php endif; ?>
</body>
</html>
