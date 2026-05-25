<?php
require_once 'inc/config.php';

// Redirect if already logged in
if (isLoggedIn()) {
    $role = $_SESSION['role'] ?? 'user';
    switch($role) {
        case 'admin':
            redirect('admin/dashboard.php');
            break;
        case 'karyawan':
            redirect('karyawan/dashboard.php');
            break;
        default:
            redirect('user/dashboard.php');
    }
}
?>
<?php
$loginWallpaper = null;
foreach (glob(__DIR__ . '/assets/uploads/wallpapers/login_background.*') as $f) {
    if (is_file($f)) { $loginWallpaper = 'assets/uploads/wallpapers/' . basename($f); break; }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Rental DVD</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.8.1/font/bootstrap-icons.css">
    <style>
        body {
<?php if ($loginWallpaper && file_exists(__DIR__ . '/' . $loginWallpaper)): ?>
            background: url('<?php echo $loginWallpaper; ?>') center center / cover no-repeat;
<?php else: ?>
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
<?php endif; ?>
            min-height: 100vh;
        }
        .login-card {
            background: white;
            border-radius: 20px;
            box-shadow: 0 20px 40px rgba(0,0,0,0.1);
            max-width: 400px;
            margin: auto;
        }
        .login-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border-radius: 20px 20px 0 0;
            color: white;
            padding: 30px;
        }
        .role-badge {
            font-size: 0.8rem;
            padding: 3px 10px;
            border-radius: 20px;
        }
        .role-admin { background: #dc3545; color: white; }
        .role-karyawan { background: #fd7e14; color: white; }
        .role-user { background: #198754; color: white; }
    </style>
</head>
<body>
    <div class="container">
        <div class="row justify-content-center align-items-center min-vh-100">
            <div class="col-md-6 col-lg-5">
                <div class="login-card">
                    <div class="login-header text-center">
                        <h1><i class="bi bi-disc"></i> RentalDVD</h1>
                        <p class="mb-0">Sistem Informasi Penyewaan DVD</p>
                    </div>
                    
                    <div class="p-4 p-md-5">
                        <?php if(isset($_GET['msg'])): ?>
                        <div class="alert alert-warning"><?php echo htmlspecialchars($_GET['msg']); ?></div>
                        <?php endif; ?>
                        
                        <form action="check_login.php" method="POST">
                            <div class="mb-3">
                                <label class="form-label">Username</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="bi bi-person"></i></span>
                                    <input id="username" type="text" name="username" class="form-control" autocomplete="off" value="" required>
                                </div>
                            </div>
                            
                            <div class="mb-4">
                                <label class="form-label">Password</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="bi bi-lock"></i></span>
                                    <input id="password" type="password" name="password" class="form-control" autocomplete="off" value="" required>
                                    <button class="btn btn-outline-secondary" type="button" id="togglePassword">
                                        <i class="bi bi-eye"></i>
                                    </button>
                                </div>
                            </div>
                            
                            <button type="submit" class="btn btn-primary w-100 py-2 mb-3">
                                <i class="bi bi-box-arrow-in-right"></i> Login
                            </button>
                            
                            <div class="text-center">
                                <small class="text-muted">
                                    Belum punya akun? 
                                    <a href="register.php" class="text-decoration-none">Daftar sebagai User</a>
                                </small>
                            </div>
                        </form>
                        

                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        // DOM ready helpers
        document.addEventListener('DOMContentLoaded', function(){
            // clear fields and focus username
            var user = document.getElementById('username');
            var pass = document.getElementById('password');
            if(user) { user.value = ''; user.focus(); }
            if(pass) pass.value = '';

            // toggle password visibility
            var toggle = document.getElementById('togglePassword');
            if(toggle) {
                toggle.addEventListener('click', function() {
                    const passwordInput = document.getElementById('password') || document.querySelector('input[name="password"]');
                    const icon = this.querySelector('i');

                    if (passwordInput.type === 'password') {
                        passwordInput.type = 'text';
                        icon.classList.remove('bi-eye');
                        icon.classList.add('bi-eye-slash');
                    } else {
                        passwordInput.type = 'password';
                        icon.classList.remove('bi-eye-slash');
                        icon.classList.add('bi-eye');
                    }
                });
            }
        });
    </script>
</body>
</html>