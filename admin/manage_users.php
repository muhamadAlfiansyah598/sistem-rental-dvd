<?php
require_once '../inc/config.php';
checkRole(['admin']);

// ================================
// PROSES HAPUS USER
// ================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'], $_POST['id']) && $_POST['action'] === 'delete') {
    $id = intval($_POST['id']);

    // Cegah hapus user yang sedang login
    if ($id === ($_SESSION['user_id'] ?? 0)) {
        $dbError = 'Tidak dapat menghapus pengguna yang sedang login.';
    } else {

        // Cek apakah user masih memiliki data rental
        $cek = mysqli_prepare($conn, "SELECT COUNT(*) FROM rentals WHERE user_id = ?");
        mysqli_stmt_bind_param($cek, 'i', $id);
        mysqli_stmt_execute($cek);
        mysqli_stmt_bind_result($cek, $totalRental);
        mysqli_stmt_fetch($cek);
        mysqli_stmt_close($cek);

        if ($totalRental > 0) {
            $dbError = 'User tidak dapat dihapus karena masih memiliki data rental.';
        } else {
            $stmt = mysqli_prepare($conn, "DELETE FROM users WHERE id = ?");
            mysqli_stmt_bind_param($stmt, 'i', $id);

            if (mysqli_stmt_execute($stmt)) {
                redirect('manage_users.php?msg=' . urlencode('Pengguna berhasil dihapus'));
            } else {
                $dbError = mysqli_error($conn);
            }
        }
    }
}

// ================================
// AMBIL DATA USER
// ================================
$res = mysqli_query($conn, "
    SELECT id, username, full_name, email, role, created_at
    FROM users
    ORDER BY created_at DESC
");

if (!$res) {
    $dbError = mysqli_error($conn);
}
?>

<?php
include __DIR__ . '/../inc/admin_header.php';
include __DIR__ . '/../inc/admin_sidebar.php';
?>

<main class="col-md-9 ms-sm-auto col-lg-10 px-md-4 content">

    <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
        <h1 class="h2">Kelola Pengguna</h1>
        <a href="../register.php" class="btn btn-success">
            <i class="bi bi-plus-circle"></i> Daftar User
        </a>
    </div>

    <?php if (isset($_GET['msg'])): ?>
        <div class="alert alert-success">
            <?= htmlspecialchars($_GET['msg']); ?>
        </div>
    <?php endif; ?>

    <?php if (isset($dbError)): ?>
        <div class="alert alert-danger">
            <?= htmlspecialchars($dbError); ?>
        </div>
    <?php endif; ?>

    <div class="card shadow-sm">
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead class="table-dark">
                        <tr>
                            <th>No.</th>
                            <th>Username</th>
                            <th>Nama</th>
                            <th>Email</th>
                            <th>Role</th>
                            <th>Dibuat</th>
                            <th width="120">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>

                    <?php if ($res && mysqli_num_rows($res) > 0): ?>
                        <?php $no = 1; while ($u = mysqli_fetch_assoc($res)): ?>
                        <tr>
                            <td>#<?= $no++; ?></td>
                            <td><?= htmlspecialchars($u['username']); ?></td>
                            <td><?= htmlspecialchars($u['full_name']); ?></td>
                            <td><?= htmlspecialchars($u['email']); ?></td>
                            <td><?= htmlspecialchars($u['role']); ?></td>
                            <td><?= date('d/m/Y', strtotime($u['created_at'])); ?></td>
                            <td>
                                <a href="edit_user.php?id=<?= $u['id']; ?>" class="btn btn-sm btn-warning">
                                    <i class="bi bi-pencil"></i>
                                </a>

                                <form method="post" action="" class="d-inline"
                                      onsubmit="return confirm('Yakin ingin menghapus user ini?')">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?= $u['id']; ?>">
                                    <button type="submit" class="btn btn-sm btn-danger">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </form>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="7" class="text-center">Tidak ada data pengguna</td>
                        </tr>
                    <?php endif; ?>

                    </tbody>
                </table>
            </div>
        </div>
    </div>

</main>

<?php include __DIR__ . '/../inc/admin_footer.php'; ?>
