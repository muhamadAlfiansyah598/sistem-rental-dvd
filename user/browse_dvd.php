<?php
require_once '../inc/config.php';
checkRole(['user']);

$user_id = $_SESSION['user_id'];

// Rental actions are handled by `user/rent.php` to keep the browse page focused on search and browsing.
// Inline GET-based rental handling was removed to avoid accidental rents via query strings and to centralize rental logic.

// Get categories for filter
$categories = mysqli_query($conn, "SELECT * FROM categories ORDER BY name");

// Build search query
$search = isset($_GET['search']) ? sanitize($_GET['search']) : '';
$category_id = isset($_GET['category']) ? intval($_GET['category']) : 0;
$sort = isset($_GET['sort']) ? $_GET['sort'] : 'newest';

$where = "WHERE available_quantity > 0";
if(!empty($search)) {
    $where .= " AND (title LIKE '%$search%' OR director LIKE '%$search%' OR synopsis LIKE '%$search%')";
}
if($category_id > 0) {
    $where .= " AND category_id = $category_id";
}

$order = "ORDER BY ";
switch($sort) {
    case 'price_low': $order .= "rental_price ASC"; break;
    case 'price_high': $order .= "rental_price DESC"; break;
    case 'title': $order .= "title ASC"; break;
    default: $order .= "created_at DESC"; break;
}

// Get DVDs
$dvds = mysqli_query($conn, "
    SELECT d.*, c.name as category_name 
    FROM dvds d 
    LEFT JOIN categories c ON d.category_id = c.id 
    $where 
    $order
");
?>
<?php include __DIR__ . '/../inc/admin_header.php'; ?>
<?php include __DIR__ . '/../inc/admin_sidebar.php'; ?>

    <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4 content" style="animation: slideInUp 0.6s ease;">
        <div class="pt-4 pb-3">
            <h1 class="h3 fw-bold text-dark mb-4"><i class="bi bi-collection-play text-primary"></i> Koleksi DVD</h1>
        </div>

        <?php if(isset($error)): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <i class="bi bi-exclamation-circle me-2"></i><?php echo $error; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
        <?php endif; ?>
        
        <?php if(isset($_GET['msg'])): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <i class="bi bi-check-circle me-2"></i><?php echo htmlspecialchars($_GET['msg']); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
        <?php endif; ?>

        <!-- Search and Filter Section -->
        <div class="card mb-4" style="animation-delay: 0.1s;">
            <div class="card-body">
                <form method="GET" class="row g-3">
                    <div class="col-md-6">
                        <div class="input-group">
                            <input type="text" name="search" class="form-control" 
                                   placeholder="Cari judul, sutradara, atau sinopsis..." 
                                   value="<?php echo htmlspecialchars($search); ?>">
                            <button class="btn btn-primary" type="submit">
                                <i class="bi bi-search"></i> Cari
                            </button>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <select name="category" class="form-select">
                            <option value="0">Semua Kategori</option>
                            <?php mysqli_data_seek($categories, 0); while($cat = mysqli_fetch_assoc($categories)): ?>
                            <option value="<?php echo $cat['id']; ?>" 
                                <?php echo ($category_id == $cat['id']) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($cat['name'] ?? '', ENT_QUOTES, 'UTF-8'); ?>
                            </option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <select name="sort" class="form-select">
                            <option value="newest" <?php echo ($sort == 'newest') ? 'selected' : ''; ?>>Terbaru</option>
                            <option value="title" <?php echo ($sort == 'title') ? 'selected' : ''; ?>>Judul A-Z</option>
                            <option value="price_low" <?php echo ($sort == 'price_low') ? 'selected' : ''; ?>>Harga Terendah</option>
                            <option value="price_high" <?php echo ($sort == 'price_high') ? 'selected' : ''; ?>>Harga Tertinggi</option>
                        </select>
                    </div>
                </form>
            </div>
        </div>

        <!-- Results Count -->
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h4 class="mb-0 text-dark fw-bold">Koleksi DVD Tersedia</h4>
                <small class="text-muted">Temukan film favorit Anda di sini</small>
            </div>
            <span class="badge bg-primary text-white p-2" style="font-size: 14px;">
                <i class="bi bi-bookmarks me-1"></i><?php echo mysqli_num_rows($dvds); ?> DVD ditemukan
            </span>
        </div>

        <!-- DVD Grid -->
        <div class="row g-4">
            <?php if(mysqli_num_rows($dvds) > 0): ?>
                <?php $idx = 0; while($dvd = mysqli_fetch_assoc($dvds)): $idx++; ?>
                <div class="col-lg-3 col-md-4 col-sm-6">
                    <div class="dvd-card" style="animation-delay: <?php echo ($idx * 0.05); ?>s;">
                        <div style="position: relative; height: 240px; overflow: hidden; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); border-radius: 8px 8px 0 0;">
                            <img src="../assets/covers/<?php echo htmlspecialchars($dvd['cover_image']); ?>" 
                                 class="dvd-image" 
                                 alt="<?php echo htmlspecialchars($dvd['title'] ?? '', ENT_QUOTES, 'UTF-8'); ?>"
                                 style="height: 240px; object-fit: cover; cursor: pointer;"
                                 data-bs-toggle="modal" data-bs-target="#detailModal<?php echo $dvd['id']; ?>"
                                 onerror="this.src='../assets/covers/default.jpg'">
                            <div class="dvd-overlay">
                                <a href="rent.php?dvd=<?php echo $dvd['id']; ?>" class="dvd-overlay-btn">
                                    <i class="bi bi-cart-plus me-1"></i>Sewa Sekarang
                                </a>
                            </div>
                            <span class="badge bg-success position-absolute" style="top: 12px; right: 12px; border-radius: 20px;">
                                <i class="bi bi-check-circle me-1"></i>Tersedia
                            </span>
                        </div>
                        <div class="dvd-info">
                            <div class="dvd-title"><?php echo htmlspecialchars($dvd['title'] ?? '', ENT_QUOTES, 'UTF-8'); ?></div>
                            <div class="text-muted" style="font-size: 12px; margin-bottom: 10px;">
                                <div><i class="bi bi-person me-1"></i><?php echo htmlspecialchars(substr($dvd['director'] ?? '-', 0, 25), ENT_QUOTES, 'UTF-8'); ?></div>
                                <div style="margin-top: 4px;"><i class="bi bi-calendar me-1"></i><?php echo htmlspecialchars($dvd['release_year'] ?? '-', ENT_QUOTES, 'UTF-8'); ?></div>
                            </div>
                            <div class="dvd-price" style="color: var(--primary); font-size: 16px; font-weight: 700;">
                                Rp <?php echo number_format($dvd['rental_price'] ?? 0, 0, ',', '.'); ?>/hari
                            </div>
                            <div class="d-flex gap-2 mt-3">
                                <button type="button" class="btn btn-sm btn-outline " style="color: var(--info); border-color: var(--info); flex: 1;" 
                                        data-bs-toggle="modal" 
                                        data-bs-target="#detailModal<?php echo $dvd['id']; ?>">
                                    <i class="bi bi-info-circle"></i> Detail
                                </button>
                                <span class="badge bg-info text-dark p-2" style="align-self: center; font-size: 11px;">
                                    Stok: <?php echo (int)($dvd['available_quantity'] ?? 0); ?>
                                </span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Detail Modal -->
                <div class="modal fade" id="detailModal<?php echo $dvd['id']; ?>" tabindex="-1" data-bs-backdrop="true" aria-hidden="true">
                    <div class="modal-dialog modal-lg modal-dialog-centered">
                        <div class="modal-content" role="dialog" aria-modal="true">
                            <div class="modal-header" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; border: none;">
                                <h5 class="modal-title" id="detailModalTitle<?php echo $dvd['id']; ?>"><?php echo htmlspecialchars($dvd['title'] ?? '', ENT_QUOTES, 'UTF-8'); ?></h5>
                                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                            </div>
                            <div class="modal-body" id="detailModalDesc<?php echo $dvd['id']; ?>">
                                <div class="row">
                                    <div class="col-md-4">
                                        <a href="../assets/covers/<?php echo htmlspecialchars($dvd['cover_image']); ?>" target="_blank" rel="noopener noreferrer" title="Buka gambar di tab baru">
                                            <img src="../assets/covers/<?php echo htmlspecialchars($dvd['cover_image']); ?>" class="img-fluid clickable-image" alt="<?php echo htmlspecialchars($dvd['title'] ?? '', ENT_QUOTES, 'UTF-8'); ?>" loading="lazy" style="max-height:400px; object-fit:cover; border-radius: 8px; cursor: pointer;" onerror="this.src='../assets/covers/default.jpg'">
                                        </a>
                                    </div>
                                    <div class="col-md-8">
                                        <p style="color: #666; line-height: 1.6;"><?php echo nl2br(htmlspecialchars($dvd['synopsis'] ?? '', ENT_QUOTES, 'UTF-8')); ?></p>
                                        <ul class="list-unstyled" style="margin-top: 20px;">
                                            <li style="margin-bottom: 10px;"><strong><i class="bi bi-person text-primary me-2"></i>Sutradara:</strong> <?php echo htmlspecialchars($dvd['director'] ?? '-', ENT_QUOTES, 'UTF-8'); ?></li>
                                            <li style="margin-bottom: 10px;"><strong><i class="bi bi-calendar text-primary me-2"></i>Tahun:</strong> <?php echo htmlspecialchars($dvd['release_year'] ?? '-', ENT_QUOTES, 'UTF-8'); ?></li>
                                            <li style="margin-bottom: 10px;"><strong><i class="bi bi-clock text-primary me-2"></i>Durasi:</strong> <?php echo htmlspecialchars($dvd['duration'] ?? '-', ENT_QUOTES, 'UTF-8'); ?> menit</li>
                                            <li style="margin-bottom: 10px;"><strong><i class="bi bi-tag text-primary me-2"></i>Kategori:</strong> <?php echo htmlspecialchars($dvd['category_name'] ?? '-', ENT_QUOTES, 'UTF-8'); ?></li>
                                            <li style="margin-bottom: 10px;"><strong><i class="bi bi-cash-coin text-primary me-2"></i>Harga:</strong> <span style="color: var(--primary); font-size: 18px; font-weight: 700;">Rp <?php echo number_format($dvd['rental_price'] ?? 0,0,',','.'); ?>/hari</span></li>
                                            <li style="margin-bottom: 10px;"><strong><i class="bi bi-box text-primary me-2"></i>Stok:</strong> <?php echo (int)($dvd['available_quantity'] ?? 0); ?> DVD</li>
                                        </ul>
                                    </div>
                                </div>
                            </div>
                            <div class="modal-footer" style="border-top: 1px solid #e5e7eb;">
                                <?php if ((int)($dvd['available_quantity'] ?? 0) > 0): ?>
                                    <a href="rent.php?dvd=<?php echo $dvd['id']; ?>" class="btn btn-primary btn-sewa-now" data-dvd="<?php echo $dvd['id']; ?>"><i class="bi bi-cart-plus me-1"></i> Sewa Sekarang</a>
                                <?php else: ?>
                                    <button class="btn btn-primary disabled" aria-disabled="true"><i class="bi bi-cart-x me-1"></i> Kosong</button>
                                <?php endif; ?>
                                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Tutup</button>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div class="col-12">
                    <div class="alert alert-warning alert-dismissible fade show" role="alert">
                        <i class="bi bi-exclamation-triangle me-2"></i><strong>Tidak ada DVD ditemukan</strong> - Coba ubah filter pencarian Anda
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                </div>
            <?php endif; ?>
        </div> <!-- row -->

    </main>

    <script>
    document.addEventListener('DOMContentLoaded', function(){
        // Make sure modal elements are direct children of body to avoid stacking-context issues
        document.querySelectorAll('.modal').forEach(function(modalEl){
            if (modalEl.parentNode !== document.body) {
                document.body.appendChild(modalEl);
            }
        });

        // prevent double-click / accidental multiple rentals
        document.querySelectorAll('.btn-sewa-now').forEach(function(btn){
            btn.addEventListener('click', function(e){
                if (!confirm('Konfirmasi: lanjut menyewa DVD ini?')) {
                    e.preventDefault();
                    return;
                }
                // disable the button to prevent double submit
                btn.classList.add('disabled');
                btn.setAttribute('aria-disabled','true');
                // if button is inside a form, submit will proceed; otherwise navigation proceeds
            });
        });

        // Attach confirmation to form submit too
        document.querySelectorAll('.form-sewa').forEach(function(form){
            form.addEventListener('submit', function(e){
                if (!confirm('Konfirmasi: lanjut menyewa DVD ini?')) {
                    e.preventDefault();
                    return;
                }
                var btn = form.querySelector('button[type="submit"]');
                if (btn){
                    btn.classList.add('disabled');
                    btn.setAttribute('aria-disabled','true');
                }
            });
        });

        // Ensure body scroll is locked while modal is open to prevent layout jump (works with bootstrap events)
        document.querySelectorAll('.modal').forEach(function(modalEl){
            modalEl.addEventListener('show.bs.modal', function(){
                // if not already locked by another modal
                if (!document.body.classList.contains('modal-open')) {
                    document.body.style.overflow = 'hidden';
                }
            });
            modalEl.addEventListener('hidden.bs.modal', function(){
                // remove our overflow lock when modal closed (only if no other modals are open)
                setTimeout(function(){
                    if (!document.querySelector('.modal.show')) {
                        document.body.style.overflow = '';
                    }
                }, 50);
            });
        });
        // Debounce search input (300ms) - placeholder if we want to auto-submit later
        var searchInput = document.querySelector('input[name="search"]');
        if(searchInput){
            var timer;
            searchInput.addEventListener('input', function(){
                clearTimeout(timer);
                timer = setTimeout(function(){
                    // optional: auto-submit form here
                    // document.querySelector('form').submit();
                }, 300);
            });
        }
    });
    </script>
    <?php include __DIR__ . '/../inc/admin_footer.php'; ?>