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
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        html, body {
            min-height: 100vh;
            font-family: 'Inter', sans-serif;
            background: linear-gradient(180deg, #FFFFFF 0%, #FFFFFF 55%, #F8FAFC 100%);
            color: #0F172A;
            overflow-x: hidden;
        }
        h1, h2, h3, h4, h5, .font-heading {
            font-family: 'Plus Jakarta Sans', sans-serif;
        }

        /* ── Interactive Live Data Pulse Canvas ── */
        #networkCanvas {
            position: fixed;
            inset: 0;
            width: 100%;
            height: 100%;
            z-index: 0;
            pointer-events: none;
        }

        /* ── Main Centered Stage ── */
        .login-stage {
            position: relative;
            z-index: 1;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: 2rem 1rem;
            perspective: 1100px;
        }

        /* ── Login Card ── */
        .login-card {
            width: 92%;
            max-width: 420px;
            background: rgba(255, 255, 255, 0.94);
            backdrop-filter: blur(10px);
            -webkit-backdrop-filter: blur(10px);
            border: 1px solid #F1F5F9;
            border-radius: 18px;
            box-shadow: 0 25px 50px -12px rgba(15, 23, 42, 0.10);
            padding: 2.4rem 2.2rem 2.2rem;
            transform-style: preserve-3d;
            transition: transform 0.18s cubic-bezier(0.22, 1, 0.36, 1), box-shadow 0.25s ease;
            animation: cardFadeUp 0.65s cubic-bezier(0.16, 1, 0.3, 1) both;
        }
        @keyframes cardFadeUp {
            from {
                opacity: 0;
                transform: translateY(20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        /* ── Brand Header inside Card ── */
        .brand-wrap {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            margin-bottom: 1.5rem;
        }
        .brand-title {
            font-family: 'Plus Jakarta Sans', sans-serif;
            font-weight: 800;
            font-size: 1.35rem;
            letter-spacing: 0.4px;
            line-height: 1;
        }
        .brand-title .text-dark-part {
            color: #0F172A;
        }
        .brand-title .text-go-part {
            color: #BE123C;
        }

        .login-heading {
            font-weight: 700;
            font-size: 1.35rem;
            color: #0F172A;
            text-align: center;
            margin-bottom: 0.3rem;
        }
        .login-subheading {
            font-size: 0.86rem;
            color: #64748B;
            text-align: center;
            margin-bottom: 1.75rem;
        }

        /* ── Modern Alert Error ── */
        .alert-modern-err {
            background: #FFF1F2;
            border: 1px solid #FECDD3;
            color: #9F1239;
            border-radius: 12px;
            padding: 0.7rem 0.95rem;
            font-size: 0.84rem;
            font-weight: 500;
            display: flex;
            align-items: center;
            gap: 8px;
            margin-bottom: 1.25rem;
            animation: cardFadeUp 0.3s ease both;
        }

        /* ── Form Controls ── */
        .form-label-cap {
            display: block;
            font-size: 11px;
            font-weight: 700;
            letter-spacing: 0.9px;
            text-transform: uppercase;
            color: #475569;
            margin-bottom: 0.45rem;
        }
        .input-wrap {
            position: relative;
        }
        .input-wrap .field-icon {
            position: absolute;
            left: 0.95rem;
            top: 50%;
            transform: translateY(-50%);
            color: #94A3B8;
            font-size: 1rem;
            pointer-events: none;
            transition: color 0.2s ease;
            z-index: 2;
        }
        .form-control-clean {
            width: 100%;
            height: 46px;
            padding: 0.6rem 1rem 0.6rem 2.7rem;
            font-size: 0.9rem;
            color: #0F172A;
            background: #F8FAFC;
            border: 1.5px solid #E2E8F0;
            border-radius: 12px;
            outline: none;
            transition: border-color 0.2s ease, box-shadow 0.2s ease, background-color 0.2s ease;
        }
        .form-control-clean::placeholder {
            color: #94A3B8;
        }
        .form-control-clean:focus {
            background: #FFFFFF;
            border-color: #BE123C;
            box-shadow: 0 0 0 4px rgba(190, 18, 60, 0.10);
        }
        .input-wrap:focus-within .field-icon {
            color: #BE123C;
        }
        .btn-eye {
            position: absolute;
            right: 0.75rem;
            top: 50%;
            transform: translateY(-50%);
            background: transparent;
            border: none;
            color: #94A3B8;
            padding: 4px 6px;
            cursor: pointer;
            font-size: 1.05rem;
            line-height: 1;
            z-index: 2;
            transition: color 0.2s ease;
        }
        .btn-eye:hover {
            color: #0F172A;
        }

        /* ── Crimson Submit Button with Shimmer Sweep ── */
        .btn-crimson {
            position: relative;
            overflow: hidden;
            width: 100%;
            height: 48px;
            border: none;
            border-radius: 12px;
            background: #BE123C;
            color: #FFFFFF;
            font-family: 'Plus Jakarta Sans', sans-serif;
            font-weight: 700;
            font-size: 0.94rem;
            letter-spacing: 0.2px;
            cursor: pointer;
            box-shadow: 0 10px 22px -6px rgba(190, 18, 60, 0.42);
            transition: background-color 0.2s ease, transform 0.2s ease, box-shadow 0.2s ease;
        }
        .btn-crimson::after {
            content: '';
            position: absolute;
            top: 0;
            left: -120%;
            width: 70%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.28), transparent);
            transform: skewX(-22deg);
            transition: left 0.65s ease;
        }
        .btn-crimson:hover {
            background: #9F1239;
            transform: translateY(-1px);
            box-shadow: 0 14px 26px -6px rgba(190, 18, 60, 0.5);
        }
        .btn-crimson:hover::after {
            left: 140%;
        }
        .btn-crimson:active {
            transform: translateY(0);
        }

        /* ── Footer ── */
        .login-footer {
            margin-top: 1.5rem;
            text-align: center;
            font-size: 11px;
            color: #64748B;
            letter-spacing: 0.2px;
        }

        @media (max-width: 575.98px) {
            .login-card {
                padding: 1.9rem 1.4rem 1.75rem;
            }
        }
    </style>
</head>
<body>

<canvas id="networkCanvas"></canvas>

<main class="login-stage">
    <div class="login-card" id="loginCard">
        <!-- Isometric Cube Logo + Brand -->
        <div class="brand-wrap">
            <svg width="34" height="34" viewBox="0 0 40 40" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                <!-- Top face -->
                <path d="M20 3L35 11.5L20 20L5 11.5L20 3Z" fill="#BE123C"/>
                <!-- Left face -->
                <path d="M5 11.5L20 20V37L5 28.5V11.5Z" fill="#0F172A"/>
                <!-- Right face -->
                <path d="M35 11.5L20 20V37L35 28.5V11.5Z" fill="#334155"/>
                <!-- Inner subtle highlight -->
                <path d="M20 3L35 11.5L20 20L5 11.5L20 3Z" stroke="rgba(255,255,255,0.25)" stroke-width="0.8"/>
            </svg>
            <div class="brand-title">
                <span class="text-dark-part">INVENTORY</span> <span class="text-go-part">GO</span>
            </div>
        </div>

        <h4 class="login-heading font-heading">Selamat Datang Kembali</h4>
        <p class="login-subheading">Masuk ke panel manajemen inventaris Anda</p>

        <?php if ($error): ?>
            <div class="alert-modern-err" role="alert">
                <i class="bi bi-exclamation-circle-fill fs-6 flex-shrink-0"></i>
                <span><?= htmlspecialchars($error) ?></span>
            </div>
        <?php endif; ?>

        <form method="POST" action="">
            <div class="mb-3">
                <label for="username" class="form-label-cap">USERNAME</label>
                <div class="input-wrap">
                    <i class="bi bi-person field-icon"></i>
                    <input type="text" id="username" name="username" class="form-control-clean" placeholder="Masukkan username" required autofocus>
                </div>
            </div>

            <div class="mb-4">
                <label for="loginPassword" class="form-label-cap">PASSWORD</label>
                <div class="input-wrap">
                    <i class="bi bi-lock field-icon"></i>
                    <input type="password" id="loginPassword" name="password" class="form-control-clean" placeholder="Masukkan password" required style="padding-right: 2.7rem;">
                    <button type="button" class="btn-eye" onclick="togglePw()" tabindex="-1" aria-label="Tampilkan atau sembunyikan password">
                        <i class="bi bi-eye" id="eyeIcon"></i>
                    </button>
                </div>
            </div>

            <button type="submit" class="btn-crimson">
                Masuk ke Sistem
            </button>
        </form>
    </div>

    <footer class="login-footer">
        &copy; 2026 INVENTORY GO &middot; Enterprise Asset Management
    </footer>
</main>

<script>
function togglePw() {
    const inp = document.getElementById('loginPassword');
    const ico = document.getElementById('eyeIcon');
    if (inp.type === 'password') {
        inp.type = 'text';
        ico.className = 'bi bi-eye-slash';
    } else {
        inp.type = 'password';
        ico.className = 'bi bi-eye';
    }
}

/* ── 3D Subtle Tilt Effect on Login Card (Desktop Only) ── */
(function () {
    const card = document.getElementById('loginCard');
    if (!card) return;

    window.addEventListener('mousemove', function (e) {
        if (window.innerWidth < 992) {
            card.style.transform = '';
            return;
        }
        const rect = card.getBoundingClientRect();
        const cx = rect.left + rect.width / 2;
        const cy = rect.top + rect.height / 2;
        const dx = (e.clientX - cx) / (window.innerWidth / 2);
        const dy = (e.clientY - cy) / (window.innerHeight / 2);
        const rotateY = Math.max(-2.5, Math.min(2.5, dx * 2.5));
        const rotateX = Math.max(-2.5, Math.min(2.5, -dy * 2.5));
        card.style.transform = `rotateX(${rotateX.toFixed(2)}deg) rotateY(${rotateY.toFixed(2)}deg)`;
    });

    document.addEventListener('mouseleave', function () {
        card.style.transform = '';
    });
})();

/* ── Live Data Pulse: 3D Perspective Mesh, Data Packets, Floating Cards & Radar Ripples ── */
(function () {
    const canvas = document.getElementById('networkCanvas');
    if (!canvas) return;
    const ctx = canvas.getContext('2d');

    let width = 0;
    let height = 0;
    let dpr = Math.min(window.devicePixelRatio || 1, 2);

    const mouse = { x: -9999, y: -9999, active: false };
    const nodes = [];
    const edges = [];
    const packets = [];
    const ripples = [];
    const floatingCards = [];

    const FOV = 460;

    function resize() {
        width = window.innerWidth;
        height = window.innerHeight;
        dpr = Math.min(window.devicePixelRatio || 1, 2);
        canvas.width = Math.floor(width * dpr);
        canvas.height = Math.floor(height * dpr);
        ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
        initScene();
    }

    function initScene() {
        nodes.length = 0;
        edges.length = 0;
        packets.length = 0;
        floatingCards.length = 0;

        // 3D Perspective Grid + Organic Offset in lower-to-mid viewport
        const cols = width < 640 ? 7 : 12;
        const rows = width < 640 ? 6 : 8;
        const spreadX = Math.max(width * 1.45, 900);
        const spreadZ = 680;

        for (let r = 0; r < rows; r++) {
            for (let c = 0; c < cols; c++) {
                const nx = (c / (cols - 1) - 0.5) * spreadX + (Math.random() - 0.5) * 75;
                const nz = (r / (rows - 1)) * spreadZ + 80 + (Math.random() - 0.5) * 45;
                const ny = 155 + (Math.random() - 0.5) * 65; // below horizon
                nodes.push({
                    baseX: nx,
                    baseY: ny,
                    baseZ: nz,
                    x: nx,
                    y: ny,
                    z: nz,
                    phase: Math.random() * Math.PI * 2,
                    speed: 0.4 + Math.random() * 0.6,
                    px: 0,
                    py: 0,
                    scale: 1,
                    alpha: 0
                });
            }
        }

        // Build mesh edges between nearby 3D nodes
        const maxDist = width < 640 ? 230 : 210;
        for (let i = 0; i < nodes.length; i++) {
            for (let j = i + 1; j < nodes.length; j++) {
                const dx = nodes[i].baseX - nodes[j].baseX;
                const dy = nodes[i].baseY - nodes[j].baseY;
                const dz = nodes[i].baseZ - nodes[j].baseZ;
                const dist = Math.sqrt(dx * dx + dy * dy + dz * dz);
                if (dist < maxDist) {
                    edges.push([i, j]);
                }
            }
        }

        // Floating Mini Asset Cards
        const cardCount = width < 640 ? 5 : 9;
        for (let i = 0; i < cardCount; i++) {
            const isRed = i % 3 === 0;
            const blurred = i % 2 === 1;
            floatingCards.push({
                x: Math.random() * width,
                y: height * (0.28 + Math.random() * 0.62),
                w: 58 + Math.random() * 34,
                h: 34 + Math.random() * 14,
                vx: (Math.random() - 0.5) * 0.22,
                vy: -0.12 - Math.random() * 0.18,
                isRed,
                blurred,
                alpha: blurred ? 0.08 : 0.13,
                angle: (Math.random() - 0.5) * 0.12
            });
        }
    }

    function spawnPacket() {
        if (edges.length === 0 || packets.length > 26) return;
        const edge = edges[Math.floor(Math.random() * edges.length)];
        const reverse = Math.random() > 0.5;
        packets.push({
            from: reverse ? edge[1] : edge[0],
            to: reverse ? edge[0] : edge[1],
            t: 0,
            speed: 0.012 + Math.random() * 0.018,
            color: Math.random() > 0.42 ? '#E11D48' : '#2563EB'
        });
    }

    window.addEventListener('mousemove', function (e) {
        mouse.x = e.clientX;
        mouse.y = e.clientY;
        mouse.active = true;
    });

    window.addEventListener('mouseleave', function () {
        mouse.active = false;
    });

    window.addEventListener('click', function (e) {
        ripples.push({
            x: e.clientX,
            y: e.clientY,
            r: 4,
            maxR: 170,
            alpha: 0.55
        });
    });

    window.addEventListener('resize', resize);
    resize();

    let lastPacketTime = 0;

    function animate(now) {
        ctx.clearRect(0, 0, width, height);

        const horizonY = height * 0.42;

        // 1. Update & project 3D nodes
        for (let i = 0; i < nodes.length; i++) {
            const n = nodes[i];
            const wave = Math.sin(now * 0.0012 * n.speed + n.phase) * 10;
            const y = n.baseY + wave;
            const scale = FOV / (FOV + n.z);
            const px = width / 2 + n.baseX * scale;
            const py = horizonY + y * scale;

            // Fade smoothly toward top of viewport so top stays clean white
            const verticalFade = Math.max(0, Math.min(1, (py - height * 0.25) / (height * 0.32)));
            const depthFade = Math.max(0.15, Math.min(1, 1 - n.z / 820));

            n.px = px;
            n.py = py;
            n.scale = scale;
            n.alpha = verticalFade * depthFade;
        }

        // 2. Draw Floating Mini Asset Cards
        for (let i = 0; i < floatingCards.length; i++) {
            const c = floatingCards[i];
            c.x += c.vx;
            c.y += c.vy;
            if (c.y + c.h < height * 0.2) {
                c.y = height + 20;
                c.x = Math.random() * width;
            }
            if (c.x < -100) c.x = width + 50;
            if (c.x > width + 100) c.x = -50;

            ctx.save();
            ctx.translate(c.x, c.y);
            ctx.rotate(c.angle);
            if (c.blurred) {
                ctx.filter = 'blur(1.2px)';
            }
            ctx.fillStyle = c.isRed
                ? `rgba(159, 18, 57, ${c.alpha})`
                : `rgba(30, 41, 59, ${c.alpha})`;
            ctx.beginPath();
            ctx.roundRect(0, 0, c.w, c.h, 6);
            ctx.fill();

            // Subtle code lines inside mini card
            ctx.fillStyle = c.isRed
                ? `rgba(255, 255, 255, ${c.alpha * 2.2})`
                : `rgba(255, 255, 255, ${c.alpha * 2.0})`;
            ctx.fillRect(8, 9, c.w * 0.45, 3);
            ctx.fillRect(8, 16, c.w * 0.72, 2.5);
            ctx.fillRect(8, 22, c.w * 0.35, 2.5);
            ctx.restore();
        }

        // 3. Draw 3D Perspective Mesh Edges
        ctx.lineWidth = 1;
        for (let i = 0; i < edges.length; i++) {
            const a = nodes[edges[i][0]];
            const b = nodes[edges[i][1]];
            const edgeAlpha = Math.min(a.alpha, b.alpha) * 0.32;
            if (edgeAlpha <= 0.01) continue;

            ctx.strokeStyle = `rgba(148, 163, 184, ${edgeAlpha.toFixed(3)})`;
            ctx.beginPath();
            ctx.moveTo(a.px, a.py);
            ctx.lineTo(b.px, b.py);
            ctx.stroke();
        }

        // 4. Draw Nodes
        for (let i = 0; i < nodes.length; i++) {
            const n = nodes[i];
            if (n.alpha <= 0.02) continue;
            const radius = Math.max(1.2, 2.4 * n.scale);
            ctx.fillStyle = `rgba(100, 116, 139, ${(n.alpha * 0.45).toFixed(3)})`;
            ctx.beginPath();
            ctx.arc(n.px, n.py, radius, 0, Math.PI * 2);
            ctx.fill();
        }

        // 5. Interactive Mouse Magnetic Connections
        if (mouse.active) {
            for (let i = 0; i < nodes.length; i++) {
                const n = nodes[i];
                if (n.alpha <= 0.03) continue;
                const dx = mouse.x - n.px;
                const dy = mouse.y - n.py;
                const dist = Math.sqrt(dx * dx + dy * dy);
                if (dist < 160) {
                    const lineAlpha = (1 - dist / 160) * 0.42 * n.alpha;
                    ctx.strokeStyle = `rgba(225, 29, 72, ${lineAlpha.toFixed(3)})`;
                    ctx.lineWidth = 1.1;
                    ctx.beginPath();
                    ctx.moveTo(n.px, n.py);
                    ctx.lineTo(mouse.x, mouse.y);
                    ctx.stroke();
                }
            }
        }

        // 6. Glowing Data Packets
        if (now - lastPacketTime > 170) {
            spawnPacket();
            lastPacketTime = now;
        }
        for (let i = packets.length - 1; i >= 0; i--) {
            const p = packets[i];
            p.t += p.speed;
            if (p.t >= 1) {
                packets.splice(i, 1);
                continue;
            }
            const a = nodes[p.from];
            const b = nodes[p.to];
            const x = a.px + (b.px - a.px) * p.t;
            const y = a.py + (b.py - a.py) * p.t;
            const alpha = Math.min(a.alpha, b.alpha);
            if (alpha <= 0.02) continue;

            ctx.save();
            ctx.globalAlpha = Math.min(1, alpha * 1.35);
            ctx.shadowColor = p.color;
            ctx.shadowBlur = 10;
            ctx.fillStyle = p.color;
            ctx.beginPath();
            ctx.arc(x, y, 2.6, 0, Math.PI * 2);
            ctx.fill();
            ctx.restore();
        }

        // 7. Click Radar Ripple Waves
        for (let i = ripples.length - 1; i >= 0; i--) {
            const rp = ripples[i];
            rp.r += 3.8;
            rp.alpha *= 0.96;
            if (rp.r >= rp.maxR || rp.alpha <= 0.015) {
                ripples.splice(i, 1);
                continue;
            }
            ctx.strokeStyle = `rgba(225, 29, 72, ${rp.alpha.toFixed(3)})`;
            ctx.lineWidth = 1.6;
            ctx.beginPath();
            ctx.arc(rp.x, rp.y, rp.r, 0, Math.PI * 2);
            ctx.stroke();
        }

        requestAnimationFrame(animate);
    }

    requestAnimationFrame(animate);
})();
</script>
</body>
</html>
