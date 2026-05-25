<?php
require_once __DIR__ . '/../inc/config.php';
checkRole(['admin']);

$id = intval($_GET['id'] ?? 0);
if (!$id) redirect('admin/manage_dvd.php');

// Fetch categories
$catsRes = mysqli_query($conn, "SELECT id, name FROM categories ORDER BY name");
$categories = [];
if ($catsRes) {
    while ($r = mysqli_fetch_assoc($catsRes)) $categories[] = $r;
}

$res = mysqli_query($conn, "SELECT * FROM dvds WHERE id = $id LIMIT 1");
if (!$res || mysqli_num_rows($res) == 0) {
    redirect('admin/manage_dvd.php?msg=' . urlencode('DVD tidak ditemukan'));
}
$dvd = mysqli_fetch_assoc($res);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = sanitize($_POST['title'] ?? '');
    $director = sanitize($_POST['director'] ?? '');
    $year = intval($_POST['release_year'] ?? 0) ?: null;
    $duration = intval($_POST['duration'] ?? 0) ?: null;
    $synopsis = sanitize($_POST['synopsis'] ?? '');
    $category_id = intval($_POST['category_id'] ?? 0) ?: null;
    $quantity = max(0, intval($_POST['quantity'] ?? 1));
    $rental_price = floatval($_POST['rental_price'] ?? 0);

    // Calculate new available quantity relative to previous values
    $old_quantity = intval($dvd['quantity']);
    $old_available = intval($dvd['available_quantity']);
    $delta = $quantity - $old_quantity;
    $new_available = max(0, $old_available + $delta);
    if ($new_available > $quantity) $new_available = $quantity;

    // Handle cover upload (optional)
    $coverFilename = $dvd['cover_image'] ?? null;
    if (isset($_FILES['cover_image']) && $_FILES['cover_image']['error'] !== UPLOAD_ERR_NO_FILE) {
        if ($_FILES['cover_image']['error'] === UPLOAD_ERR_OK) {
            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            $mime = finfo_file($finfo, $_FILES['cover_image']['tmp_name']);
            finfo_close($finfo);
            $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/gif' => 'gif'];
            if (!array_key_exists($mime, $allowed)) {
                $dbError = 'Format cover tidak didukung (JPG/PNG/GIF).';
            } elseif ($_FILES['cover_image']['size'] > 4 * 1024 * 1024) {
                $dbError = 'Ukuran cover maksimal 4MB.';
            } else {
                $ext = $allowed[$mime];
                $uploadDir = __DIR__ . '/../assets/covers';
                if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);
                $newFile = 'cover_' . time() . '_' . bin2hex(random_bytes(6)) . '.' . $ext;
                $dest = $uploadDir . '/' . $newFile;
                if (!move_uploaded_file($_FILES['cover_image']['tmp_name'], $dest)) {
                    $dbError = 'Gagal menyimpan file cover.';
                } else {
                    // delete old cover file if exists
                    if (!empty($dvd['cover_image'])) {
                        $oldPath = __DIR__ . '/../assets/covers/' . $dvd['cover_image'];
                        if (file_exists($oldPath)) @unlink($oldPath);
                    }
                    $coverFilename = $newFile;
                }
            }
        } else {
            $dbError = 'Error upload cover (kode: ' . $_FILES['cover_image']['error'] . ').';
        }
    }

    if (empty($dbError)) {
        $stmt = mysqli_prepare($conn, "UPDATE dvds SET title=?, director=?, release_year=?, duration=?, synopsis=?, category_id=?, quantity=?, available_quantity=?, rental_price=?, cover_image=? WHERE id = ?");
        mysqli_stmt_bind_param($stmt, 'ssiiisiddsi', $title, $director, $year, $duration, $synopsis, $category_id, $quantity, $new_available, $rental_price, $coverFilename, $id);
        if (mysqli_stmt_execute($stmt)) {
            redirect('admin/manage_dvd.php?msg=' . urlencode('DVD berhasil diperbarui'));
        } else {
            $dbError = mysqli_error($conn);
        }
    }
}

include __DIR__ . '/../inc/admin_header.php'; include __DIR__ . '/../inc/admin_sidebar.php';
?>

    <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4 content">
        <div class="d-flex justify-content-between align-items-center pt-3 pb-2 mb-3 border-bottom">
            <h1 class="h2">Edit DVD</h1>
            <a href="manage_dvd.php" class="btn btn-secondary">Kembali</a>
        </div>

        <?php if (isset($dbError)): ?>
        <div class="alert alert-danger"><?php echo htmlspecialchars($dbError); ?></div>
        <?php endif; ?>

        <div class="card">
            <div class="card-body">
                <form method="post" enctype="multipart/form-data">
                    <div class="mb-3">
                        <label class="form-label">Judul</label>
                        <input class="form-control" name="title" required value="<?php echo htmlspecialchars((string)($dvd['title'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Cover Poster</label>
                        <?php if (!empty($dvd['cover_image']) && file_exists(__DIR__ . '/../assets/covers/' . $dvd['cover_image'])): ?>
                            <div class="mb-2">
                                <img src="../assets/covers/<?php echo htmlspecialchars((string)($dvd['cover_image'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>" alt="Cover" style="height:120px; object-fit:cover;">
                            </div>
                        <?php endif; ?>
                        <input type="file" class="form-control" name="cover_image" accept="image/*">
                        <small class="text-muted">Unggah cover baru untuk mengganti yang lama (opsional).</small>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Sutradara</label>
                        <input class="form-control" name="director" value="<?php echo htmlspecialchars((string)($dvd['director'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>">
                    </div>
                    <div class="row">
                        <div class="col-md-4 mb-3">
                            <label class="form-label">Tahun Rilis</label>
                            <input class="form-control" name="release_year" type="number" value="<?php echo htmlspecialchars((string)($dvd['release_year'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>">
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label">Durasi (menit)</label>
                            <input class="form-control" name="duration" type="number" value="<?php echo htmlspecialchars((string)($dvd['duration'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>">
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label">Kategori</label>
                            <select name="category_id" class="form-select">
                                <option value="">- Pilih -</option>
                                <?php foreach($categories as $c): ?>
                                <option value="<?php echo $c['id']; ?>" <?php if($c['id'] == $dvd['category_id']) echo 'selected'; ?>><?php echo htmlspecialchars($c['name']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-3 mb-3">
                            <label class="form-label">Stok</label>
                            <input class="form-control" name="quantity" type="number" value="<?php echo htmlspecialchars($dvd['quantity']); ?>" min="0">
                        </div>
                        <div class="col-md-3 mb-3">
                            <label class="form-label">Harga Sewa</label>
                            <input class="form-control" name="rental_price" type="number" step="0.01" value="<?php echo htmlspecialchars($dvd['rental_price']); ?>">
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Sinopsis</label>
                        <textarea name="synopsis" class="form-control" rows="4"><?php echo htmlspecialchars($dvd['synopsis'] ?? '', ENT_QUOTES, 'UTF-8'); ?></textarea>
                    </div>

                    <button class="btn btn-primary" type="submit">Simpan Perubahan</button>
                </form>
            </div>
        </div>
    </main>

<?php include __DIR__ . '/../inc/admin_footer.php'; ?>