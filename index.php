<?php require_once 'config.php'; 
$error = '';
if(isset($_SESSION['loggedin']) && $_SESSION['loggedin'] === true) {
    header('Location: dashboard.php');
    exit;
}

if($_POST) {
    $username = trim($_POST['username']);
    $password = md5($_POST['password']); // SIMPEL DULU
    
    $stmt = $pdo->prepare("SELECT id, username, role FROM users WHERE username = ? AND password = ?");
    $stmt->execute([$username, $password]);
    $user = $stmt->fetch();
    
    if($user) {
        $_SESSION['loggedin'] = true;
        $_SESSION['username'] = $user['username'];
        $_SESSION['role'] = $user['role'];
        $_SESSION['user_id'] = $user['id'];
        header('Location: dashboard.php');
        exit;
    } else {
        $error = '❌ Username atau password salah! (admin/12345)';
    }
}

?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>🔐 Login - Manajemen Madrasah MTs</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
    body { 
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%) !important; 
        min-height: 100vh; 
    }
    
    .login-card { 
        max-width: 420px; 
        margin: 120px auto; 
        backdrop-filter: blur(20px);
    }
    
    .card {
        background: rgba(255, 255, 255, 0.15) !important;
        border: 1px solid rgba(255, 255, 255, 0.2) !important;
        box-shadow: 0 20px 40px rgba(0,0,0,0.1) !important;
        border-radius: 20px !important;
    }
    
    .card-body {
        background: #ffffff !important;
        border-radius: 15px !important;
        padding: 2.5rem !important;
    }
    
    /* INPUT FIX - TEXT HITAM JELAS */
    .form-control {
        background: #ffffff !important;
        border: 2px solid #e9ecef !important;
        color: #212529 !important;
        font-weight: 500 !important;
        padding: 12px 15px !important;
        border-radius: 10px !important;
        box-shadow: 0 2px 10px rgba(0,0,0,0.05) !important;
    }
    
    .form-control:focus {
        background: #ffffff !important;
        border-color: #28a745 !important;
        color: #212529 !important;
        box-shadow: 0 0 0 0.25rem rgba(40,167,69,0.25) !important;
    }
    
    .form-label {
        color: #333 !important;
        font-weight: 600 !important;
        margin-bottom: 8px !important;
    }
    
    .btn-login {
        background: linear-gradient(45deg, #28a745, #20c997) !important;
        border: none !important;
        color: white !important;
        font-weight: 600 !important;
        padding: 12px !important;
        border-radius: 12px !important;
        box-shadow: 0 4px 15px rgba(40,167,69,0.3) !important;
        text-transform: uppercase !important;
        letter-spacing: 0.5px !important;
    }
    
    .btn-login:hover {
        background: linear-gradient(45deg, #218838, #1ea085) !important;
        transform: translateY(-2px) !important;
        box-shadow: 0 6px 20px rgba(40,167,69,0.4) !important;
        color: white !important;
    }
    
    .text-white-50 { color: rgba(255,255,255,0.8) !important; }
    .alert { border-radius: 10px !important; }
</style>


</head>
<body>
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-6 col-lg-4">
                <div class="card login-card shadow-lg">
                    <div class="card-body p-5">
                        <div class="text-center mb-4">
    <h3 class="fw-bold mb-0 text-dark shadow-sm">🔐 LOGIN</h3>
    <small class="text-muted mt-1">Sistem Manajemen Madrasah</small>
</div>
                        <?php if($error): ?>
                            <div class="alert alert-danger"><?php echo $error; ?></div>
                        <?php endif; ?>
                        
                        <form method="POST">
                            <div class="mb-3">
                                <label class="form-label text-white">Username</label>
                                <input type="text" class="form-control" name="username" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label text-white">Password</label>
                                <input type="password" class="form-control" name="password" required>
                            </div>
                            <button type="submit" class="btn btn-login w-100 text-white fw-bold py-2">
                                🚀 MASUK
                            </button>
                        </form>
                        
                        <div class="text-center mt-4">
                            <small class="text-dark-50">Default: <strong>admin / 12345</strong></small>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
