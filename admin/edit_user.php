<?php
require_once __DIR__ . '/../inc/config.php';
checkRole(['admin']);

$id = intval($_GET['id'] ?? 0);
if (!$id) redirect('admin/manage_users.php');

$res = mysqli_query($conn, "SELECT * FROM users WHERE id = $id LIMIT 1");
if (!$res || mysqli_num_rows($res) == 0) {
    redirect('admin/manage_users.php?msg=' . urlencode('Pengguna tidak ditemukan'));
}
$user = mysqli_fetch_assoc($res);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $full_name = sanitize($_POST['full_name'] ?? '');
    $email = sanitize($_POST['email'] ?? '');
    $role = in_array($_POST['role'] ?? '', ['admin','karyawan','user']) ? $_POST['role'] : 'user';
    $phone = sanitize($_POST['phone'] ?? '');
    $address = sanitize($_POST['address'] ?? '');

    // Optional password change
    if (!empty($_POST['password'])) {
        $passwordHash = hashPassword($_POST['password']);
        $stmt = mysqli_prepare($conn, "UPDATE users SET full_name=?, email=?, role=?, phone=?, address=?, password=? WHERE id = ?");
        mysqli_stmt_bind_param($stmt, 'ssssssi', $full_name, $email, $role, $phone, $address, $passwordHash, $id);
    } else {
        $stmt = mysqli_prepare($conn, "UPDATE users SET full_name=?, email=?, role=?, phone=?, address=? WHERE id = ?");
        mysqli_stmt_bind_param($stmt, 'sssssi', $full_name, $email, $role, $phone, $address, $id);
    }

    if (mysqli_stmt_execute($stmt)) {
        redirect('admin/manage_users.php?msg=' . urlencode('Pengguna berhasil diperbarui'));
    } else {
        $dbError = mysqli_error($conn);
    }
}

include __DIR__ . '/../inc/admin_header.php'; include __DIR__ . '/../inc/admin_sidebar.php';
?>

    <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4 content">
        <div class="d-flex justify-content-between align-items-center pt-3 pb-2 mb-3 border-bottom">
            <h1 class="h2">Edit Pengguna</h1>
            <a href="manage_users.php" class="btn btn-secondary">Kembali</a>
        </div>

        <?php if (isset($dbError)): ?>
        <div class="alert alert-danger"><?php echo htmlspecialchars($dbError); ?></div>
        <?php endif; ?>

        <div class="card">
            <div class="card-body">
                <form method="post">
                    <div class="mb-3">
                        <label class="form-label">Nama Lengkap</label>
                        <input class="form-control" name="full_name" required value="<?php echo htmlspecialchars($user['full_name'] ?? '', ENT_QUOTES, 'UTF-8'); ?>">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Email</label>
                        <input class="form-control" name="email" type="email" required value="<?php echo htmlspecialchars((string)($user['email'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Role</label>
                        <select name="role" class="form-select">
                            <option value="user" <?php if(($user['role'] ?? '') == 'user') echo 'selected'; ?>>User</option>
                            <option value="karyawan" <?php if(($user['role'] ?? '') == 'karyawan') echo 'selected'; ?>>Karyawan</option>
                            <option value="admin" <?php if(($user['role'] ?? '') == 'admin') echo 'selected'; ?>>Admin</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Telepon</label>
                        <input class="form-control" name="phone" value="<?php echo htmlspecialchars((string)($user['phone'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Alamat</label>
                        <textarea name="address" class="form-control"><?php echo htmlspecialchars((string)($user['address'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></textarea>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Password baru (kosongkan jika tidak ingin mengganti)</label>
                        <input class="form-control" name="password" type="password">
                    </div>

                    <button class="btn btn-primary" type="submit">Simpan Perubahan</button>
                </form>
            </div>
        </div>
    </main>

<?php include __DIR__ . '/../inc/admin_footer.php'; ?>