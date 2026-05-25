<?php
require_once __DIR__ . '/../inc/config.php';
checkRole(['admin']);

include __DIR__ . '/../inc/admin_header.php';
include __DIR__ . '/../inc/admin_sidebar.php';
?>

<!-- Main Content -->
<main class="col-md-9 ms-sm-auto col-lg-10 px-md-4 content">

    <!-- Topbar -->
    <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
        <h1 class="h2">Dashboard Admin</h1>
        <div class="btn-toolbar mb-2 mb-md-0">
            <span class="badge bg-primary">
                <i class="bi bi-person"></i>
                <?php echo htmlspecialchars($_SESSION['full_name'] ?? 'Admin', ENT_QUOTES, 'UTF-8'); ?>
            </span>
        </div>
    </div>

    <!-- Statistik -->
    <div class="row">

        <!-- Total DVD -->
        <div class="col-md-3 mb-4">
            <div class="card bg-primary text-white">
                <div class="card-body d-flex justify-content-between">
                    <div>
                        <h5>Total DVD</h5>
                        <h2>
                            <?php
                            $q = mysqli_query($conn, "SELECT COUNT(*) total FROM dvds");
                            $d = mysqli_fetch_assoc($q);
                            echo $d['total'] ?? 0;
                            ?>
                        </h2>
                    </div>
                    <i class="bi bi-disc fs-1"></i>
                </div>
            </div>
        </div>

        <!-- Pengguna -->
        <div class="col-md-3 mb-4">
            <div class="card bg-success text-white">
                <div class="card-body d-flex justify-content-between">
                    <div>
                        <h5>Pengguna</h5>
                        <h2>
                            <?php
                            $q = mysqli_query($conn, "SELECT COUNT(*) total FROM users WHERE role='user'");
                            $d = mysqli_fetch_assoc($q);
                            echo $d['total'] ?? 0;
                            ?>
                        </h2>
                    </div>
                    <i class="bi bi-people fs-1"></i>
                </div>
            </div>
        </div>

        <!-- Peminjaman Aktif -->
        <div class="col-md-3 mb-4">
            <div class="card bg-warning text-dark">
                <div class="card-body d-flex justify-content-between">
                    <div>
                        <h5>Peminjaman Aktif</h5>
                        <h2>
                            <?php
                            $q = mysqli_query($conn, "SELECT COUNT(*) total FROM rentals WHERE status='dipinjam'");
                            $d = mysqli_fetch_assoc($q);
                            echo $d['total'] ?? 0;
                            ?>
                        </h2>
                    </div>
                    <i class="bi bi-arrow-left-right fs-1"></i>
                </div>
            </div>
        </div>

        <!-- Pendapatan -->
        <div class="col-md-3 mb-4">
            <div class="card bg-info text-white">
                <div class="card-body d-flex justify-content-between">
                    <div>
                        <h5>Pendapatan Bulan Ini</h5>
                        <h2>
                            <?php
                            $bulan = date('m');
                            $q = mysqli_query($conn, "SELECT SUM(total_cost) total FROM rentals WHERE MONTH(rental_date)='$bulan'");
                            $d = mysqli_fetch_assoc($q);
                            echo 'Rp ' . number_format($d['total'] ?? 0, 0, ',', '.');
                            ?>
                        </h2>
                    </div>
                    <i class="bi bi-cash fs-1"></i>
                </div>
            </div>
        </div>

    </div>

    <!-- Peminjaman Terbaru -->
    <div class="card">
        <div class="card-header">
            <h5><i class="bi bi-clock-history"></i> Peminjaman Terbaru</h5>
        </div>
        <div class="card-body table-responsive">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>No.</th>
                        <th>DVD</th>
                        <th>Peminjam</th>
                        <th>Tanggal</th>
                        <th>Jatuh Tempo</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $sql = "SELECT r.*, d.title, u.full_name
                            FROM rentals r
                            JOIN dvds d ON r.dvd_id = d.id
                            JOIN users u ON r.user_id = u.id
                            ORDER BY r.created_at DESC LIMIT 10";

                    $result = mysqli_query($conn, $sql);

                    if ($result && mysqli_num_rows($result) > 0) : $no = 1;
                        while ($row = mysqli_fetch_assoc($result)) :
                            $badge = 'bg-secondary';
                            if ($row['status'] == 'dipinjam') $badge = 'bg-primary';
                            if ($row['status'] == 'terlambat') $badge = 'bg-danger';
                            if ($row['status'] == 'dikembalikan') $badge = 'bg-success';
                    ?>
                    <tr>
                        <td>#<?= $no++; ?></td>
                        <td><?= $row['title']; ?></td>
                        <td><?= $row['full_name']; ?></td>
                        <td><?= date('d/m/Y', strtotime($row['rental_date'])); ?></td>
                        <td><?= date('d/m/Y', strtotime($row['due_date'])); ?></td>
                        <td>
                            <span class="badge <?= $badge; ?>">
                                <?= $row['status']; ?>
                            </span>
                        </td>
                    </tr>
                    <?php
                        endwhile;
                    else :
                    ?>
                    <tr>
                        <td colspan="6" class="text-center text-muted">
                            Belum ada data peminjaman
                        </td>
                    </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

</main>

<?php include __DIR__ . '/../inc/admin_footer.php'; ?>
                        