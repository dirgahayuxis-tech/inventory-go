<?php
require_once 'config/database.php';

if (isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username']);
    $password =$_POST['password'];

    if (empty($username) || empty($password)) {$error = "Username dan password wajib diisi.";
    } else {
        $stmt =$pdo->prepare("SELECT * FROM users WHERE username = :username LIMIT 1");
        $stmt->execute(['username' =>$username]);
        $user =$stmt->fetch();

        if ($user && password_verify($password,$user['password'])) {
            $_SESSION['user_id'] =$user['id'];
            $_SESSION['nama_lengkap'] =$user['nama_lengkap'];
            $_SESSION['role'] =$user['role'];

            header("Location: index.php");
            exit;
        } else {
            $error = "Username atau password yang Anda masukkan salah.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Masuk — INVENTORY GO</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=Poppins:wght@600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <style>
        body {
            font-family: 'Inter', sans-serif;
            background-color: #f8fafc;
            color: #0f172a;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        h1, h2, h3, h4, .font-poppins { font-family: 'Poppins', sans-serif; }
        .login-card {
            width: 100%;
            max-width: 420px;
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 16px;
            box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.04);
            padding: 2.5rem;
        }
        .brand-badge {
            width: 48px;
            height: 48px;
            background: #fef2f2;
            color: #dc2626;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            margin: 0 auto 1rem;
        }
        .form-control {
            padding: 0.65rem 0.9rem;
            border-radius: 10px;
            border-color: #cbd5e1;
            font-size: 0.9rem;
        }
        .form-control:focus {
            border-color: #dc2626;
            box-shadow: 0 0 0 3px rgba(220, 38, 38, 0.12);
        }
        .btn-primary-red {
            background-color: #dc2626;
            border: none;
            color: #fff;
            padding: 0.7rem;
            border-radius: 10px;
            font-family: 'Poppins', sans-serif;
            font-weight: 600;
            font-size: 0.95rem;
            transition: all 0.2s;
        }
        .btn-primary-red:hover {
            background-color: #b91c1c;
            color: #fff;
        }
    </style>
</head>
<body>

<div class="login-card">
    <div class="brand-badge"><i class="bi bi-hdd-rack-fill"></i></div>
    <h4 class="font-poppins fw-bold text-center mb-1">INVENTORY GO</h4>
    <p class="text-muted text-center small mb-4">Sistem Manajemen Inventaris & Kontrak Jaringan</p>

    <?php if ($error): ?>
        <div class="alert alert-danger py-2 px-3 small rounded-3 border-0 d-flex align-items-center gap-2">
            <i class="bi bi-exclamation-circle-fill"></i> <?= htmlspecialchars($error) ?>
        </div>
    <?php endif; ?>

    <form method="POST" action="">
        <div class="mb-3">
            <label class="form-label small fw-semibold text-secondary">Username</label>
            <input type="text" name="username" class="form-control" placeholder="Masukkan username" required autofocus>
        </div>
        <div class="mb-4">
            <label class="form-label small fw-semibold text-secondary">Password</label>
            <input type="password" name="password" class="form-control" placeholder="Masukkan password" required>
        </div>
        <button type="submit" class="btn btn-primary-red w-100">Masuk ke Sistem</button>
    </form>
</div>

</body>
</html>