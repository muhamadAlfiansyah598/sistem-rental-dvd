<?php
require_once 'inc/config.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = sanitize($_POST['username']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    $email = sanitize($_POST['email']);
    $full_name = sanitize($_POST['full_name']);
    $phone = sanitize($_POST['phone']);
    $address = sanitize($_POST['address']);
    
    // Validation
    $errors = [];
    
    if (empty($username)) $errors[] = "Username harus diisi";
    if (empty($email)) $errors[] = "Email harus diisi";
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = "Format email tidak valid";
    if (empty($password)) $errors[] = "Password harus diisi";
    if ($password !== $confirm_password) $errors[] = "Password tidak cocok";
    if (strlen($password) < 6) $errors[] = "Password minimal 6 karakter";
    if (empty($full_name)) $errors[] = "Nama lengkap harus diisi";
    
    // Check if username exists
    $check = mysqli_query($conn, "SELECT id FROM users WHERE username = '$username'");
    if (mysqli_num_rows($check) > 0) {
        $errors[] = "Username sudah terdaftar";
    }
    
    // Check if email exists
    $check = mysqli_query($conn, "SELECT id FROM users WHERE email = '$email'");
    if (mysqli_num_rows($check) > 0) {
        $errors[] = "Email sudah terdaftar";
    }
    
    if (empty($errors)) {
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
        
        $sql = "INSERT INTO users (username, password, email, full_name, phone, address, role) 
                VALUES (?, ?, ?, ?, ?, ?, 'user')";
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, "ssssss", $username, $hashed_password, $email, $full_name, $phone, $address);
        
        if (mysqli_stmt_execute($stmt)) {
            redirect('login.php?msg=Pendaftaran berhasil, silakan login');
        } else {
            $errors[] = "Gagal mendaftar: " . mysqli_error($conn);
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register - Rental DVD</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.8.1/font/bootstrap-icons.css">
    <style>
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
        }
        .register-card {
            background: white;
            border-radius: 20px;
            box-shadow: 0 20px 40px rgba(0,0,0,0.1);
        }
    </style>
</head>
<body>
    <div class="container py-5">
        <div class="row justify-content-center">
            <div class="col-md-8 col-lg-6">
                <div class="register-card p-4 p-md-5">
                    <div class="text-center mb-4">
                        <h1 class="h3"><i class="bi bi-person-plus"></i> Daftar Akun Baru</h1>
                        <p class="text-muted">Buat akun untuk mulai menyewa DVD</p>
                    </div>
                    
                    <?php if(!empty($errors)): ?>
                    <div class="alert alert-danger">
                        <ul class="mb-0">
                            <?php foreach($errors as $error): ?>
                            <li><?php echo $error; ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                    <?php endif; ?>
                    
                    <form method="POST">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Username *</label>
                                <input id="username" type="text" name="username" class="form-control" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Email *</label>
                                <input id="email" type="email" name="email" class="form-control" required>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Password *</label>
                                <div class="input-group">
                                    <input id="password" type="password" name="password" class="form-control" required minlength="6">
                                    <button class="btn btn-outline-secondary" type="button" id="togglePassword1">
                                        <i class="bi bi-eye"></i>
                                    </button>
                                </div>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Konfirmasi Password *</label>
                                <div class="input-group">
                                    <input id="confirm_password" type="password" name="confirm_password" class="form-control" required>
                                    <button class="btn btn-outline-secondary" type="button" id="togglePassword2">
                                        <i class="bi bi-eye"></i>
                                    </button>
                                </div>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Nama Lengkap *</label>
                            <input id="full_name" type="text" name="full_name" class="form-control" required>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">No. Telepon</label>
                            <input id="phone" type="tel" name="phone" class="form-control">
                        </div>
                        
                        <div class="mb-4">
                            <label class="form-label">Alamat</label>
                            <textarea id="address" name="address" class="form-control" rows="3"></textarea>
                        </div>
                        
                        <button type="submit" class="btn btn-primary w-100 py-2 mb-3">
                            <i class="bi bi-person-check"></i> Daftar Sekarang
                        </button>
                        
                        <div class="text-center">
                            <small class="text-muted">
                                Sudah punya akun? 
                                <a href="login.php" class="text-decoration-none">Login disini</a>
                            </small>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <?php $hasErrors = !empty($errors); ?>
    <script>
        document.addEventListener('DOMContentLoaded', function(){
            // only clear inputs when page is first loaded without validation errors
            if (!<?php echo $hasErrors ? 'true' : 'false'; ?>) {
                var fields = ['username','email','password','confirm_password','full_name','phone','address'];
                fields.forEach(function(id){
                    var el = document.getElementById(id);
                    if(el) { el.value = ''; }
                });
                var first = document.getElementById('username');
                if(first) first.focus();
            }

            // password toggles
            ['togglePassword1','togglePassword2'].forEach(function(toggleId){
                var btn = document.getElementById(toggleId);
                if(btn) {
                    btn.addEventListener('click', function(){
                        var target = (toggleId === 'togglePassword1') ? 'password' : 'confirm_password';
                        var pwd = document.getElementById(target);
                        var icon = this.querySelector('i');
                        if(pwd.type === 'password'){
                            pwd.type = 'text';
                            icon.classList.remove('bi-eye'); icon.classList.add('bi-eye-slash');
                        } else {
                            pwd.type = 'password';
                            icon.classList.remove('bi-eye-slash'); icon.classList.add('bi-eye');
                        }
                    });
                }
            });
        });
    </script>
</body>
</html>