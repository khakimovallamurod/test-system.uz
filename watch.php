<?php
require_once 'config.php';
require_once 'includes/auth.php';

$is_logged_in = is_logged_in();
$dashboard_url = 'login.php';
if ($is_logged_in) {
    $role = $_SESSION['user_role'] ?? 'user';
    $dashboard_url = $role === 'admin' ? 'admin/dashboard.php' : ($role === 'teacher' ? 'teacher/dashboard.php' : 'index.php');
}

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if (!$id) {
    header("Location: videos.php");
    exit;
}

// Fetch single video
$query = "SELECT v.*, CONCAT(u.first_name, ' ', u.last_name) as teacher_name 
          FROM video_lessons v
          JOIN users u ON u.id = v.teacher_id
          WHERE v.id = $id";
$result = $db->query($query);
$video = $result ? mysqli_fetch_assoc($result) : null;

if (!$video) {
    header("Location: videos.php");
    exit;
}

function extract_youtube_id($url) {
    preg_match('%(?:youtube(?:-nocookie)?\.com/(?:[^/]+/.+/|(?:v|e(?:mbed)?)/|.*[?&]v=)|youtu\.be/)([^"&?/\s]{11})%i', $url, $match);
    return $match[1] ?? null;
}

$yt_id = extract_youtube_id($video['youtube_link']);
$youtube_embed_url = $yt_id ? "https://www.youtube.com/embed/{$yt_id}?autoplay=1&rel=0&modestbranding=1" : "";
$youtube_direct_url = $yt_id ? "https://www.youtube.com/watch?v={$yt_id}" : $video['youtube_link'];
?>
<!DOCTYPE html>
<html lang="uz">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no, viewport-fit=cover">
    <title><?php echo htmlspecialchars($video['title']); ?> — Martaba system</title>
    
    <!-- Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" rel="stylesheet">
    
    <!-- Tailwind CSS -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: { sans: ['Outfit', 'sans-serif'] },
                    colors: {
                        brand: { 400: '#4ade80', 500: '#22c55e', 600: '#16a34a' },
                        dark: { 900: '#0f172a', 950: '#020617' }
                    }
                }
            }
        }
    </script>

    <style>
        body {
            font-family: 'Outfit', sans-serif;
            background-color: #020617;
            color: #f8fafc;
            overflow-x: hidden;
            -webkit-tap-highlight-color: transparent;
        }
        @media (max-width: 768px) {
            body { padding-bottom: calc(4rem + env(safe-area-inset-bottom)); }
        }
        
        .glass-panel {
            background: rgba(15, 23, 42, 0.72);
            border: 1px solid rgba(255, 255, 255, 0.07);
            backdrop-filter: blur(12px);
            -webkit-backdrop-filter: blur(12px);
        }
    </style>
</head>
<body class="min-h-screen flex flex-col selection:bg-brand-500/30 selection:text-white">

    <!-- Navbar -->
    <nav class="fixed top-0 w-full z-40 glass-panel border-b border-white/5 transition-all duration-300">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex items-center justify-between h-20">
                <!-- Logo -->
                <div class="flex-shrink-0 flex items-center gap-3 cursor-pointer hover-target" onclick="window.location.href='index.php'">
                    <div class="w-10 h-10 rounded-xl bg-gradient-to-br from-brand-400 to-blue-500 flex items-center justify-center text-white shadow-lg shadow-brand-500/30">
                        <i class="fas fa-layer-group text-xl"></i>
                    </div>
                    <span class="font-black text-xl tracking-tight text-white">Martaba <span class="text-brand-500">system</span></span>
                </div>
                
                <div class="hidden md:block">
                    <div class="flex items-center space-x-8">
                        <a href="index.php" class="text-slate-300 hover:text-white transition-colors text-sm font-medium">Bosh sahifa</a>
                        <a href="index.php#contests" class="text-slate-300 hover:text-white transition-colors text-sm font-medium">Tanlovlar</a>
                        <a href="videos.php" class="text-brand-400 text-sm font-semibold">Video darslar</a>
                        <a href="index.php#contests" class="text-slate-300 hover:text-white transition-colors text-sm font-medium">Test ishlash</a>
                        <a href="results.php" class="text-slate-300 hover:text-white transition-colors text-sm font-medium">Natijalar</a>
                    </div>
                </div>

                <div class="flex items-center gap-4">
                    <?php if ($is_logged_in): ?>
                        <div class="relative group hidden sm:block">
                            <button class="inline-flex items-center justify-center px-4 py-2 border border-brand-500/30 rounded-xl text-sm font-bold text-white bg-white/5 hover:bg-white/10 transition-all">
                                <i class="fas fa-user-circle text-brand-400 text-lg mr-2"></i>
                                <span><?php echo htmlspecialchars($_SESSION['full_name'] ?? 'Profil'); ?></span>
                                <i class="fas fa-chevron-down ml-2 text-xs text-slate-400"></i>
                            </button>
                            <div class="absolute right-0 mt-2 w-48 rounded-xl shadow-lg bg-dark-900 border border-white/10 opacity-0 invisible group-hover:opacity-100 group-hover:visible transition-all duration-200 z-50">
                                <div class="py-1 rounded-xl glass-panel">
                                    <?php if (isset($_SESSION['user_role']) && $_SESSION['user_role'] !== 'user'): ?>
                                    <a href="<?php echo $dashboard_url; ?>" class="block px-4 py-2 text-sm text-slate-300 hover:bg-white/5 hover:text-white">
                                        <i class="fas fa-tachometer-alt w-5 text-brand-400"></i> Kabinetga o'tish
                                    </a>
                                    <?php endif; ?>
                                    <a href="logout.php" class="block px-4 py-2 text-sm text-red-400 hover:bg-red-500/10">
                                        <i class="fas fa-sign-out-alt w-5"></i> Tizimdan chiqish
                                    </a>
                                </div>
                            </div>
                        </div>
                        <a href="<?php echo $dashboard_url; ?>" class="sm:hidden w-10 h-10 rounded-full border border-brand-500/50 flex items-center justify-center bg-brand-500/10 text-brand-400">
                            <i class="fas fa-user text-lg"></i>
                        </a>
                    <?php else: ?>
                        <a href="login.php" class="inline-flex items-center justify-center px-6 py-2 sm:py-2.5 border border-brand-500/50 rounded-full text-xs sm:text-sm font-bold text-white hover:bg-brand-500/10 transition-all shadow-[0_0_15px_rgba(34,197,94,0.15)]">
                            Kirish <span class="hidden sm:inline">&nbsp;/ Ro'yxatdan o'tish</span>
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </nav>

    <!-- Mobile Bottom Navigation -->
    <div class="md:hidden fixed bottom-0 left-0 w-full z-40 glass-panel border-t border-white/10" style="padding-bottom: env(safe-area-inset-bottom);">
        <div class="flex justify-around items-center h-16 px-2">
            <a href="index.php" class="flex flex-col items-center justify-center w-full h-full text-slate-400 hover:text-white transition-colors">
                <i class="fas fa-home text-xl mb-1"></i>
                <span class="text-[10px] font-medium">Asosiy</span>
            </a>
            <a href="index.php#contests" class="flex flex-col items-center justify-center w-full h-full text-slate-400 hover:text-white transition-colors">
                <i class="fas fa-trophy text-xl mb-1"></i>
                <span class="text-[10px] font-medium">Tanlovlar</span>
            </a>
            <a href="videos.php" class="flex flex-col items-center justify-center w-full h-full text-brand-400 hover:text-brand-300 transition-colors">
                <i class="fas fa-video text-xl mb-1"></i>
                <span class="text-[10px] font-medium">Darslar</span>
            </a>
            <a href="results.php" class="flex flex-col items-center justify-center w-full h-full text-slate-400 hover:text-white transition-colors">
                <i class="fas fa-chart-bar text-xl mb-1"></i>
                <span class="text-[10px] font-medium">Natijalar</span>
            </a>
            <button id="mobile-menu-btn" class="flex flex-col items-center justify-center w-full h-full text-slate-400 hover:text-white transition-colors">
                <i class="fas fa-bars text-xl mb-1"></i>
                <span class="text-[10px] font-medium">Menyu</span>
            </button>
        </div>
    </div>

    <!-- Mobile Drawer Menu -->
    <div id="mobile-menu" class="fixed inset-0 z-50 bg-dark-950/95 backdrop-blur-xl transform translate-x-full transition-transform duration-300 flex flex-col md:hidden">
        <div class="flex items-center justify-between p-6 border-b border-white/10 mt-safe">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-gradient-to-br from-brand-400 to-blue-500 flex items-center justify-center text-white">
                    <i class="fas fa-layer-group text-xl"></i>
                </div>
                <span class="font-black text-xl text-white">Menyu</span>
            </div>
            <button id="close-menu-btn" class="text-slate-400 hover:text-white p-2 text-2xl w-10 h-10 flex items-center justify-center rounded-full bg-white/5 active:bg-white/10">
                <i class="fas fa-times"></i>
            </button>
        </div>
        <div class="flex-1 overflow-y-auto p-6 flex flex-col gap-3">
            <a href="index.php" class="mobile-nav-link flex items-center gap-4 text-lg font-bold text-white p-4 rounded-2xl bg-white/5 border border-white/5 active:bg-brand-500/20 active:border-brand-500/50 transition-all">
                <div class="w-10 h-10 rounded-full bg-brand-500/20 text-brand-400 flex items-center justify-center"><i class="fas fa-home text-lg"></i></div> Bosh sahifa
            </a>
            <a href="index.php#contests" class="mobile-nav-link flex items-center gap-4 text-lg font-bold text-white p-4 rounded-2xl bg-white/5 border border-white/5 active:bg-yellow-500/20 active:border-yellow-500/50 transition-all">
                <div class="w-10 h-10 rounded-full bg-yellow-500/20 text-yellow-400 flex items-center justify-center"><i class="fas fa-trophy text-lg"></i></div> Tanlovlar
            </a>
            <a href="videos.php" class="mobile-nav-link flex items-center gap-4 text-lg font-bold text-white p-4 rounded-2xl bg-white/5 border border-white/5 active:bg-red-500/20 active:border-red-500/50 transition-all">
                <div class="w-10 h-10 rounded-full bg-red-500/20 text-red-400 flex items-center justify-center"><i class="fas fa-video text-lg"></i></div> Video darslar
            </a>
            <a href="results.php" class="mobile-nav-link flex items-center gap-4 text-lg font-bold text-white p-4 rounded-2xl bg-white/5 border border-white/5 active:bg-blue-500/20 active:border-blue-500/50 transition-all">
                <div class="w-10 h-10 rounded-full bg-blue-500/20 text-blue-400 flex items-center justify-center"><i class="fas fa-chart-bar text-lg"></i></div> Natijalar
            </a>
            <div class="mt-auto pt-6">
                <?php if ($is_logged_in): ?>
                    <a href="<?php echo $dashboard_url; ?>" class="mobile-nav-link mb-3 flex items-center justify-center gap-3 text-lg font-bold text-dark-950 p-4 rounded-2xl bg-brand-500 active:bg-brand-600 transition-all shadow-[0_0_20px_rgba(34,197,94,0.3)]">
                        <i class="fas fa-user-circle"></i> Mening profilim
                    </a>
                    <a href="logout.php" class="flex items-center justify-center gap-3 text-lg font-bold text-red-400 p-4 rounded-2xl bg-red-500/10 border border-red-500/20 active:bg-red-500/20 transition-all">
                        <i class="fas fa-sign-out-alt"></i> Tizimdan chiqish
                    </a>
                <?php else: ?>
                    <a href="login.php" class="mobile-nav-link flex items-center justify-center gap-3 text-lg font-bold text-dark-950 p-4 rounded-2xl bg-brand-500 active:bg-brand-600 transition-all shadow-[0_0_20px_rgba(34,197,94,0.3)]">
                        <i class="fas fa-sign-in-alt"></i> Tizimga kirish
                    </a>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Main Content -->
    <main class="flex-1 max-w-5xl mx-auto w-full px-4 sm:px-6 lg:px-8 py-24 lg:py-32 z-10 relative">
        <div class="mb-6 flex justify-between items-center">
            <a href="videos.php" class="inline-flex items-center text-slate-400 hover:text-white transition-colors font-medium">
                <i class="fas fa-arrow-left mr-2"></i> Orqaga qaytish
            </a>
            <?php if ($yt_id): ?>
            <a href="<?php echo $youtube_direct_url; ?>" target="_blank" class="px-4 py-1.5 rounded-full bg-red-600/90 hover:bg-red-500 text-white text-sm font-bold transition-colors shadow-lg flex items-center gap-2" title="Agar video bu yerda ochilmasa, YouTube orqali ko'ring">
                <i class="fab fa-youtube text-lg"></i> <span class="hidden sm:inline">YouTube'da ko'rish</span>
            </a>
            <?php endif; ?>
        </div>
        
        <div class="glass-panel rounded-2xl overflow-hidden border border-white/10 shadow-2xl">
            <!-- Video iframe container -->
            <div class="relative pt-[56.25%] w-full bg-black">
                <?php if ($yt_id): ?>
                    <iframe class="absolute inset-0 w-full h-full" src="<?php echo $youtube_embed_url; ?>" frameborder="0" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture" allowfullscreen></iframe>
                <?php else: ?>
                    <div class="absolute inset-0 flex items-center justify-center bg-dark-900 text-slate-400">
                        Yaroqsiz video havola
                    </div>
                <?php endif; ?>
            </div>
            
            <div class="p-6 md:p-8">
                <h1 class="text-2xl md:text-3xl font-black text-white mb-4"><?php echo htmlspecialchars($video['title']); ?></h1>
                
                <div class="flex flex-wrap items-center gap-4 text-sm text-slate-400 font-medium mb-6 pb-6 border-b border-white/5">
                    <span class="flex items-center gap-2"><i class="fas fa-calendar-alt text-brand-400"></i> <?php echo date('d.m.Y', strtotime($video['created_at'])); ?></span>
                    <span class="hidden sm:inline">•</span>
                    <span class="flex items-center gap-2"><i class="fas fa-chalkboard-teacher text-brand-400"></i> <?php echo htmlspecialchars($video['teacher_name']); ?></span>
                </div>
                
                <?php if (!empty($video['description'])): ?>
                <div class="text-slate-300 leading-relaxed whitespace-pre-wrap text-base">
                    <?php echo htmlspecialchars($video['description']); ?>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </main>

    <!-- Footer -->
    <footer class="border-t border-white/5 relative z-10">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 flex flex-col md:flex-row items-center justify-between gap-4">
            <p class="text-slate-500 text-sm font-medium">
                © <?php echo date('Y'); ?> <span class="text-white">Martaba system</span>. Barcha huquqlar himoyalangan.
            </p>
            <div class="flex items-center gap-4 text-xl">
                <a href="#" class="text-slate-500 hover:text-brand-400 transition-colors"><i class="fab fa-telegram"></i></a>
                <a href="#" class="text-slate-500 hover:text-brand-400 transition-colors"><i class="fab fa-instagram"></i></a>
                <a href="#" class="text-slate-500 hover:text-brand-400 transition-colors"><i class="fab fa-youtube"></i></a>
            </div>
        </div>
    </footer>

    <!-- Scripts -->
    <script>
        // Mobile Drawer logic
        const mobileMenuBtn = document.getElementById('mobile-menu-btn');
        const closeMenuBtn = document.getElementById('close-menu-btn');
        const mobileMenu = document.getElementById('mobile-menu');
        
        function openMenu() {
            mobileMenu.classList.remove('translate-x-full');
            document.body.style.overflow = 'hidden';
        }
        function closeMenu() {
            mobileMenu.classList.add('translate-x-full');
            document.body.style.overflow = '';
        }
        
        if(mobileMenuBtn) mobileMenuBtn.addEventListener('click', openMenu);
        if(closeMenuBtn) closeMenuBtn.addEventListener('click', closeMenu);
        document.querySelectorAll('.mobile-nav-link').forEach(link => link.addEventListener('click', closeMenu));
    </script>
</body>
</html>
