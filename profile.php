<?php
require_once 'inc/config.php';
if (!isLoggedIn()) redirect('login.php');

// Ensure avatar column exists (safe migration)
$check = mysqli_query($conn, "SELECT COUNT(*) as c FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = '" . DB_NAME . "' AND TABLE_NAME = 'users' AND COLUMN_NAME = 'avatar'");
if ($check) {
    $col = mysqli_fetch_assoc($check)['c'] ?? 0;
    if (!$col) {
        mysqli_query($conn, "ALTER TABLE users ADD COLUMN avatar VARCHAR(255) DEFAULT NULL");
    }
}

// Prepare user info from DB to get latest fields
$userId = $_SESSION['user_id'];
$res = mysqli_query($conn, "SELECT * FROM users WHERE id = " . intval($userId) . " LIMIT 1");
if ($res && mysqli_num_rows($res) > 0) {
    $user = mysqli_fetch_assoc($res);
} else {
    // fallback to session info
    $user = getUserInfo();
}

// Dashboard link by role
$dashboardLink = 'user/dashboard.php';
if (isset($_SESSION['role'])) {
    if ($_SESSION['role'] === 'admin') $dashboardLink = 'admin/dashboard.php';
    if ($_SESSION['role'] === 'karyawan') $dashboardLink = 'karyawan/dashboard.php';
}

$errors = [];
$success = null;

// Handle profile actions (save avatar, delete avatar, update profile)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? 'update_profile';

    // DELETE avatar
    if ($action === 'delete_avatar') {
        $currentAvatar = $user['avatar'] ?? null;
        if ($currentAvatar) {
            $path = __DIR__ . '/assets/uploads/avatars/' . $currentAvatar;
            if (file_exists($path)) @unlink($path);
        }
        $stmt = mysqli_prepare($conn, "UPDATE users SET avatar = NULL WHERE id = ?");
        mysqli_stmt_bind_param($stmt, 'i', $userId);
        if (mysqli_stmt_execute($stmt)) {
            $_SESSION['avatar'] = null;
            $success = 'Avatar berhasil dihapus.';
            $res = mysqli_query($conn, "SELECT * FROM users WHERE id = " . intval($userId) . " LIMIT 1");
            if ($res && mysqli_num_rows($res) > 0) $user = mysqli_fetch_assoc($res);
        } else {
            $errors[] = 'Gagal menghapus avatar: ' . mysqli_error($conn);
        }

    // SAVE avatar only
    } elseif ($action === 'save_avatar') {
        $avatarFilename = $user['avatar'] ?? null;
        if (isset($_FILES['avatar']) && $_FILES['avatar']['error'] !== UPLOAD_ERR_NO_FILE) {
            if ($_FILES['avatar']['error'] === UPLOAD_ERR_OK) {
                $finfo = finfo_open(FILEINFO_MIME_TYPE);
                $mime = finfo_file($finfo, $_FILES['avatar']['tmp_name']);
                finfo_close($finfo);
                $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/gif' => 'gif'];
                if (!array_key_exists($mime, $allowed)) {
                    $errors[] = 'Format avatar tidak didukung (hanya JPG/PNG/GIF).';
                } elseif ($_FILES['avatar']['size'] > 2 * 1024 * 1024) {
                    $errors[] = 'Ukuran avatar maksimal 2MB.';
                } else {
                    $ext = $allowed[$mime];
                    $uploadDir = __DIR__ . '/assets/uploads/avatars';
                    if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);
                    $avatarFilename = 'user_' . $userId . '_' . time() . '.' . $ext;
                    $dest = $uploadDir . '/' . $avatarFilename;
                    if (!move_uploaded_file($_FILES['avatar']['tmp_name'], $dest)) {
                        $errors[] = 'Gagal menyimpan file avatar.';
                    }
                }
            } else {
                $errors[] = 'Error saat mengupload avatar (kode: ' . $_FILES['avatar']['error'] . ').';
            }
        } else {
            $errors[] = 'Tidak ada file avatar yang dipilih.';
        }

        if (empty($errors)) {
            $stmt = mysqli_prepare($conn, "UPDATE users SET avatar = ? WHERE id = ?");
            mysqli_stmt_bind_param($stmt, 'si', $avatarFilename, $userId);
            if (mysqli_stmt_execute($stmt)) {
                $_SESSION['avatar'] = $avatarFilename;
                // immediately redirect to dashboard so updated avatar reflects there
                redirect($dashboardLink);
                exit;
            } else {
                $errors[] = 'Gagal menyimpan avatar: ' . mysqli_error($conn);
            }
        }

    // DELETE wallpaper (admin only)
    } elseif ($action === 'delete_wallpaper' && (($_SESSION['role'] ?? '') === 'admin')) {
        $uploadDir = __DIR__ . '/assets/uploads/wallpapers';
        $pattern = $uploadDir . '/login_background.*';
        foreach (glob($pattern) as $file) {
            if (file_exists($file)) @unlink($file);
        }
        $success = 'Wallpaper login berhasil dihapus.';

    // DELETE QR Dana (admin only)
    } elseif ($action === 'delete_qr_dana' && (($_SESSION['role'] ?? '') === 'admin')) {
        $qrPath = __DIR__ . '/assets/qr_dana.png';
        if (file_exists($qrPath)) @unlink($qrPath);
        $success = 'QR Code Dana berhasil dihapus.';

    // SAVE QR Dana (admin only)
    } elseif ($action === 'save_qr_dana' && (($_SESSION['role'] ?? '') === 'admin')) {
        if (isset($_FILES['qr_dana']) && $_FILES['qr_dana']['error'] !== UPLOAD_ERR_NO_FILE) {
            if ($_FILES['qr_dana']['error'] === UPLOAD_ERR_OK) {
                $finfo = finfo_open(FILEINFO_MIME_TYPE);
                $mime = finfo_file($finfo, $_FILES['qr_dana']['tmp_name']);
                finfo_close($finfo);
                $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
                if (!array_key_exists($mime, $allowed)) {
                    $errors[] = 'Format QR Dana tidak didukung (JPG/PNG/WEBP).';
                } elseif ($_FILES['qr_dana']['size'] > 2 * 1024 * 1024) {
                    $errors[] = 'Ukuran QR Dana maksimal 2MB.';
                } else {
                    $uploadDir = __DIR__ . '/assets';
                    if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);
                    $filename = 'qr_dana.png';
                    $dest = $uploadDir . '/' . $filename;
                    if (!move_uploaded_file($_FILES['qr_dana']['tmp_name'], $dest)) {
                        $errors[] = 'Gagal menyimpan file QR Dana.';
                    } else {
                        $success = 'QR Code Dana berhasil disimpan.';
                    }
                }
            } else {
                $errors[] = 'Error saat mengupload QR Dana (kode: ' . $_FILES['qr_dana']['error'] . ').';
            }
        } else {
            $errors[] = 'Tidak ada file QR Dana yang dipilih.';
        }

    // DELETE QR ShopeePay (admin only)
    } elseif ($action === 'delete_qr_shopee' && (($_SESSION['role'] ?? '') === 'admin')) {
        $qrPath = __DIR__ . '/assets/qr_shopee.png';
        if (file_exists($qrPath)) @unlink($qrPath);
        $success = 'QR Code ShopeePay berhasil dihapus.';

    // SAVE QR ShopeePay (admin only)
    } elseif ($action === 'save_qr_shopee' && (($_SESSION['role'] ?? '') === 'admin')) {
        if (isset($_FILES['qr_shopee']) && $_FILES['qr_shopee']['error'] !== UPLOAD_ERR_NO_FILE) {
            if ($_FILES['qr_shopee']['error'] === UPLOAD_ERR_OK) {
                $finfo = finfo_open(FILEINFO_MIME_TYPE);
                $mime = finfo_file($finfo, $_FILES['qr_shopee']['tmp_name']);
                finfo_close($finfo);
                $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
                if (!array_key_exists($mime, $allowed)) {
                    $errors[] = 'Format QR ShopeePay tidak didukung (JPG/PNG/WEBP).';
                } elseif ($_FILES['qr_shopee']['size'] > 2 * 1024 * 1024) {
                    $errors[] = 'Ukuran QR ShopeePay maksimal 2MB.';
                } else {
                    $uploadDir = __DIR__ . '/assets';
                    if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);
                    $filename = 'qr_shopee.png';
                    $dest = $uploadDir . '/' . $filename;
                    if (!move_uploaded_file($_FILES['qr_shopee']['tmp_name'], $dest)) {
                        $errors[] = 'Gagal menyimpan file QR ShopeePay.';
                    } else {
                        $success = 'QR Code ShopeePay berhasil disimpan.';
                    }
                }
            } else {
                $errors[] = 'Error saat mengupload QR ShopeePay (kode: ' . $_FILES['qr_shopee']['error'] . ').';
            }
        } else {
            $errors[] = 'Tidak ada file QR ShopeePay yang dipilih.';
        }

    // SAVE wallpaper (admin only)
    } elseif ($action === 'save_wallpaper' && (($_SESSION['role'] ?? '') === 'admin')) {
        if (isset($_FILES['wallpaper']) && $_FILES['wallpaper']['error'] !== UPLOAD_ERR_NO_FILE) {
            if ($_FILES['wallpaper']['error'] === UPLOAD_ERR_OK) {
                $finfo = finfo_open(FILEINFO_MIME_TYPE);
                $mime = finfo_file($finfo, $_FILES['wallpaper']['tmp_name']);
                finfo_close($finfo);
                $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
                if (!array_key_exists($mime, $allowed)) {
                    $errors[] = 'Format wallpaper tidak didukung (JPG/PNG/WEBP).';
                } elseif ($_FILES['wallpaper']['size'] > 3 * 1024 * 1024) {
                    $errors[] = 'Ukuran wallpaper maksimal 3MB.';
                } else {
                    $ext = $allowed[$mime];
                    $uploadDir = __DIR__ . '/assets/uploads/wallpapers';
                    if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);
                    // remove existing wallpapers
                    foreach (glob($uploadDir . '/login_background.*') as $f) if (is_file($f)) @unlink($f);
                    $filename = 'login_background.' . $ext;
                    $dest = $uploadDir . '/' . $filename;
                    if (!move_uploaded_file($_FILES['wallpaper']['tmp_name'], $dest)) {
                        $errors[] = 'Gagal menyimpan file wallpaper.';
                    } else {
                        $success = 'Wallpaper login berhasil disimpan.';
                    }
                }
            } else {
                $errors[] = 'Error saat mengupload wallpaper (kode: ' . $_FILES['wallpaper']['error'] . ').';
            }
        } else {
            $errors[] = 'Tidak ada file wallpaper yang dipilih.';
        }

    // UPDATE profile (including optional avatar/password)
    } else {
        $full_name = sanitize($_POST['full_name'] ?? $user['full_name']);
        $email = sanitize($_POST['email'] ?? $user['email']);
        $phone = sanitize($_POST['phone'] ?? $user['phone']);
        $address = sanitize($_POST['address'] ?? $user['address']);

        // Password change optional
        $passwordHash = null;
        if (!empty($_POST['password'])) {
            if (strlen($_POST['password']) < 6) {
                $errors[] = 'Password minimal 6 karakter.';
            } else {
                $passwordHash = hashPassword($_POST['password']);
            }
        }

        // Avatar upload handling (optional during profile save)
        $avatarFilename = $user['avatar'] ?? null;
        if (isset($_FILES['avatar']) && $_FILES['avatar']['error'] !== UPLOAD_ERR_NO_FILE) {
            if ($_FILES['avatar']['error'] === UPLOAD_ERR_OK) {
                $finfo = finfo_open(FILEINFO_MIME_TYPE);
                $mime = finfo_file($finfo, $_FILES['avatar']['tmp_name']);
                finfo_close($finfo);
                $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/gif' => 'gif'];
                if (!array_key_exists($mime, $allowed)) {
                    $errors[] = 'Format avatar tidak didukung (hanya JPG/PNG/GIF).';
                } elseif ($_FILES['avatar']['size'] > 2 * 1024 * 1024) {
                    $errors[] = 'Ukuran avatar maksimal 2MB.';
                } else {
                    $ext = $allowed[$mime];
                    $uploadDir = __DIR__ . '/assets/uploads/avatars';
                    if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);
                    $avatarFilename = 'user_' . $userId . '_' . time() . '.' . $ext;
                    $dest = $uploadDir . '/' . $avatarFilename;
                    if (!move_uploaded_file($_FILES['avatar']['tmp_name'], $dest)) {
                        $errors[] = 'Gagal menyimpan file avatar.';
                    }
                }
            } else {
                $errors[] = 'Error saat mengupload avatar (kode: ' . $_FILES['avatar']['error'] . ').';
            }
        }

        if (empty($errors)) {
            // Build update statement
            if ($passwordHash !== null) {
                $stmt = mysqli_prepare($conn, "UPDATE users SET full_name=?, email=?, phone=?, address=?, avatar=?, password=? WHERE id = ?");
                mysqli_stmt_bind_param($stmt, 'ssssssi', $full_name, $email, $phone, $address, $avatarFilename, $passwordHash, $userId);
            } else {
                $stmt = mysqli_prepare($conn, "UPDATE users SET full_name=?, email=?, phone=?, address=?, avatar=? WHERE id = ?");
                mysqli_stmt_bind_param($stmt, 'sssssi', $full_name, $email, $phone, $address, $avatarFilename, $userId);
            }
            if (mysqli_stmt_execute($stmt)) {
                // Update session values
                $_SESSION['full_name'] = $full_name;
                $_SESSION['username'] = $user['username']; // unchanged
                $_SESSION['role'] = $user['role'];
                $_SESSION['avatar'] = $avatarFilename;

                $success = 'Profil berhasil diperbarui.';
                // Refresh local $user
                $res = mysqli_query($conn, "SELECT * FROM users WHERE id = " . intval($userId) . " LIMIT 1");
                if ($res && mysqli_num_rows($res) > 0) $user = mysqli_fetch_assoc($res);
            } else {
                $errors[] = 'Kesalahan database: ' . mysqli_error($conn);
            }
        }
    }
}

include __DIR__ . '/inc/admin_header.php';
if (isset($_SESSION['role']) && $_SESSION['role'] === 'admin') include __DIR__ . '/inc/admin_sidebar.php';
?>

    <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4 content">
        <div class="pt-3 pb-2 mb-4 border-bottom">
            <h1 class="h2 fw-bold">Profile Saya</h1>
        </div>

        <?php if ($success): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <?php echo htmlspecialchars($success); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
        <?php endif; ?>

        <?php if (!empty($errors)): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <strong>Terjadi Kesalahan:</strong>
            <ul class="mb-0 mt-2">
                <?php foreach($errors as $e): ?><li><?php echo htmlspecialchars($e); ?></li><?php endforeach; ?>
            </ul>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
        <?php endif; ?>

        <!-- Tabs Navigation -->
        <div class="mb-4">
            <ul class="nav nav-tabs" id="profileTabs" role="tablist">
                <li class="nav-item" role="presentation">
                    <button class="nav-link active" id="profile-tab" data-bs-toggle="tab" data-bs-target="#profile-content" type="button" role="tab">
                        <i class="bi bi-person"></i> Profile
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="media-tab" data-bs-toggle="tab" data-bs-target="#media-content" type="button" role="tab">
                        <i class="bi bi-image"></i> Media
                    </button>
                </li>
                <?php if (isset($_SESSION['role']) && $_SESSION['role'] === 'admin'): ?>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="admin-tab" data-bs-toggle="tab" data-bs-target="#admin-content" type="button" role="tab">
                        <i class="bi bi-gear"></i> Admin Settings
                    </button>
                </li>
                <?php endif; ?>
            </ul>
        </div>

        <!-- Tab Content -->
        <div class="tab-content" id="profileTabContent">
            <!-- Profile Tab -->
            <div class="tab-pane fade show active" id="profile-content" role="tabpanel">
                <div class="card border-0 shadow-sm">
                    <div class="card-body p-4">
                        <form method="post" enctype="multipart/form-data">
                            <div class="row g-4">
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label class="form-label fw-semibold">Username</label>
                                        <input class="form-control" value="<?php echo htmlspecialchars($user['username'] ?? '', ENT_QUOTES, 'UTF-8'); ?>" disabled>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label class="form-label fw-semibold">Email</label>
                                        <input class="form-control" name="email" type="email" value="<?php echo htmlspecialchars($user['email'] ?? '', ENT_QUOTES, 'UTF-8'); ?>">
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label class="form-label fw-semibold">Nama Lengkap</label>
                                        <input class="form-control" name="full_name" required value="<?php echo htmlspecialchars($user['full_name'] ?? '', ENT_QUOTES, 'UTF-8'); ?>">
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label class="form-label fw-semibold">Telepon</label>
                                        <input class="form-control" name="phone" value="<?php echo htmlspecialchars($user['phone'] ?? '', ENT_QUOTES, 'UTF-8'); ?>">
                                    </div>
                                </div>
                                <div class="col-12">
                                    <div class="mb-3">
                                        <label class="form-label fw-semibold">Alamat</label>
                                        <textarea class="form-control" name="address" rows="3"><?php echo htmlspecialchars($user['address'] ?? '', ENT_QUOTES, 'UTF-8'); ?></textarea>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label class="form-label fw-semibold">Password Baru</label>
                                        <input class="form-control" name="password" type="password" placeholder="Kosongkan jika tidak ingin mengubah">
                                        <small class="text-muted">Minimal 6 karakter</small>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label class="form-label fw-semibold">&nbsp;</label>
                                        <div class="d-flex gap-2 mt-2">
                                            <button class="btn btn-primary" type="submit">
                                                <i class="bi bi-check-circle"></i> Simpan Perubahan
                                            </button>
                                            <a href="<?php echo htmlspecialchars($dashboardLink, ENT_QUOTES, 'UTF-8'); ?>" class="btn btn-secondary">
                                                <i class="bi bi-arrow-left"></i> Kembali
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            <!-- Media Tab -->
            <div class="tab-pane fade" id="media-content" role="tabpanel">
                <div class="row g-4">
                    <!-- Avatar Card -->
                    <div class="col-md-6">
                        <div class="card border-0 shadow-sm h-100">
                            <div class="card-body p-4 text-center">
                                <div class="mb-3">
                                    <h5 class="card-title fw-bold mb-3">
                                        <i class="bi bi-person-circle text-primary"></i> Avatar Profil
                                    </h5>
                                </div>
                                <?php
                                $avatarPath = $user['avatar'] ? ('assets/uploads/avatars/' . $user['avatar']) : null;
                                if ($avatarPath && file_exists(__DIR__ . '/' . $avatarPath)):
                                ?>
                                    <img id="avatarImg" src="<?php echo htmlspecialchars($avatarPath ?? '', ENT_QUOTES, 'UTF-8'); ?>" alt="Avatar" class="rounded-circle avatar-img mb-3" style="width:150px;height:150px;object-fit:cover;border:4px solid #e9ecef;">
                                <?php else: ?>
                                    <img id="avatarImg" src="data:image/svg+xml;utf8,<svg xmlns='http://www.w3.org/2000/svg' width='150' height='150'><rect width='100%' height='100%' fill='%23dee2e6'/><text x='50%' y='50%' font-size='50' text-anchor='middle' alignment-baseline='central' fill='%236c757d'><?php echo urlencode(substr($user['full_name'],0,1)); ?></text></svg>" class="rounded-circle avatar-img mb-3" alt="Avatar" style="width:150px;height:150px;">
                                <?php endif; ?>
                                <form method="post" enctype="multipart/form-data" class="mt-3">
                                    <div class="mb-3">
                                        <input type="file" name="avatar" accept="image/*" class="form-control form-control-sm" id="avatarInput">
                                        <small class="text-muted d-block mt-2">Maks: 2MB | JPG, PNG, GIF</small>
                                    </div>
                                    <div class="d-grid gap-2">
                                        <button type="submit" name="action" value="save_avatar" id="saveAvatarBtn" class="btn btn-sm btn-primary" disabled>Simpan Avatar</button>
                                        <button type="submit" name="action" value="delete_avatar" id="deleteAvatarBtn" class="btn btn-sm btn-outline-danger" onclick="return confirm('Hapus avatar?');" <?php echo empty($user['avatar']) ? 'disabled' : ''; ?>>Hapus Avatar</button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>

                    <!-- Placeholder for more media options -->
                    <div class="col-md-6">
                        <div class="card border-0 shadow-sm h-100">
                            <div class="card-body p-4 text-center">
                                <div class="mb-3">
                                    <h5 class="card-title fw-bold mb-3">
                                        <i class="bi bi-image text-info"></i> Galeri
                                    </h5>
                                </div>
                                <div class="alert alert-info mb-0">
                                    <small>Fitur galeri akan segera tersedia</small>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Admin Settings Tab -->
            <?php if (isset($_SESSION['role']) && $_SESSION['role'] === 'admin'): ?>
            <div class="tab-pane fade" id="admin-content" role="tabpanel">
                <div class="row g-4">
                    <!-- Wallpaper Card -->
                    <div class="col-lg-4">
                        <div class="card border-0 shadow-sm">
                            <div class="card-body p-4">
                                <h5 class="card-title fw-bold mb-3">
                                    <i class="bi bi-image text-warning"></i> Wallpaper Login
                                </h5>
                                <?php
                                    $wallpaperPath = null;
                                    foreach (glob(__DIR__ . '/assets/uploads/wallpapers/login_background.*') as $wf) {
                                        if (is_file($wf)) { $wallpaperPath = 'assets/uploads/wallpapers/' . basename($wf); break; }
                                    }
                                ?>
                                <div class="mb-3">
                                    <?php if ($wallpaperPath && file_exists(__DIR__ . '/' . $wallpaperPath)): ?>
                                        <img src="<?php echo htmlspecialchars($wallpaperPath, ENT_QUOTES, 'UTF-8'); ?>" class="img-fluid mb-2" style="border-radius:8px; max-height:120px; width:100%; object-fit:cover;">
                                    <?php else: ?>
                                        <div class="mb-2 p-3 text-center bg-light border rounded">
                                            <small class="text-muted">Tidak ada wallpaper</small>
                                        </div>
                                    <?php endif; ?>
                                </div>
                                <form method="post" enctype="multipart/form-data">
                                    <input type="file" name="wallpaper" accept="image/*" class="form-control form-control-sm mb-2" id="wallpaperInput">
                                    <small class="text-muted d-block mb-2">Maks: 3MB | JPG, PNG, WEBP</small>
                                    <div class="d-grid gap-2">
                                        <button type="submit" name="action" value="save_wallpaper" class="btn btn-sm btn-warning" id="saveWallpaperBtn" disabled>Simpan</button>
                                        <button type="submit" name="action" value="delete_wallpaper" class="btn btn-sm btn-outline-danger" id="deleteWallpaperBtn" onclick="return confirm('Hapus wallpaper?');" <?php echo empty($wallpaperPath) ? 'disabled' : ''; ?>>Hapus</button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>

                    <!-- QR Dana Card -->
                    <div class="col-lg-4">
                        <div class="card border-0 shadow-sm">
                            <div class="card-body p-4">
                                <h5 class="card-title fw-bold mb-3">
                                    <i class="bi bi-qr-code text-success"></i> QR Dana
                                </h5>
                                <?php
                                    $qrDanaPath = null;
                                    if (file_exists(__DIR__ . '/assets/qr_dana.png')) {
                                        $qrDanaPath = 'assets/qr_dana.png';
                                    }
                                ?>
                                <div class="mb-3 p-2 bg-light rounded" style="min-height:120px;display:flex;align-items:center;justify-content:center;">
                                    <?php if ($qrDanaPath && file_exists(__DIR__ . '/' . $qrDanaPath)): ?>
                                        <img src="<?php echo htmlspecialchars($qrDanaPath, ENT_QUOTES, 'UTF-8'); ?>" style="max-height:100px;width:auto;">
                                    <?php else: ?>
                                        <small class="text-muted">Belum ada QR</small>
                                    <?php endif; ?>
                                </div>
                                <form method="post" enctype="multipart/form-data">
                                    <input type="file" name="qr_dana" accept="image/*" class="form-control form-control-sm mb-2" id="qrDanaInput">
                                    <small class="text-muted d-block mb-2">Maks: 2MB | JPG, PNG, WEBP</small>
                                    <div class="d-grid gap-2">
                                        <button type="submit" name="action" value="save_qr_dana" class="btn btn-sm btn-success" id="saveQrDanaBtn" disabled>Simpan</button>
                                        <button type="submit" name="action" value="delete_qr_dana" class="btn btn-sm btn-outline-danger" id="deleteQrDanaBtn" onclick="return confirm('Hapus QR Dana?');" <?php echo empty($qrDanaPath) ? 'disabled' : ''; ?>>Hapus</button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>

                    <!-- QR ShopeePay Card -->
                    <div class="col-lg-4">
                        <div class="card border-0 shadow-sm">
                            <div class="card-body p-4">
                                <h5 class="card-title fw-bold mb-3">
                                    <i class="bi bi-qr-code text-danger"></i> QR ShopeePay
                                </h5>
                                <?php
                                    $qrShopeeePath = null;
                                    if (file_exists(__DIR__ . '/assets/qr_shopee.png')) {
                                        $qrShopeeePath = 'assets/qr_shopee.png';
                                    }
                                ?>
                                <div class="mb-3 p-2 bg-light rounded" style="min-height:120px;display:flex;align-items:center;justify-content:center;">
                                    <?php if ($qrShopeeePath && file_exists(__DIR__ . '/' . $qrShopeeePath)): ?>
                                        <img src="<?php echo htmlspecialchars($qrShopeeePath, ENT_QUOTES, 'UTF-8'); ?>" style="max-height:100px;width:auto;">
                                    <?php else: ?>
                                        <small class="text-muted">Belum ada QR</small>
                                    <?php endif; ?>
                                </div>
                                <form method="post" enctype="multipart/form-data">
                                    <input type="file" name="qr_shopee" accept="image/*" class="form-control form-control-sm mb-2" id="qrShopeeInput">
                                    <small class="text-muted d-block mb-2">Maks: 2MB | JPG, PNG, WEBP</small>
                                    <div class="d-grid gap-2">
                                        <button type="submit" name="action" value="save_qr_shopee" class="btn btn-sm btn-danger" id="saveQrShopeeBtn" disabled>Simpan</button>
                                        <button type="submit" name="action" value="delete_qr_shopee" class="btn btn-sm btn-outline-danger" id="deleteQrShopeeBtn" onclick="return confirm('Hapus QR ShopeePay?');" <?php echo empty($qrShopeeePath) ? 'disabled' : ''; ?>>Hapus</button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </main>

    <style>
        .nav-link {
            font-weight: 500;
            color: #6c757d;
            border: none;
            border-bottom: 3px solid transparent;
            transition: all 0.3s ease;
        }
        
        .nav-link:hover {
            color: #0d6efd;
            border-bottom-color: #0d6efd;
        }
        
        .nav-link.active {
            color: #0d6efd;
            border-bottom-color: #0d6efd;
            background-color: transparent;
        }
        
        .card {
            transition: all 0.3s ease;
        }
        
        .card:hover {
            transform: translateY(-2px);
            box-shadow: 0 0.5rem 1rem rgba(0, 0, 0, 0.15) !important;
        }
        
        .form-control, .form-control-sm {
            border: 1px solid #dee2e6;
            transition: all 0.2s ease;
        }
        
        .form-control:focus, .form-control-sm:focus {
            border-color: #0d6efd;
            box-shadow: 0 0 0 0.2rem rgba(13, 110, 253, 0.25);
        }
        
        .btn {
            font-weight: 500;
            border-radius: 6px;
            transition: all 0.2s ease;
        }
        
        .btn:hover {
            transform: translateY(-1px);
        }
    </style>

    <script>
    document.addEventListener('DOMContentLoaded', function(){
        var avatarInput = document.getElementById('avatarInput');
        var saveBtn = document.getElementById('saveAvatarBtn');
        var deleteBtn = document.getElementById('deleteAvatarBtn');
        var avatarImg = document.getElementById('avatarImg');
        var originalSrc = avatarImg ? avatarImg.src : '';

        if(avatarInput){
            avatarInput.addEventListener('change', function(){
                if(avatarInput.files && avatarInput.files.length){
                    saveBtn.disabled = false;
                    var file = avatarInput.files[0];
                    // preview
                    var url = URL.createObjectURL(file);
                    if(avatarImg) avatarImg.src = url;
                } else {
                    saveBtn.disabled = true;
                    if(avatarImg) avatarImg.src = originalSrc;
                }
            });
        }

        // If there's no avatar, keep delete disabled
        if(deleteBtn){
            deleteBtn.disabled = <?php echo empty($user['avatar']) ? 'true' : 'false'; ?>;
        }

        // Wallpaper inputs (admin)
        var wallpaperInput = document.getElementById('wallpaperInput');
        var saveWallpaperBtn = document.getElementById('saveWallpaperBtn');
        var deleteWallpaperBtn = document.getElementById('deleteWallpaperBtn');
        if(wallpaperInput){
            wallpaperInput.addEventListener('change', function(){
                if(wallpaperInput.files && wallpaperInput.files.length){
                    if(saveWallpaperBtn) saveWallpaperBtn.disabled = false;
                    var file = wallpaperInput.files[0];
                    var url = URL.createObjectURL(file);
                    // update preview if present
                    var wpImg = document.querySelector('img[style*="max-height:180px"]');
                    if(wpImg) wpImg.src = url;
                } else {
                    if(saveWallpaperBtn) saveWallpaperBtn.disabled = true;
                }
            });
        }

        if(deleteWallpaperBtn){
            // leave PHP toggle as source of truth; ensure type boolean
            // no additional action required here
        }

        // QR Dana inputs (admin)
        var qrDanaInput = document.getElementById('qrDanaInput');
        var saveQrDanaBtn = document.getElementById('saveQrDanaBtn');
        var deleteQrDanaBtn = document.getElementById('deleteQrDanaBtn');
        if(qrDanaInput){
            qrDanaInput.addEventListener('change', function(){
                if(qrDanaInput.files && qrDanaInput.files.length){
                    if(saveQrDanaBtn) saveQrDanaBtn.disabled = false;
                    var file = qrDanaInput.files[0];
                    var url = URL.createObjectURL(file);
                    // find and update preview with max-height:200px for Dana
                    var imgs = document.querySelectorAll('img[style*="max-height:200px"]');
                    if(imgs.length > 0 && !imgs[0].style.maxHeight) {
                        imgs[0].src = url;
                    }
                } else {
                    if(saveQrDanaBtn) saveQrDanaBtn.disabled = true;
                }
            });
        }

        // QR ShopeePay inputs (admin)
        var qrShopeeInput = document.getElementById('qrShopeeInput');
        var saveQrShopeeBtn = document.getElementById('saveQrShopeeBtn');
        var deleteQrShopeeBtn = document.getElementById('deleteQrShopeeBtn');
        if(qrShopeeInput){
            qrShopeeInput.addEventListener('change', function(){
                if(qrShopeeInput.files && qrShopeeInput.files.length){
                    if(saveQrShopeeBtn) saveQrShopeeBtn.disabled = false;
                    var file = qrShopeeInput.files[0];
                    var url = URL.createObjectURL(file);
                    // find and update preview
                    var imgs = document.querySelectorAll('img[style*="max-height:200px"]');
                    if(imgs.length > 1) {
                        imgs[1].src = url;
                    }
                } else {
                    if(saveQrShopeeBtn) saveQrShopeeBtn.disabled = true;
                }
            });
        }
    });
    </script>

<?php include __DIR__ . '/inc/admin_footer.php'; ?>
