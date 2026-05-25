<?php
require_once __DIR__ . '/../inc/config.php';
checkRole(['user']);

$user_id = $_SESSION['user_id'];
$dvd_id = intval($_GET['dvd'] ?? $_POST['dvd'] ?? 0);
if (!$dvd_id) redirect('user/browse_dvd.php?msg=' . urlencode('DVD tidak ditemukan'));

// Fetch DVD
$dvd_res = mysqli_query($conn, "SELECT * FROM dvds WHERE id = $dvd_id LIMIT 1");
if (!$dvd_res || mysqli_num_rows($dvd_res) == 0) {
    redirect('user/browse_dvd.php?msg=' . urlencode('DVD tidak ditemukan'));
}
$dvd = mysqli_fetch_assoc($dvd_res);

// Ambil data user untuk email
$user_res = mysqli_query($conn, "SELECT email, full_name FROM users WHERE id = $user_id LIMIT 1");
$user_data = mysqli_fetch_assoc($user_res);
$user_email = $user_data['email'] ?? 'fial4571@gmail.com';
$user_name = $user_data['full_name'] ?? 'Pengguna';
$notification_email = 'fial4571@gmail.com';

$errors = [];
$success = null;
$show_qr = false;
$qr_image = '';
$show_success = false;
$rental_details = [];
$last_rental_id = null;

// Load email & whatsapp helpers
require_once __DIR__ . '/../inc/email_helper.php';
require_once __DIR__ . '/../inc/whatsapp_helper.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['confirm'])) {
        $days = intval($_POST['days']);
        $payment_method = $_POST['payment'];
        $rental_date = date('Y-m-d');
        $due_date = date('Y-m-d', strtotime("+$days days"));
        $dvd_now = mysqli_fetch_assoc(mysqli_query($conn, "SELECT available_quantity, rental_price, title FROM dvds WHERE id = $dvd_id FOR UPDATE"));
        if (!$dvd_now || $dvd_now['available_quantity'] <= 0) {
            $errors[] = 'DVD tidak tersedia saat ini.';
        } else {
            $total_cost = $dvd_now['rental_price'] * $days;
            mysqli_begin_transaction($conn);
            try {
                $insert = mysqli_prepare($conn, "INSERT INTO rentals (dvd_id, user_id, rental_date, due_date, total_cost, status) VALUES (?, ?, ?, ?, ?, 'dipinjam')");
                mysqli_stmt_bind_param($insert, 'iissd', $dvd_id, $user_id, $rental_date, $due_date, $total_cost);
                mysqli_stmt_execute($insert);

                $upd = mysqli_prepare($conn, "UPDATE dvds SET available_quantity = available_quantity - 1 WHERE id = ? AND available_quantity > 0");
                mysqli_stmt_bind_param($upd, 'i', $dvd_id);
                mysqli_stmt_execute($upd);

                if (mysqli_stmt_affected_rows($upd) <= 0) {
                    throw new Exception('Stok tidak cukup saat menyimpan');
                }

                mysqli_commit($conn);
                $last_rental_id = mysqli_insert_id($conn);
                
                // Kirim notifikasi WhatsApp ke admin
                $whatsapp_result = sendWhatsAppMessage($user_name);

                // Kirim notifikasi email ke user
                $email_user = sendEmailBrevo(
                    $user_email,
                    $user_name,
                    $dvd['title'],
                    $rental_date,
                    $due_date,
                    $total_cost,
                    $days,
                    $payment_method
                );
                
                // Kirim notifikasi email ke admin
                if ($user_email !== $notification_email) {
                    $email_admin = sendEmailBrevo(
                        $notification_email,
                        $user_name,
                        $dvd['title'],
                        $rental_date,
                        $due_date,
                        $total_cost,
                        $days,
                        $payment_method
                    );
                }

                // Kirim email khusus ke admin dengan pesan pembayaran berhasil
                $admin_email_result = sendEmailBrevo(
                    'fial4571@gmail.com',
                    'Admin',
                    'Pembayaran Berhasil',
                    $rental_date,
                    $due_date,
                    $total_cost,
                    $days,
                    $payment_method
                );

                // Set success dan detail untuk tampilan
                $show_success = true;
                $rental_details = [
                    'title' => $dvd['title'],
                    'rental_date' => $rental_date,
                    'due_date' => $due_date,
                    'total_cost' => $total_cost,
                    'days' => $days,
                    'payment_method' => $payment_method
                ];
                
            } catch (Exception $e) {
                mysqli_rollback($conn);
                $errors[] = 'Gagal menyimpan transaksi: ' . $e->getMessage();
            }
        }
    } else {
        $days = max(1, min(30, intval($_POST['days'] ?? 3)));
        $payment_method = $_POST['payment'] ?? '';

        if (empty($payment_method)) {
            $errors[] = 'Pilih metode pembayaran.';
        }

        $dvd_now = mysqli_fetch_assoc(mysqli_query($conn, "SELECT available_quantity, rental_price, title FROM dvds WHERE id = $dvd_id FOR UPDATE"));
        if (!$dvd_now || $dvd_now['available_quantity'] <= 0) {
            $errors[] = 'DVD tidak tersedia saat ini.';
        }

        if (empty($errors)) {
            $rental_date = date('Y-m-d');
            $due_date = date('Y-m-d', strtotime("+$days days"));
            $total_cost = $dvd_now['rental_price'] * $days;

            if (in_array($payment_method, ['dana', 'shopee'])) {
                $show_qr = true;
                $qr_image = $payment_method === 'dana' ? '../assets/qr_dana.png' : '../assets/qr_shopee.png';

                // Kirim notifikasi email ke user
                $notify_user = sendEmailBrevo(
                    $user_email,
                    $user_name,
                    $dvd['title'],
                    $rental_date,
                    $due_date,
                    $total_cost,
                    $days,
                    $payment_method
                );

                // Kirim notifikasi email ke admin
                if ($user_email !== $notification_email) {
                    $notify_admin = sendEmailBrevo(
                        $notification_email,
                        $user_name,
                        $dvd['title'],
                        $rental_date,
                        $due_date,
                        $total_cost,
                        $days,
                        $payment_method
                    );
                }

                // Kirim email khusus ke admin dengan pesan pembayaran berhasil
                $admin_notify = sendEmailBrevo(
                    'fial4571@gmail.com',
                    'Admin',
                    'Pembayaran Berhasil',
                    $rental_date,
                    $due_date,
                    $total_cost,
                    $days,
                    $payment_method
                );

                if (!$notify_user['success']) {
                    $errors[] = 'Gagal kirim notifikasi email: ' . $notify_user['message'];
                }
            } else {
                $show_qr = false;
                mysqli_begin_transaction($conn);
                try {
                    $insert = mysqli_prepare($conn, "INSERT INTO rentals (dvd_id, user_id, rental_date, due_date, total_cost, status) VALUES (?, ?, ?, ?, ?, 'dipinjam')");
                    mysqli_stmt_bind_param($insert, 'iissd', $dvd_id, $user_id, $rental_date, $due_date, $total_cost);
                    mysqli_stmt_execute($insert);

                    $upd = mysqli_prepare($conn, "UPDATE dvds SET available_quantity = available_quantity - 1 WHERE id = ? AND available_quantity > 0");
                    mysqli_stmt_bind_param($upd, 'i', $dvd_id);
                    mysqli_stmt_execute($upd);

                    if (mysqli_stmt_affected_rows($upd) <= 0) {
                        throw new Exception('Stok tidak cukup saat menyimpan');
                    }

                    mysqli_commit($conn);
                    $last_rental_id = mysqli_insert_id($conn);
                    
                    // Kirim notifikasi WhatsApp ke admin
                    $whatsapp_result = sendWhatsAppMessage($user_name);

                    // Kirim notifikasi email ke user
                    $email_user = sendEmailBrevo(
                        $user_email,
                        $user_name,
                        $dvd['title'],
                        $rental_date,
                        $due_date,
                        $total_cost,
                        $days,
                        $payment_method
                    );
                    
                    // Kirim notifikasi email ke admin
                    if ($user_email !== $notification_email) {
                        $email_admin = sendEmailBrevo(
                            $notification_email,
                            $user_name,
                            $dvd['title'],
                            $rental_date,
                            $due_date,
                            $total_cost,
                            $days,
                            $payment_method
                        );
                    }

                    // Kirim email khusus ke admin dengan pesan pembayaran berhasil
                    $admin_email_result = sendEmailBrevo(
                        'fial4571@gmail.com',
                        'Admin',
                        'Pembayaran Berhasil',
                        $rental_date,
                        $due_date,
                        $total_cost,
                        $days,
                        $payment_method
                    );

                    // Set success dan detail untuk tampilan
                    $show_success = true;
                    $rental_details = [
                        'title' => $dvd['title'],
                        'rental_date' => $rental_date,
                        'due_date' => $due_date,
                        'total_cost' => $total_cost,
                        'days' => $days,
                        'payment_method' => $payment_method
                    ];
                    
                } catch (Exception $e) {
                    mysqli_rollback($conn);
                    $errors[] = 'Gagal menyimpan transaksi: ' . $e->getMessage();
                }
            }
        }
    }
}

include __DIR__ . '/../inc/admin_header.php'; 
include __DIR__ . '/../inc/admin_sidebar.php';
?>

<main class="col-md-9 ms-sm-auto col-lg-10 px-md-4 content" style="animation: slideInUp 0.6s ease; background-color: #f8fafc;">
    <div class="pt-5 pb-4 mb-3">
        <div class="d-flex align-items-center mb-2">
            <div style="width: 5px; height: 40px; background: linear-gradient(180deg, #0d6efd, #667eea); border-radius: 4px; margin-right: 16px;"></div>
            <div>
                <h1 class="h2 fw-bold text-dark mb-0" style="letter-spacing: -0.5px;">Checkout Peminjaman DVD</h1>
                <p class="text-muted mb-0 mt-1" style="font-size: 15px;">Lengkapi detail peminjaman dan pilih metode pembayaran Anda</p>
            </div>
        </div>
    </div>

    <?php if (!empty($errors)): ?>
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
        <strong><i class="bi bi-exclamation-circle me-2"></i>Terjadi Kesalahan!</strong>
        <hr class="my-2">
        <ul class="mb-0">
            <?php foreach($errors as $e): ?>
            <li><?php echo htmlspecialchars($e, ENT_QUOTES, 'UTF-8'); ?></li>
            <?php endforeach; ?>
        </ul>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    <?php endif; ?>

    <!-- DVD Summary Card -->
    <div class="card border-0 shadow mb-5" style="animation-delay: 0.1s; overflow: hidden;" style="box-shadow: 0 4px 15px rgba(0,0,0,0.08);">
        <div class="row g-0">
            <div class="col-md-3 d-flex align-items-center justify-content-center" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); padding: 30px; border-radius: 0;">
                <img src="../assets/covers/<?php echo htmlspecialchars($dvd['cover_image'] ?? 'default.jpg', ENT_QUOTES, 'UTF-8'); ?>" class="img-fluid" alt="Cover" style="border-radius: 8px; box-shadow: 0 12px 28px rgba(0,0,0,0.25); max-height: 280px; transition: transform 0.3s ease;">
            </div>
            <div class="col-md-9">
                <div class="card-body p-4">
                    <h3 class="card-title fw-bold text-dark mb-4" style="font-size: 24px; letter-spacing: -0.5px;"><?php echo htmlspecialchars($dvd['title'] ?? '', ENT_QUOTES, 'UTF-8'); ?></h3>
                    <div class="row mb-4">
                        <div class="col-6">
                            <div class="mb-3">
                                <small class="text-muted d-block fw-semibold mb-1" style="font-size: 12px; letter-spacing: 0.5px;">SUTRADARA</small>
                                <p class="mb-0 text-dark" style="font-size: 15px;"><?php echo htmlspecialchars($dvd['director'] ?? '-', ENT_QUOTES, 'UTF-8'); ?></p>
                            </div>
                            <div>
                                <small class="text-muted d-block fw-semibold mb-1" style="font-size: 12px; letter-spacing: 0.5px;">TAHUN RILIS</small>
                                <p class="mb-0 text-dark" style="font-size: 15px;"><?php echo htmlspecialchars($dvd['release_year'] ?? '-', ENT_QUOTES, 'UTF-8'); ?></p>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="mb-3">
                                <small class="text-muted d-block fw-semibold mb-1" style="font-size: 12px; letter-spacing: 0.5px;">DURASI</small>
                                <p class="mb-0 text-dark" style="font-size: 15px;"><?php echo htmlspecialchars($dvd['duration'] ?? '-', ENT_QUOTES, 'UTF-8'); ?> menit</p>
                            </div>
                            <div>
                                <small class="text-muted d-block fw-semibold mb-1" style="font-size: 12px; letter-spacing: 0.5px;">HARGA per HARI</small>
                                <p class="mb-0 fw-bold" style="color: var(--primary); font-size: 16px;">Rp <?php echo number_format($dvd['rental_price'] ?? 0, 0, ',', '.'); ?></p>
                            </div>
                        </div>
                    </div>
                    <div style="padding-top: 12px; border-top: 1px solid #e9ecef;">
                        <small class="text-muted" style="font-size: 14px; line-height: 1.6;">📝 <?php echo nl2br(htmlspecialchars(substr($dvd['synopsis'] ?? '-', 0, 150), ENT_QUOTES, 'UTF-8')); ?></small>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Checkout Form -->
    <form method="post" class="card border-0 shadow" style="animation-delay: 0.15s; box-shadow: 0 4px 15px rgba(0,0,0,0.08);">
        <div class="card-body p-5">
            <!-- Days Selection -->
            <div class="mb-5">
                <h5 class="fw-bold text-dark mb-4 pb-3" style="font-size: 16px; border-bottom: 2px solid #e9ecef;">
                    <i class="bi bi-calendar2-event text-primary me-2"></i>Pilih Durasi Sewa
                </h5>
                <div class="row align-items-end g-4">
                    <div class="col-lg-4 col-md-5">
                        <div style="background: linear-gradient(135deg, #f8fafc 0%, #f1f5f9 100%); padding: 24px; border-radius: 12px; border: 2px solid #e9ecef;">
                            <small class="text-muted d-block mb-3 fw-bold" style="font-size: 11px; letter-spacing: 0.8px; text-transform: uppercase;">Durasi Sewa</small>
                            <div class="input-group mb-4" style="gap: 8px;">
                                <button class="btn btn-outline-primary fw-bold" type="button" id="btnMinus" onclick="changeDays(-1);" style="width: 48px; height: 48px; padding: 0; border-radius: 8px;">
                                    <i class="bi bi-dash-lg" style="font-size: 20px;"></i>
                                </button>
                                <input type="text" id="daysDisplay" class="form-control text-center fw-bold" value="3 Hari" readonly style="font-size: 18px; font-weight: 700; background-color: #fff; border: 2px solid #0d6efd; border-radius: 8px;">
                                <button class="btn btn-outline-primary fw-bold" type="button" id="btnPlus" onclick="changeDays(1);" style="width: 48px; height: 48px; padding: 0; border-radius: 8px;">
                                    <i class="bi bi-plus-lg" style="font-size: 20px;"></i>
                                </button>
                            </div>
                            <input type="hidden" id="daysInput" name="days" value="3">
                            <small class="text-muted d-block" style="font-size: 13px;">Minimum 1 hari | Maksimum 30 hari</small>
                        </div>
                    </div>

                    <div class="col-lg-8 col-md-7">
                        <div class="row g-3">
                            <!-- Harga Per Hari -->
                            <div class="col-6">
                                <div style="background: linear-gradient(180deg, #e7f5ff 0%, #e0fffb 100%); padding: 24px; border-radius: 12px; border-left: 5px solid var(--primary);">
                                    <small class="text-muted d-block fw-bold mb-2" style="font-size: 11px; letter-spacing: 0.8px; text-transform: uppercase;">Harga per Hari</small>
                                    <strong class="fs-5 d-block" id="dayPrice" style="color: var(--primary); font-size: 18px;">Rp <?php echo number_format($dvd['rental_price'] ?? 0, 0, ',', '.'); ?></strong>
                                </div>
                            </div>

                            <!-- Total Biaya -->
                            <div class="col-6">
                                <div style="background: linear-gradient(180deg, rgba(102, 126, 234, 0.12) 0%, rgba(118, 75, 162, 0.12) 100%); padding: 24px; border-radius: 12px; border-left: 5px solid #667eea;">
                                    <small class="text-muted d-block fw-bold mb-2" style="font-size: 11px; letter-spacing: 0.8px; text-transform: uppercase;">Total Biaya</small>
                                    <div style="font-size: 13px; color: #6c757d; margin-bottom: 6px;" id="totalCostLabel">3 hari × Rp <?php echo number_format($dvd['rental_price'] ?? 0, 0, ',', '.'); ?></div>
                                    <strong class="fs-4 d-block" id="totalPrice" style="color: #667eea; font-size: 20px;">Rp <?php echo number_format(($dvd['rental_price'] ?? 0) * 3, 0, ',', '.'); ?></strong>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Payment Methods -->
            <div class="mb-5">
                <h5 class="fw-bold text-dark mb-4 pb-3" style="font-size: 16px; border-bottom: 2px solid #e9ecef;">
                    <i class="bi bi-credit-card text-primary me-2"></i>Pilih Metode Pembayaran
                </h5>
                <div class="row g-3 g-lg-4">
                    <div class="col-6 col-md-3">
                        <input class="form-check-input" type="radio" name="payment" id="dana" value="dana" style="display:none;">
                        <label class="form-check-label w-100" for="dana" style="cursor:pointer;">
                            <div class="payment-card text-center h-100" style="transition: all 0.3s cubic-bezier(0.34, 1.56, 0.64, 1); border-radius: 12px;">
                                <div class="card-body py-5">
                                    <img src="../images/dana.jpg" alt="Dana" style="height:56px;object-fit:contain;margin-bottom:14px;">
                                    <p class="mb-0 small fw-semibold" style="color: var(--dark); font-size: 14px; letter-spacing: 0.3px;">Dana</p>
                                </div>
                            </div>
                        </label>
                    </div>
                    <div class="col-6 col-md-3">
                        <input class="form-check-input" type="radio" name="payment" id="shopee" value="shopee" style="display:none;">
                        <label class="form-check-label w-100" for="shopee" style="cursor:pointer;">
                            <div class="payment-card text-center h-100" style="transition: all 0.3s cubic-bezier(0.34, 1.56, 0.64, 1); border-radius: 12px;">
                                <div class="card-body py-5">
                                    <img src="../images/shopeepay.webp" alt="ShopeePay" style="height:56px;object-fit:contain;margin-bottom:14px;">
                                    <p class="mb-0 small fw-semibold" style="color: var(--dark); font-size: 14px; letter-spacing: 0.3px;">ShopeePay</p>
                                </div>
                            </div>
                        </label>
                    </div>
                    <div class="col-6 col-md-3">
                        <input class="form-check-input" type="radio" name="payment" id="mandiri" value="mandiri" style="display:none;">
                        <label class="form-check-label w-100" for="mandiri" style="cursor:pointer;">
                            <div class="payment-card text-center h-100" style="transition: all 0.3s cubic-bezier(0.34, 1.56, 0.64, 1); border-radius: 12px;">
                                <div class="card-body py-5">
                                    <img src="../images/mandiri.svg" alt="Mandiri" style="height:56px;object-fit:contain;margin-bottom:14px;">
                                    <p class="mb-0 small fw-semibold" style="color: var(--dark); font-size: 14px; letter-spacing: 0.3px;">Mandiri</p>
                                </div>
                            </div>
                        </label>
                    </div>
                    <div class="col-6 col-md-3">
                        <input class="form-check-input" type="radio" name="payment" id="jago" value="jago" style="display:none;">
                        <label class="form-check-label w-100" for="jago" style="cursor:pointer;">
                            <div class="payment-card text-center h-100" style="transition: all 0.3s cubic-bezier(0.34, 1.56, 0.64, 1); border-radius: 12px;">
                                <div class="card-body py-5">
                                    <img src="../images/jago.webp" alt="Jago" style="height:56px;object-fit:contain;margin-bottom:14px;">
                                    <p class="mb-0 small fw-semibold" style="color: var(--dark); font-size: 14px; letter-spacing: 0.3px;">Jago</p>
                                </div>
                            </div>
                        </label>
                    </div>
                </div>

                <style>
                    .payment-card {
                        border: 2px solid #e9ecef;
                        border-radius: 12px;
                        background-color: #f8fafc;
                        box-shadow: 0 2px 8px rgba(0,0,0,0.05);
                    }
                    
                    input[type="radio"]:checked + label .payment-card {
                        border-color: var(--primary) !important;
                        background: linear-gradient(135deg, rgba(13, 110, 253, 0.1) 0%, rgba(102, 126, 234, 0.08) 100%);
                        box-shadow: 0 10px 28px rgba(13, 110, 253, 0.28);
                        transform: translateY(-8px) scale(1.03);
                    }
                    
                    .payment-card:hover {
                        border-color: #667eea;
                        box-shadow: 0 8px 24px rgba(102, 126, 234, 0.18);
                        transform: translateY(-3px);
                    }
                </style>
            </div>

            <!-- Action Buttons -->
            <div class="row g-3 mt-4 pt-3">
                <div class="col-6">
                    <a href="browse_dvd.php" class="btn btn-outline-secondary w-100 py-3" style="font-weight: 600; border-radius: 10px; border-width: 2px;">
                        <i class="bi bi-arrow-left me-2"></i>Kembali
                    </a>
                </div>
                <div class="col-6">
                    <button class="btn btn-primary w-100 py-3" type="submit" style="font-weight: 600; border-radius: 10px; box-shadow: 0 4px 12px rgba(13, 110, 253, 0.3);">
                        <i class="bi bi-check-circle me-2"></i>Lanjutkan Pembayaran
                    </button>
                </div>
            </div>
        </div>
    </form>

    <!-- Success Page -->
    <?php if ($show_success): ?>
    <div class="card border-0 shadow-lg mt-5" style="background: linear-gradient(135deg, #28a745 0%, #20c997 100%); color: white; overflow: hidden; border-radius: 16px;">
        <div class="card-body p-5">
            <div class="text-center mb-5">
                <div class="mb-4" style="font-size: 4rem; opacity: 0.95;"><i class="bi bi-check-circle"></i></div>
                <h3 class="card-title fw-bold mb-2" style="font-size: 26px; letter-spacing: -0.5px;">Pembayaran Berhasil!</h3>
                <p class="mb-0" style="font-size: 15px; opacity: 0.9;">Transaksi penyewaan DVD telah berhasil diproses dan dikonfirmasi.</p>
            </div>
            
            <div class="row g-4 mb-5">
                <div class="col-md-6">
                    <div style="background: rgba(255,255,255,0.12); padding: 20px; border-radius: 12px; border-left: 4px solid rgba(255,255,255,0.8); backdrop-filter: blur(10px);">
                        <h6 class="mb-3" style="font-size: 12px; letter-spacing: 1px; text-transform: uppercase; opacity: 0.85;">Detail Penyewaan</h6>
                        <p class="mb-2 text-white" style="font-size: 16px; font-weight: 600;">Judul: <?php echo htmlspecialchars($rental_details['title'], ENT_QUOTES, 'UTF-8'); ?></p>
                        <p class="mb-2 text-white">Tanggal Sewa: <?php echo date('d M Y', strtotime($rental_details['rental_date'])); ?></p>
                        <p class="mb-2 text-white">Jatuh Tempo: <?php echo date('d M Y', strtotime($rental_details['due_date'])); ?></p>
                        <p class="mb-2 text-white">Durasi: <?php echo $rental_details['days']; ?> hari</p>
                        <p class="mb-2 text-white">Metode Pembayaran: <?php echo ucfirst(htmlspecialchars($rental_details['payment_method'], ENT_QUOTES, 'UTF-8')); ?></p>
                        <p class="mb-0 text-white" style="font-size: 18px; font-weight: 700;">Total: Rp <?php echo number_format($rental_details['total_cost'], 0, ',', '.'); ?></p>
                    </div>
                </div>
                <div class="col-md-6">
                    <div style="background: rgba(255,255,255,0.12); padding: 20px; border-radius: 12px; border-left: 4px solid rgba(255,255,255,0.8); backdrop-filter: blur(10px);">
                        <h6 class="mb-3" style="font-size: 12px; letter-spacing: 1px; text-transform: uppercase; opacity: 0.85;">Opsi Selanjutnya</h6>
                        <p class="mb-3 text-white" style="font-size: 14px;">Informasi pembelian telah dikirim ke email Anda.</p>
                        <?php if ($last_rental_id): ?>
                        <a href="receipt.php?rental_id=<?php echo urlencode($last_rental_id); ?>&auto_print=1" target="_blank" class="btn btn-light btn-lg w-100 mb-3" style="font-weight: 600; border-radius: 10px;">
                            <i class="bi bi-printer me-2"></i>Cetak Struk Pembayaran
                        </a>
                        <?php endif; ?>
                        <a href="my_rentals.php" class="btn btn-light btn-lg w-100" style="font-weight: 600; border-radius: 10px;">
                            <i class="bi bi-list-check me-2"></i>Lanjutkan ke My Rentals
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <!-- QR Code Display -->
    <?php if ($show_qr): ?>
    <div class="card border-0 shadow-lg mt-5" style="animation-delay: 0.2s; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; overflow: hidden; border-radius: 16px;">
        <div class="card-body p-5">
            <div class="text-center mb-5">
                <div class="mb-4" style="font-size: 4rem; opacity: 0.95;"><i class="bi bi-qr-code"></i></div>
                <h3 class="card-title fw-bold mb-2" style="font-size: 26px; letter-spacing: -0.5px;">Scan QR Code untuk Membayar</h3>
                <p class="mb-0" style="font-size: 15px; opacity: 0.9;">Metode Pembayaran: <strong style="font-size: 16px;"><?php echo ucfirst(htmlspecialchars($payment_method, ENT_QUOTES, 'UTF-8')); ?></strong></p>
            </div>
            
            <div class="mb-5 d-flex justify-content-center">
                <div class="p-4 bg-white rounded-4" style="box-shadow: 0 12px 40px rgba(0,0,0,0.15);">
                    <img src="<?php echo htmlspecialchars($qr_image, ENT_QUOTES, 'UTF-8'); ?>" alt="QR Code" class="img-fluid" style="max-width: 300px; border-radius: 12px; display: block;">
                </div>
            </div>

            <div class="row g-4 mb-5">
                <div class="col-md-6">
                    <div style="background: rgba(255,255,255,0.12); padding: 20px; border-radius: 12px; border-left: 4px solid rgba(255,255,255,0.8); backdrop-filter: blur(10px);">
                        <h6 class="mb-3" style="font-size: 12px; letter-spacing: 1px; text-transform: uppercase; opacity: 0.85;">Durasi Sewa</h6>
                        <p class="mb-2 text-white" style="font-size: 24px; font-weight: 700; letter-spacing: -0.5px;"><?php echo $days; ?> Hari</p>
                        <small style="opacity: 0.8;">Jatuh Tempo: <strong style="font-size: 13px;"><?php echo date('d M Y', strtotime($due_date)); ?></strong></small>
                    </div>
                </div>
                <div class="col-md-6">
                    <div style="background: rgba(255,255,255,0.12); padding: 20px; border-radius: 12px; border-left: 4px solid rgba(255,255,255,0.8); backdrop-filter: blur(10px);">
                        <h6 class="mb-3" style="font-size: 12px; letter-spacing: 1px; text-transform: uppercase; opacity: 0.85;">Total Pembayaran</h6>
                        <p class="mb-0 text-white" style="font-size: 28px; font-weight: 700; letter-spacing: -0.5px;">Rp <?php echo number_format($total_cost, 0, ',', '.'); ?></p>
                    </div>
                </div>
            </div>

            <form method="post" class="d-flex gap-3 justify-content-center flex-wrap mb-4">
                <input type="hidden" name="days" value="<?php echo htmlspecialchars($days, ENT_QUOTES, 'UTF-8'); ?>">
                <input type="hidden" name="payment" value="<?php echo htmlspecialchars($payment_method, ENT_QUOTES, 'UTF-8'); ?>">
                <input type="hidden" name="confirm" value="1">
                <button class="btn btn-success btn-lg px-5 py-3" type="submit" style="font-weight: 600; border-radius: 10px; box-shadow: 0 6px 20px rgba(0,0,0,0.2); min-width: 220px;">
                    <i class="bi bi-check-circle me-2"></i>Konfirmasi & Lanjutkan
                </button>
                <a href="browse_dvd.php" class="btn btn-outline-light btn-lg px-5 py-3" style="font-weight: 600; border-radius: 10px; border-width: 2px; min-width: 220px;">
                    <i class="bi bi-arrow-left me-2"></i>Kembali
                </a>
            </form>
        </div>
    </div>

    <!-- Info Alert -->
    <div class="alert mt-5 mb-0 border-0 shadow-sm" style="border-left: 5px solid #0d6efd !important; background: linear-gradient(135deg, #e7f5ff 0%, #e0fffb 100%); color: #0c5aa0;" role="alert">
        <h5 class="alert-heading mb-3 fw-bold" style="font-size: 15px; letter-spacing: 0.3px;">
            <i class="bi bi-info-circle me-2"></i>Informasi Penting
        </h5>
        <ul class="mb-0 small" style="line-height: 1.8;">
            <li class="mb-2">✓ Pastikan Anda sudah melakukan pembayaran sebelum mengklik konfirmasi</li>
            <li class="mb-2">✓ Pesanan Anda akan diproses oleh karyawan kami setelah konfirmasi</li>
            <li class="mb-0">✓ Anda akan menerima notifikasi via email dan WhatsApp saat pesanan disetujui</li>
        </ul>
    </div>
    <?php endif; ?>

</main>

<script>
    // Harga per hari dari PHP
    const pricePerDay = <?php echo $dvd['rental_price'] ?? 0; ?>;

    // Function untuk mengubah durasi sewa
    function changeDays(change) {
        const input = document.getElementById('daysInput');
        let currentDays = parseInt(input.value) || 1;
        let newDays = currentDays + change;

        // Validasi min dan max
        if (newDays < 1) newDays = 1;
        if (newDays > 30) newDays = 30;

        input.value = newDays;
        updatePrice();
    }

    // Function untuk update harga
    function updatePrice() {
        const input = document.getElementById('daysInput');
        const days = parseInt(input.value) || 1;

        // Validasi range
        if (days < 1) {
            input.value = 1;
            return updatePrice();
        }
        if (days > 30) {
            input.value = 30;
            return updatePrice();
        }

        // Format currency
        function formatCurrency(amount) {
            return new Intl.NumberFormat('id-ID', {
                style: 'currency',
                currency: 'IDR',
                minimumFractionDigits: 0,
                maximumFractionDigits: 0
            }).format(amount);
        }

        // Hitung total
        const totalCost = pricePerDay * days;

        // Update display durasi
        document.getElementById('daysDisplay').value = days + ' Hari';

        // Update harga per hari (tetap sama)
        document.getElementById('dayPrice').textContent = formatCurrency(pricePerDay);
        document.getElementById('dayPriceLabel').textContent = formatCurrency(pricePerDay);

        // Update total biaya
        document.getElementById('totalPrice').textContent = formatCurrency(totalCost);
        document.getElementById('totalCostLabel').textContent = days + ' hari × ' + formatCurrency(pricePerDay);

        // Disable/Enable tombol
        document.getElementById('btnMinus').disabled = days <= 1;
        document.getElementById('btnPlus').disabled = days >= 30;

        // Update styling disabled button
        if (days <= 1) {
            document.getElementById('btnMinus').style.opacity = '0.5';
            document.getElementById('btnMinus').style.cursor = 'not-allowed';
        } else {
            document.getElementById('btnMinus').style.opacity = '1';
            document.getElementById('btnMinus').style.cursor = 'pointer';
        }

        if (days >= 30) {
            document.getElementById('btnPlus').style.opacity = '0.5';
            document.getElementById('btnPlus').style.cursor = 'not-allowed';
        } else {
            document.getElementById('btnPlus').style.opacity = '1';
            document.getElementById('btnPlus').style.cursor = 'pointer';
        }
    }

    // Initialize pada page load
    document.addEventListener('DOMContentLoaded', function() {
        updatePrice();
    });

    // Jika input berubah langsung (misalnya paste atau keyboard)
    document.getElementById('daysInput').addEventListener('change', function() {
        updatePrice();
    });

    // Function untuk kirim info email kembali
    function sendInfoEmail() {
        alert('Informasi pembelian telah dikirim kembali ke email Anda.');
        // Di sini bisa tambahkan AJAX untuk kirim email lagi jika diperlukan
    }
</script>

<?php include __DIR__ . '/../inc/admin_footer.php'; ?>
