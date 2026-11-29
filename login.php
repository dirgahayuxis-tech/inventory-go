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
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=Plus+Jakarta+Sans:wght@600;700;800&family=JetBrains+Mono:wght@500&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <style>
        *{margin:0;padding:0;box-sizing:border-box}
        body{font-family:'Inter',sans-serif;min-height:100vh;overflow-x:hidden;background:#F8FAFC}
        h1,h2,h3,h4,h5,.font-heading{font-family:'Plus Jakarta Sans',sans-serif}
        code,.font-mono{font-family:'JetBrains Mono',monospace}

        /* ── Left Panel: Tech Visual ── */
        .login-visual{
            background: linear-gradient(135deg, #090D16 0%, #0F172A 40%, #1E293B 100%);
            position:relative;
            display:flex;flex-direction:column;justify-content:center;align-items:center;
            padding:3rem 2.5rem;overflow:hidden;min-height:100vh;
        }
        /* Network grid pattern */
        .login-visual::before{
            content:'';position:absolute;inset:0;
            background:
                radial-gradient(circle at 20% 30%, rgba(220,38,38,0.08) 0%, transparent 50%),
                radial-gradient(circle at 80% 70%, rgba(59,130,246,0.06) 0%, transparent 50%),
                url("data:image/svg+xml,%3Csvg width='60' height='60' xmlns='http://www.w3.org/2000/svg'%3E%3Cdefs%3E%3Cpattern id='g' width='60' height='60' patternUnits='userSpaceOnUse'%3E%3Cpath d='M 60 0 L 0 0 0 60' fill='none' stroke='rgba(148,163,184,0.07)' stroke-width='1'/%3E%3C/pattern%3E%3C/defs%3E%3Crect width='60' height='60' fill='url(%23g)'/%3E%3C/svg%3E");
            pointer-events:none;z-index:0;
        }
        /* Glowing orbs */
        .login-visual::after{
            content:'';position:absolute;width:400px;height:400px;
            background:radial-gradient(circle, rgba(220,38,38,0.12) 0%, transparent 70%);
            top:-100px;right:-100px;border-radius:50%;filter:blur(60px);
            pointer-events:none;z-index:0;
        }
        .visual-content{position:relative;z-index:1;max-width:460px;width:100%}
        .brand-logo-visual{
            display:inline-flex;align-items:center;gap:12px;margin-bottom:2rem;
        }
        .brand-dot{
            width:12px;height:12px;background:#DC2626;border-radius:50%;
            box-shadow:0 0 20px rgba(220,38,38,0.5);
        }
        .brand-name-visual{
            font-family:'Plus Jakarta Sans',sans-serif;font-weight:800;font-size:1.6rem;
            color:#fff;letter-spacing:0.5px;
        }
        .visual-tagline{
            font-size:1.05rem;color:#94A3B8;line-height:1.6;margin-bottom:2.5rem;
        }
        .feature-card{
            background:rgba(255,255,255,0.04);
            border:1px solid rgba(255,255,255,0.08);
            border-radius:12px;padding:1rem 1.25rem;
            margin-bottom:0.75rem;
            backdrop-filter:blur(8px);
            transition:border-color 0.3s;
        }
        .feature-card:hover{border-color:rgba(220,38,38,0.3)}
        .feature-icon{
            width:36px;height:36px;border-radius:8px;
            display:flex;align-items:center;justify-content:center;
            font-size:1rem;flex-shrink:0;
        }
        .feature-icon.red{background:rgba(220,38,38,0.15);color:#F87171}
        .feature-icon.blue{background:rgba(59,130,246,0.15);color:#60A5FA}
        .feature-icon.green{background:rgba(16,185,129,0.15);color:#34D399}
        .feature-title{font-weight:600;font-size:0.85rem;color:#E2E8F0}
        .feature-desc{font-size:0.78rem;color:#64748B;margin:0}

        /* ── Right Panel: Login Form ── */
        .login-form-panel{
            display:flex;flex-direction:column;justify-content:center;align-items:center;
            padding:2.5rem;min-height:100vh;background:#fff;
        }
        .login-form-inner{width:100%;max-width:400px}
        .mobile-brand{
            display:none;text-align:center;margin-bottom:2rem;
            padding:1.5rem 1rem;background:linear-gradient(135deg,#0F172A,#1E293B);
            border-radius:16px;
        }
        .mobile-brand .brand-name-visual{font-size:1.3rem}
        .mobile-brand .visual-tagline{font-size:0.8rem;margin:0}
        .login-icon-box{
            width:56px;height:56px;border-radius:14px;
            background:linear-gradient(135deg,#FEE2E2,#FECACA);
            color:#DC2626;display:flex;align-items:center;justify-content:center;
            font-size:1.5rem;margin:0 auto 1.25rem;
        }
        .login-title{font-weight:700;text-align:center;margin-bottom:0.25rem;color:#0F172A;font-size:1.35rem}
        .login-subtitle{text-align:center;color:#64748B;font-size:0.88rem;margin-bottom:2rem}
        .form-label-modern{
            font-size:0.8rem;font-weight:600;color:#475569;
            text-transform:uppercase;letter-spacing:0.5px;margin-bottom:0.4rem;
        }
        .input-modern{
            border:1.5px solid #E2E8F0;border-radius:12px;
            padding:0.7rem 0.9rem 0.7rem 2.8rem;font-size:0.9rem;
            background:#F8FAFC;transition:all 0.2s;
        }
        .input-modern:focus{
            border-color:#DC2626;box-shadow:0 0 0 3px rgba(220,38,38,0.1);
            background:#fff;
        }
        .input-icon-wrapper{position:relative}
        .input-icon-wrapper i.input-icon{
            position:absolute;left:0.9rem;top:50%;transform:translateY(-50%);
            color:#94A3B8;font-size:1rem;pointer-events:none;z-index:2;
        }
        .btn-login{
            background:linear-gradient(135deg,#DC2626,#B91C1C);
            border:none;color:#fff;padding:0.75rem;border-radius:12px;
            font-family:'Plus Jakarta Sans',sans-serif;font-weight:700;
            font-size:0.95rem;width:100%;transition:all 0.25s;
            box-shadow:0 4px 15px rgba(220,38,38,0.25);
        }
        .btn-login:hover{
            background:linear-gradient(135deg,#B91C1C,#991B1B);
            box-shadow:0 6px 20px rgba(220,38,38,0.35);
            transform:translateY(-1px);color:#fff;
        }
        .btn-toggle-pw{
            position:absolute;right:0.75rem;top:50%;transform:translateY(-50%);
            border:none;background:none;color:#94A3B8;cursor:pointer;
            padding:4px;font-size:1.1rem;z-index:2;
        }
        .btn-toggle-pw:hover{color:#475569}
        .alert-login{
            border:none;border-radius:12px;font-size:0.85rem;
            padding:0.65rem 1rem;
            background:linear-gradient(135deg,#FEF2F2,#FEE2E2);
            color:#991B1B;
        }

        /* ── Responsive ── */
        @media(max-width:991.98px){
            .login-visual{display:none!important}
            .mobile-brand{display:block!important}
            .login-form-panel{
                background:linear-gradient(180deg,#F8FAFC 0%,#fff 30%);
                padding:1.5rem;
            }
        }
        @media(max-width:575.98px){
            .login-form-inner{max-width:100%}
            .login-form-panel{padding:1rem}
        }
    </style>
</head>
<body>

<div class="container-fluid p-0">
    <div class="row g-0 min-vh-100">
        <!-- LEFT: Visual Panel (hidden on mobile) -->
        <div class="col-lg-7 login-visual">
            <div class="visual-content">
                <div class="brand-logo-visual">
                    <span class="brand-dot"></span>
                    <span class="brand-name-visual">INVENTORY GO</span>
                </div>
                <p class="visual-tagline">
                    Sistem Manajemen Inventaris & Kontrak Perangkat Jaringan.<br>
                    Pantau, kelola, dan kendalikan seluruh aset infrastruktur dari satu platform terpusat.
                </p>
                <div class="feature-card d-flex align-items-center gap-3">
                    <div class="feature-icon red"><i class="bi bi-upc-scan"></i></div>
                    <div>
                        <div class="feature-title">Pelacakan Serial Number Real-Time</div>
                        <p class="feature-desc">Setiap perangkat dilacak dengan barcode unik dari gudang hingga klien</p>
                    </div>
                </div>
                <div class="feature-card d-flex align-items-center gap-3">
                    <div class="feature-icon blue"><i class="bi bi-file-earmark-lock2"></i></div>
                    <div>
                        <div class="feature-title">Kontrol Kontrak & BAST Digital</div>
                        <p class="feature-desc">Kelola penyerahan, perpanjangan, dan pengembalian perangkat secara digital</p>
                    </div>
                </div>
                <div class="feature-card d-flex align-items-center gap-3">
                    <div class="feature-icon green"><i class="bi bi-shield-check"></i></div>
                    <div>
                        <div class="feature-title">Audit Trail Aset Terpusat</div>
                        <p class="feature-desc">Riwayat perpindahan, perbaikan, dan perubahan status aset tercatat otomatis</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- RIGHT: Login Form -->
        <div class="col-12 col-lg-5 login-form-panel">
            <div class="login-form-inner">
                <!-- Mobile-only brand header -->
                <div class="mobile-brand">
                    <div class="d-flex align-items-center justify-content-center gap-2 mb-2">
                        <span class="brand-dot"></span>
                        <span class="brand-name-visual">INVENTORY GO</span>
                    </div>
                    <p class="visual-tagline mb-0">Sistem Manajemen Inventaris & Kontrak Jaringan</p>
                </div>

                <div class="login-icon-box"><i class="bi bi-hdd-network-fill"></i></div>
                <h4 class="login-title font-heading">Selamat Datang Kembali</h4>
                <p class="login-subtitle">Masuk ke panel manajemen inventaris Anda</p>

                <?php if ($error): ?>
                    <div class="alert alert-login d-flex align-items-center gap-2 mb-3">
                        <i class="bi bi-exclamation-circle-fill"></i> <?= htmlspecialchars($error) ?>
                    </div>
                <?php endif; ?>

                <form method="POST" action="">
                    <div class="mb-3">
                        <label class="form-label form-label-modern">Username</label>
                        <div class="input-icon-wrapper">
                            <i class="bi bi-person input-icon"></i>
                            <input type="text" name="username" class="form-control input-modern" placeholder="Masukkan username" required autofocus>
                        </div>
                    </div>
                    <div class="mb-4">
                        <label class="form-label form-label-modern">Password</label>
                        <div class="input-icon-wrapper">
                            <i class="bi bi-lock input-icon"></i>
                            <input type="password" name="password" id="loginPassword" class="form-control input-modern" placeholder="Masukkan password" required style="padding-right:2.8rem">
                            <button type="button" class="btn-toggle-pw" onclick="togglePw()" tabindex="-1">
                                <i class="bi bi-eye" id="eyeIcon"></i>
                            </button>
                        </div>
                    </div>
                    <button type="submit" class="btn btn-login">
                        <i class="bi bi-box-arrow-in-right me-2"></i>Masuk ke Sistem
                    </button>
                </form>

                <p class="text-center text-muted mt-4" style="font-size:0.78rem">
                    &copy; <?= date('Y') ?> INVENTORY GO &middot; Enterprise Asset Management
                </p>
            </div>
        </div>
    </div>
</div>

<script>
function togglePw(){
    const inp=document.getElementById('loginPassword');
    const ico=document.getElementById('eyeIcon');
    if(inp.type==='password'){inp.type='text';ico.className='bi bi-eye-slash'}
    else{inp.type='password';ico.className='bi bi-eye'}
}
</script>
</body>
</html>
