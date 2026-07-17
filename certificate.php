<?php
require_once 'config.php';
require_once 'includes/auth.php';

if (!is_logged_in() || !has_role('user')) {
    header("Location: login.php");
    exit;
}

$contest_id = isset($_GET['contest_id']) ? (int)$_GET['contest_id'] : 0;
$user_id = $_SESSION['user_id'];

// Tanlov ma'lumotlari
$contest = $db->get_data_by_table('contests', ['id' => $contest_id]);
if (!$contest) {
    die("Tanlov topilmadi!");
}

// Foydalanuvchi ma'lumotlari
$user = $db->get_data_by_table('users', ['id' => $user_id]);
if (!$user) {
    die("Foydalanuvchi topilmadi!");
}

// Ishtirokchi tekshirish
$check_participant = $db->get_data_by_table('contest_participants', ['user_id' => $user_id, 'contest_id' => $contest_id]);
if (!$check_participant) {
    header("Location: index.php");
    exit;
}

// Ushbu tanlov bo'yicha natijalar
$results_query = "
    SELECT 
        SUM(tr.score) as total_score,
        SUM(tr.total) as total_questions,
        COUNT(DISTINCT tr.test_id) as tests_taken,
        MAX(tr.completed_at) as last_attempt
    FROM test_results tr
    JOIN tests t ON tr.test_id = t.id
    WHERE t.contest_id = $contest_id AND tr.user_id = $user_id
";
$res = $db->query($results_query);
$results = $res ? mysqli_fetch_assoc($res) : null;

if (!$results || (int)$results['tests_taken'] === 0) {
    // Natija yo'q — contest_detail ga qaytarish
    header("Location: contest_detail.php?id=$contest_id");
    exit;
}

$total_score     = (int)$results['total_score'];
$total_questions = (int)$results['total_questions'];
$percentage      = $total_questions > 0 ? round(($total_score / $total_questions) * 100) : 0;
$last_attempt    = $results['last_attempt'] ?? date('Y-m-d H:i:s');

if ($percentage < 55) {
    $_SESSION['flash_error'] = "Sertifikat olish uchun kamida 55% to'plash kerak!";
    header("Location: contest_detail.php?id=$contest_id");
    exit;
}

// Ism familya
$full_name  = trim($user['last_name'] . ' ' . $user['first_name']);
$issue_date = date('d.m.Y', strtotime($last_attempt));
$cert_id    = 'MARZ-' . strtoupper(substr(md5($user_id . $contest_id . $last_attempt), 0, 8));
?>
<!DOCTYPE html>
<html lang="uz">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sertifikat — <?php echo htmlspecialchars($contest['name']); ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700;800;900&family=Playfair+Display:wght@700;900&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
        :root {
            --gold: #f59e0b;
            --gold-light: #fbbf24;
            --gold-dark: #d97706;
            --bg: #020617;
            --panel: rgba(15, 23, 42, 0.6);
            --border: rgba(255,255,255,0.07);
            --green: #22c55e;
        }
        body {
            font-family: 'Outfit', sans-serif;
            background: var(--bg);
            color: #f8fafc;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            align-items: center;
            padding: 2rem 1rem 4rem;
        }

        /* Background */
        .bg-glow {
            position: fixed;
            top: -100px; left: 50%;
            transform: translateX(-50%);
            width: 900px; height: 500px;
            background: radial-gradient(ellipse, rgba(245,158,11,0.07) 0%, transparent 70%);
            pointer-events: none;
            z-index: 0;
        }

        /* Nav */
        .top-nav {
            width: 100%; max-width: 900px;
            display: flex; align-items: center; justify-content: space-between;
            padding: 1rem 0; margin-bottom: 2rem; position: relative; z-index: 10;
        }
        .nav-back {
            display: inline-flex; align-items: center; gap: 0.5rem;
            color: #94a3b8; text-decoration: none; font-size: 0.9rem; font-weight: 600;
            transition: color 0.2s;
        }
        .nav-back:hover { color: #fff; }
        .nav-title { font-weight: 800; font-size: 1rem; color: #fff; }

        /* Certificate Card */
        .cert-wrapper {
            width: 100%; max-width: 860px;
            position: relative; z-index: 10;
        }

        /* Canvas container */
        #cert-canvas-wrap {
            width: 100%;
            background: transparent;
            display: flex;
            justify-content: center;
            margin-bottom: 2rem;
        }

        canvas#certCanvas {
            width: 100%;
            max-width: 860px;
            height: auto;
            display: block;
            border-radius: 20px;
            box-shadow: 0 30px 80px rgba(0,0,0,0.6), 0 0 0 1px rgba(245,158,11,0.15), 0 0 60px rgba(245,158,11,0.08);
        }

        /* Action Buttons */
        .actions {
            display: flex; gap: 1rem; justify-content: center; flex-wrap: wrap;
            position: relative; z-index: 10;
        }
        .btn {
            display: inline-flex; align-items: center; gap: 0.5rem;
            padding: 0.875rem 2rem; border-radius: 14px;
            font-weight: 700; font-size: 1rem; cursor: pointer;
            transition: all 0.2s; text-decoration: none; border: none;
        }
        .btn-gold {
            background: linear-gradient(135deg, #f59e0b, #d97706);
            color: #fff;
            box-shadow: 0 0 25px rgba(245,158,11,0.35);
        }
        .btn-gold:hover {
            background: linear-gradient(135deg, #fbbf24, #f59e0b);
            box-shadow: 0 0 40px rgba(245,158,11,0.5);
            transform: translateY(-2px);
        }
        .btn-outline {
            background: rgba(255,255,255,0.05);
            color: #cbd5e1;
            border: 1px solid rgba(255,255,255,0.12);
        }
        .btn-outline:hover {
            background: rgba(255,255,255,0.1);
            color: #fff;
            transform: translateY(-2px);
        }

        /* Info panel */
        .info-panel {
            width: 100%; max-width: 860px;
            background: var(--panel);
            backdrop-filter: blur(12px);
            border: 1px solid var(--border);
            border-radius: 16px;
            padding: 1.25rem 1.5rem;
            display: flex; align-items: center; justify-content: space-between;
            gap: 1rem; flex-wrap: wrap;
            margin-bottom: 1.5rem;
            position: relative; z-index: 10;
        }
        .info-panel .cert-id {
            font-family: 'Outfit', monospace;
            color: var(--gold);
            font-weight: 700;
            font-size: 0.85rem;
            letter-spacing: 0.05em;
        }
        .info-panel .cert-meta {
            color: #64748b;
            font-size: 0.8rem;
        }

        @media (max-width: 600px) {
            .actions { flex-direction: column; align-items: stretch; }
            .btn { justify-content: center; }
        }
    </style>
</head>
<body>
    <div class="bg-glow"></div>

    <!-- Nav -->
    <div class="top-nav">
        <a href="contest_detail.php?id=<?php echo $contest_id; ?>" class="nav-back">
            <i class="fas fa-arrow-left"></i> Tanlovga qaytish
        </a>
        <span class="nav-title"><i class="fas fa-certificate" style="color: var(--gold); margin-right:6px;"></i>Sertifikat</span>
    </div>

    <div class="cert-wrapper">
        <!-- Info -->
        <div class="info-panel">
            <div>
                <div class="cert-meta">Sertifikat ID</div>
                <div class="cert-id"><?php echo $cert_id; ?></div>
            </div>
            <div style="text-align:right;">
                <div class="cert-meta">Berilgan sana</div>
                <div style="font-weight:700; color:#e2e8f0; font-size:0.9rem;"><?php echo $issue_date; ?></div>
            </div>
        </div>

        <!-- Canvas -->
        <div id="cert-canvas-wrap">
            <canvas id="certCanvas" width="1720" height="1200"></canvas>
        </div>

        <!-- Actions -->
        <div class="actions">
            <button class="btn btn-gold" id="btn-download">
                <i class="fas fa-download"></i> PNG yuklab olish
            </button>
            <button class="btn btn-outline" id="btn-print">
                <i class="fas fa-print"></i> Chop etish
            </button>
            <a href="contest_detail.php?id=<?php echo $contest_id; ?>" class="btn btn-outline">
                <i class="fas fa-arrow-left"></i> Orqaga
            </a>
        </div>
    </div>

    <script>
    const CERT_DATA = {
        fullName:   <?php echo json_encode($full_name); ?>,
        contestName: <?php echo json_encode($contest['name']); ?>,
        score:       <?php echo $total_score; ?>,
        total:       <?php echo $total_questions; ?>,
        percentage:  <?php echo $percentage; ?>,
        date:        <?php echo json_encode($issue_date); ?>,
        certId:      <?php echo json_encode($cert_id); ?>,
        domain:      'martaba.uz'
    };

    const canvas = document.getElementById('certCanvas');
    const ctx    = canvas.getContext('2d');
    const W = canvas.width;
    const H = canvas.height;

    function drawCertificate() {
        ctx.clearRect(0, 0, W, H);

        // === BACKGROUND ===
        const bgGrad = ctx.createLinearGradient(0, 0, W, H);
        bgGrad.addColorStop(0,   '#0a0e1a');
        bgGrad.addColorStop(0.5, '#0d1528');
        bgGrad.addColorStop(1,   '#060c1a');
        ctx.fillStyle = bgGrad;
        ctx.roundRect(0, 0, W, H, 32);
        ctx.fill();

        // === DECORATIVE CORNER PATTERNS ===
        drawCornerOrnament(80, 80, 1);
        drawCornerOrnament(W - 80, 80, 2);
        drawCornerOrnament(80, H - 80, 3);
        drawCornerOrnament(W - 80, H - 80, 4);

        // === OUTER BORDER ===
        const borderGrad = ctx.createLinearGradient(0, 0, W, H);
        borderGrad.addColorStop(0,    '#f59e0b');
        borderGrad.addColorStop(0.25, '#fde68a');
        borderGrad.addColorStop(0.5,  '#f59e0b');
        borderGrad.addColorStop(0.75, '#fde68a');
        borderGrad.addColorStop(1,    '#f59e0b');

        ctx.strokeStyle = borderGrad;
        ctx.lineWidth   = 6;
        ctx.roundRect(24, 24, W - 48, H - 48, 24);
        ctx.stroke();

        // Inner border
        ctx.strokeStyle = 'rgba(245,158,11,0.25)';
        ctx.lineWidth   = 1.5;
        ctx.roundRect(44, 44, W - 88, H - 88, 16);
        ctx.stroke();

        // === GLOWING ORB (top center) ===
        const orbX = W / 2, orbY = 180;
        const orbGrad = ctx.createRadialGradient(orbX, orbY, 0, orbX, orbY, 340);
        orbGrad.addColorStop(0,   'rgba(245,158,11,0.14)');
        orbGrad.addColorStop(0.5, 'rgba(245,158,11,0.05)');
        orbGrad.addColorStop(1,   'rgba(245,158,11,0)');
        ctx.fillStyle = orbGrad;
        ctx.beginPath();
        ctx.arc(orbX, orbY, 340, 0, Math.PI * 2);
        ctx.fill();

        // === SEAL / BADGE (top center) ===
        drawSeal(W / 2, 195, 90);

        // === DOMAIN ===
        ctx.font = 'bold 34px "Outfit", sans-serif';
        ctx.fillStyle = 'rgba(245,158,11,0.6)';
        ctx.textAlign = 'center';
        ctx.letterSpacing = '4px';
        ctx.fillText(CERT_DATA.domain.toUpperCase(), W / 2, 340);
        ctx.letterSpacing = '0px';

        // === TITLE ===
        ctx.font = 'bold 52px "Outfit", sans-serif';
        const titleGrad = ctx.createLinearGradient(W/2 - 300, 0, W/2 + 300, 0);
        titleGrad.addColorStop(0,   '#fde68a');
        titleGrad.addColorStop(0.5, '#ffffff');
        titleGrad.addColorStop(1,   '#fde68a');
        ctx.fillStyle = titleGrad;
        ctx.fillText('ISHTIROK SERTIFIKATI', W / 2, 410);

        // Decorative line under title
        const lineGrad = ctx.createLinearGradient(W/2 - 280, 0, W/2 + 280, 0);
        lineGrad.addColorStop(0,   'transparent');
        lineGrad.addColorStop(0.2, '#f59e0b');
        lineGrad.addColorStop(0.8, '#f59e0b');
        lineGrad.addColorStop(1,   'transparent');
        ctx.strokeStyle = lineGrad;
        ctx.lineWidth = 1.5;
        ctx.beginPath();
        ctx.moveTo(W/2 - 280, 435); ctx.lineTo(W/2 + 280, 435);
        ctx.stroke();

        // === "Taqdim etiladi" ===
        ctx.font = '30px "Outfit", sans-serif';
        ctx.fillStyle = '#94a3b8';
        ctx.fillText('mazkur sertifikat', W / 2, 510);

        // === FULL NAME ===
        ctx.font = 'bold 92px "Outfit", sans-serif';
        const nameGrad = ctx.createLinearGradient(W/2 - 400, 0, W/2 + 400, 0);
        nameGrad.addColorStop(0,   '#fde68a');
        nameGrad.addColorStop(0.5, '#fffbeb');
        nameGrad.addColorStop(1,   '#fde68a');
        ctx.fillStyle = nameGrad;
        ctx.shadowColor = 'rgba(245,158,11,0.4)';
        ctx.shadowBlur  = 30;
        ctx.fillText(CERT_DATA.fullName, W / 2, 630);
        ctx.shadowBlur  = 0;

        // Name underline (decorative)
        ctx.strokeStyle = 'rgba(245,158,11,0.4)';
        ctx.lineWidth   = 1;
        ctx.beginPath();
        ctx.moveTo(W/2 - 380, 655); ctx.lineTo(W/2 + 380, 655);
        ctx.stroke();

        // === CONTEST NAME ===
        ctx.font = '32px "Outfit", sans-serif';
        ctx.fillStyle = '#cbd5e1';
        ctx.fillText("ishtirok etganligi uchun taqdim etiladi", W / 2, 720);

        ctx.font = 'bold 40px "Outfit", sans-serif';
        const cnGrad = ctx.createLinearGradient(W/2 - 350, 0, W/2 + 350, 0);
        cnGrad.addColorStop(0,   '#60a5fa');
        cnGrad.addColorStop(0.5, '#93c5fd');
        cnGrad.addColorStop(1,   '#60a5fa');
        ctx.fillStyle = cnGrad;

        // Wrap long contest name
        const maxWidth = 1100;
        const contestWords = CERT_DATA.contestName;
        wrapText(ctx, `"${contestWords}"`, W / 2, 785, maxWidth, 52, 'bold 40px "Outfit", sans-serif', cnGrad);

        // === SCORE BOX ===
        const scoreBoxY = 880;
        const scoreBoxH = 150;
        const scoreBoxW = 340;
        const scoreBoxX = W/2 - scoreBoxW/2;

        // Score box background
        const sbGrad = ctx.createLinearGradient(scoreBoxX, scoreBoxY, scoreBoxX + scoreBoxW, scoreBoxY + scoreBoxH);
        sbGrad.addColorStop(0, 'rgba(245,158,11,0.15)');
        sbGrad.addColorStop(1, 'rgba(245,158,11,0.05)');
        ctx.fillStyle = sbGrad;
        ctx.roundRect(scoreBoxX, scoreBoxY, scoreBoxW, scoreBoxH, 20);
        ctx.fill();

        ctx.strokeStyle = 'rgba(245,158,11,0.4)';
        ctx.lineWidth   = 1.5;
        ctx.roundRect(scoreBoxX, scoreBoxY, scoreBoxW, scoreBoxH, 20);
        ctx.stroke();

        // Percentage number
        const percColor = CERT_DATA.percentage >= 80 ? '#22c55e' : CERT_DATA.percentage >= 50 ? '#f59e0b' : '#ef4444';
        ctx.font = 'bold 64px "Outfit", sans-serif';
        ctx.fillStyle = percColor;
        ctx.shadowColor = percColor;
        ctx.shadowBlur  = 20;
        ctx.fillText(CERT_DATA.percentage + '%', W/2, scoreBoxY + 80);
        ctx.shadowBlur  = 0;

        ctx.font = '26px "Outfit", sans-serif';
        ctx.fillStyle = '#94a3b8';
        ctx.fillText(`${CERT_DATA.score} / ${CERT_DATA.total} to'g'ri javob`, W/2, scoreBoxY + 120);

        // === BOTTOM ROW: date + cert ID ===
        const bottomY = H - 80;

        // Sana
        ctx.textAlign = 'left';
        ctx.font      = '24px "Outfit", sans-serif';
        ctx.fillStyle = '#475569';
        ctx.fillText('Berilgan sana:', 110, bottomY - 30);
        ctx.font      = 'bold 28px "Outfit", sans-serif';
        ctx.fillStyle = '#94a3b8';
        ctx.fillText(CERT_DATA.date, 110, bottomY + 5);

        // Cert ID
        ctx.textAlign = 'right';
        ctx.font      = '24px "Outfit", sans-serif';
        ctx.fillStyle = '#475569';
        ctx.fillText('Sertifikat ID:', W - 110, bottomY - 30);
        ctx.font      = 'bold 28px "Outfit", sans-serif';
        ctx.fillStyle = '#f59e0b';
        ctx.fillText(CERT_DATA.certId, W - 110, bottomY + 5);

        ctx.textAlign = 'center';
    }

    function wrapText(ctx, text, x, y, maxWidth, lineHeight, font, fillStyle) {
        ctx.font = font;
        ctx.fillStyle = fillStyle;
        const words = text.split(' ');
        let line = '';
        let currentY = y;
        for (let n = 0; n < words.length; n++) {
            const testLine = line + words[n] + ' ';
            const metrics  = ctx.measureText(testLine);
            if (metrics.width > maxWidth && n > 0) {
                ctx.fillText(line.trim(), x, currentY);
                line = words[n] + ' ';
                currentY += lineHeight;
            } else {
                line = testLine;
            }
        }
        ctx.fillText(line.trim(), x, currentY);
    }

    function drawSeal(cx, cy, r) {
        // Outer ring
        const ringGrad = ctx.createLinearGradient(cx - r, cy - r, cx + r, cy + r);
        ringGrad.addColorStop(0,   '#f59e0b');
        ringGrad.addColorStop(0.5, '#fde68a');
        ringGrad.addColorStop(1,   '#d97706');
        ctx.strokeStyle = ringGrad;
        ctx.lineWidth   = 6;
        ctx.beginPath();
        ctx.arc(cx, cy, r, 0, Math.PI * 2);
        ctx.stroke();

        // Inner fill
        const fillGrad = ctx.createRadialGradient(cx, cy - 20, 5, cx, cy, r * 0.9);
        fillGrad.addColorStop(0, '#1e3a5f');
        fillGrad.addColorStop(1, '#0d1528');
        ctx.fillStyle = fillGrad;
        ctx.beginPath();
        ctx.arc(cx, cy, r - 4, 0, Math.PI * 2);
        ctx.fill();

        // Star in center
        drawStar(cx, cy, 5, r * 0.45, r * 0.22);

        // Second inner ring
        ctx.strokeStyle = 'rgba(245,158,11,0.3)';
        ctx.lineWidth   = 1.5;
        ctx.beginPath();
        ctx.arc(cx, cy, r * 0.72, 0, Math.PI * 2);
        ctx.stroke();
    }

    function drawStar(cx, cy, spikes, outerR, innerR) {
        let rot = (Math.PI / 2) * 3;
        const step = Math.PI / spikes;
        ctx.beginPath();
        ctx.moveTo(cx, cy - outerR);
        for (let i = 0; i < spikes; i++) {
            ctx.lineTo(cx + Math.cos(rot) * outerR, cy + Math.sin(rot) * outerR);
            rot += step;
            ctx.lineTo(cx + Math.cos(rot) * innerR, cy + Math.sin(rot) * innerR);
            rot += step;
        }
        ctx.closePath();
        const starGrad = ctx.createRadialGradient(cx, cy, 0, cx, cy, outerR);
        starGrad.addColorStop(0,   '#fde68a');
        starGrad.addColorStop(0.6, '#f59e0b');
        starGrad.addColorStop(1,   '#d97706');
        ctx.fillStyle   = starGrad;
        ctx.shadowColor = 'rgba(245,158,11,0.8)';
        ctx.shadowBlur  = 20;
        ctx.fill();
        ctx.shadowBlur = 0;
    }

    function drawCornerOrnament(x, y, corner) {
        ctx.save();
        ctx.translate(x, y);
        // Flip based on corner
        if (corner === 2) ctx.scale(-1, 1);
        if (corner === 3) ctx.scale(1, -1);
        if (corner === 4) ctx.scale(-1, -1);

        ctx.strokeStyle = 'rgba(245,158,11,0.35)';
        ctx.lineWidth   = 2;
        ctx.lineCap     = 'round';

        // L-bracket
        ctx.beginPath();
        ctx.moveTo(0, 40); ctx.lineTo(0, 0); ctx.lineTo(40, 0);
        ctx.stroke();

        // Dot
        ctx.fillStyle = 'rgba(245,158,11,0.6)';
        ctx.beginPath(); ctx.arc(0, 0, 5, 0, Math.PI * 2); ctx.fill();

        // Small decorative cross
        ctx.strokeStyle = 'rgba(245,158,11,0.2)';
        ctx.lineWidth   = 1;
        ctx.beginPath();
        ctx.moveTo(20, 0); ctx.lineTo(20, 20);
        ctx.moveTo(0, 20); ctx.lineTo(20, 20);
        ctx.stroke();

        ctx.restore();
    }

    // Load Google Font for canvas (Outfit)
    const fontFace = new FontFace('Outfit', 'url(https://fonts.gstatic.com/s/outfit/v11/QGYyz_MVcBeNP4NjuGObqx1XmO1I4TC1C4G-EiAou6Y.woff2)');
    fontFace.load().then(f => {
        document.fonts.add(f);
        return document.fonts.ready;
    }).then(() => {
        drawCertificate();
    }).catch(() => {
        // Fallback: draw without custom font
        drawCertificate();
    });

    // Download PNG
    document.getElementById('btn-download').addEventListener('click', () => {
        const link = document.createElement('a');
        link.download = `sertifikat-${CERT_DATA.certId}.png`;
        link.href     = canvas.toDataURL('image/png', 1.0);
        link.click();
    });

    // Print
    document.getElementById('btn-print').addEventListener('click', () => {
        const img = canvas.toDataURL('image/png', 1.0);
        const win = window.open('', '_blank');
        win.document.write(`
            <html><head><title>Sertifikat</title>
            <style>
                body { margin: 0; background: #fff; display: flex; justify-content: center; align-items: center; min-height: 100vh; }
                img { max-width: 100%; height: auto; }
                @media print { body { background: #fff; } }
            </style></head>
            <body><img src="${img}" onload="window.print(); window.close();"></body></html>
        `);
        win.document.close();
    });
    </script>
</body>
</html>
