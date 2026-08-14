<?php
require_once 'config.php';
require_once 'includes/auth.php';

$is_logged_in = is_logged_in();
$dashboard_url = 'login.php';
if ($is_logged_in) {
    $role = $_SESSION['user_role'] ?? 'user';
    $dashboard_url = $role === 'admin' ? 'admin/dashboard.php' : ($role === 'teacher' ? 'teacher/dashboard.php' : 'user/dashboard.php');
}

// Fetch all video lessons
$query = "SELECT v.*, CONCAT(u.first_name, ' ', u.last_name) as teacher_name 
          FROM video_lessons v
          JOIN users u ON u.id = v.teacher_id
          ORDER BY v.created_at DESC";
$result = $db->query($query);
$videos = [];
if($result) {
    while($row = mysqli_fetch_assoc($result)) {
        $videos[] = $row;
    }
}
?>
<!DOCTYPE html>
<html lang="uz" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no, viewport-fit=cover">
    <title>Video Darsliklar — Martaba system</title>
    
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
                        brand: { 50: '#f0fdf4', 100: '#dcfce7', 400: '#4ade80', 500: '#22c55e', 600: '#16a34a', 900: '#14532d' },
                        surface: { 50: '#f8fafc', 100: '#f1f5f9', 200: '#e2e8f0', 800: '#1e293b', 900: '#0f172a' }
                    },
                    animation: {
                        'fade-up': 'fadeUp 1s cubic-bezier(0.16, 1, 0.3, 1) forwards',
                    },
                    keyframes: {
                        fadeUp: {
                            '0%': { opacity: 0, transform: 'translateY(40px)' },
                            '100%': { opacity: 1, transform: 'translateY(0)' },
                        }
                    }
                }
            }
        }
    </script>

    <style>
        body {
            font-family: 'Outfit', sans-serif;
            background-color: #ffffff;
            color: #0f172a;
            overflow-x: hidden;
            -webkit-tap-highlight-color: transparent;
            padding-bottom: env(safe-area-inset-bottom);
        }
        @media (max-width: 768px) {
            body { padding-bottom: calc(4rem + env(safe-area-inset-bottom)); }
        }
        
        .glass-panel {
            background: rgba(255, 255, 255, 0.7);
            border: 1px solid rgba(255, 255, 255, 0.5);
            backdrop-filter: blur(16px);
            -webkit-backdrop-filter: blur(16px);
            box-shadow: 0 4px 30px rgba(0, 0, 0, 0.05);
        }

        .navbar-glass {
            background: rgba(255, 255, 255, 0.85);
            backdrop-filter: blur(20px);
            -webkit-backdrop-filter: blur(20px);
            border-bottom: 1px solid rgba(0, 0, 0, 0.05);
        }

        .video-card {
            background: rgba(255, 255, 255, 0.9);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(226, 232, 240, 0.8);
            box-shadow: 0 10px 40px -10px rgba(0,0,0,0.05);
            transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
        }

        .video-card:hover {
            transform: translateY(-8px);
            box-shadow: 0 20px 40px -15px rgba(34, 197, 94, 0.15);
            border-color: rgba(34, 197, 94, 0.3);
        }
        
        .video-card:hover .play-btn {
            transform: scale(1.1);
            background: rgba(34, 197, 94, 0.9);
            color: white;
        }

        /* Custom Cursor */
        #cursor-dot, #cursor-outline {
            position: fixed;
            top: 0; left: 0;
            transform: translate(-50%, -50%);
            border-radius: 50%;
            z-index: 9999;
            pointer-events: none;
        }
        #cursor-dot {
            width: 8px; height: 8px;
            background-color: #22c55e;
        }
        #cursor-outline {
            width: 40px; height: 40px;
            border: 2px solid rgba(34, 197, 94, 0.5);
            transition: width 0.2s, height 0.2s, background-color 0.2s;
        }

        /* Particles Background */
        .particles-bg {
            position: absolute;
            top: 0; left: 0; right: 0; bottom: 0;
            overflow: hidden;
            z-index: -1;
            background: #f8fafc;
        }
        .particle {
            position: absolute;
            background: rgba(34, 197, 94, 0.1);
            border-radius: 50%;
            animation: float-particle linear infinite;
        }
        @keyframes float-particle {
            0% { transform: translateY(100vh) scale(0); opacity: 0; }
            10% { opacity: 1; }
            90% { opacity: 1; }
            100% { transform: translateY(-100px) scale(1); opacity: 0; }
        }
    </style>
</head>
<body class="min-h-screen flex flex-col bg-surface-50 antialiased selection:bg-brand-500/30 selection:text-brand-900">

    <div id="cursor-dot" class="hidden md:block"></div>
    <div id="cursor-outline" class="hidden md:block"></div>

    <!-- Navbar -->
    <nav id="navbar" class="fixed top-0 w-full z-40 navbar-glass transition-all duration-300">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex items-center justify-between h-20">
                <!-- Logo -->
                <a href="index.php" class="flex-shrink-0 flex items-center gap-3 hover-target group">
                    <img src="assets/img/martaba-logo.png" alt="Martaba system logo" class="h-10 md:h-12 w-auto group-hover:scale-105 transition-transform">
                    <span class="font-black text-xl tracking-tight text-slate-800">Martaba <span class="text-brand-500">system</span></span>
                </a>
                
                <div class="hidden md:block">
                    <div class="flex items-center space-x-8">
                        <a href="index.php" class="text-slate-600 hover:text-brand-600 transition-colors text-sm font-bold hover-target">Bosh sahifa</a>
                        <a href="index.php#contests" class="text-slate-600 hover:text-brand-600 transition-colors text-sm font-bold hover-target">Tanlovlar</a>
                        <a href="videos.php" class="text-brand-600 text-sm font-bold hover-target relative after:absolute after:-bottom-2 after:left-0 after:w-full after:h-0.5 after:bg-brand-500 after:rounded-full">Video darslar</a>
                        <a href="results.php" class="text-slate-600 hover:text-brand-600 transition-colors text-sm font-bold hover-target">Natijalar</a>
                    </div>
                </div>

                <div class="flex items-center gap-4">
                    <?php if ($is_logged_in): ?>
                        <div class="relative group hidden sm:block">
                            <button class="hover-target inline-flex items-center justify-center px-4 py-2 border border-slate-200 rounded-xl text-sm font-bold text-slate-700 bg-white hover:bg-slate-50 transition-all shadow-sm">
                                <i class="fas fa-user-circle text-brand-500 text-lg mr-2"></i>
                                <span><?php echo htmlspecialchars($_SESSION['full_name'] ?? 'Profil'); ?></span>
                                <i class="fas fa-chevron-down ml-2 text-xs text-slate-400"></i>
                            </button>
                            <div class="absolute right-0 mt-2 w-48 rounded-xl shadow-xl bg-white border border-slate-100 opacity-0 invisible group-hover:opacity-100 group-hover:visible transition-all duration-200 z-50 transform origin-top group-hover:translate-y-0 translate-y-2">
                                <div class="py-1 rounded-xl">
                                    <?php if (isset($_SESSION['user_role']) && $_SESSION['user_role'] !== 'user'): ?>
                                    <a href="<?php echo $dashboard_url; ?>" class="hover-target block px-4 py-2.5 text-sm text-slate-600 hover:bg-brand-50 hover:text-brand-600 font-medium">
                                        <i class="fas fa-tachometer-alt w-5 text-brand-500"></i> Kabinetga o'tish
                                    </a>
                                    <?php endif; ?>
                                    <a href="logout.php" class="hover-target block px-4 py-2.5 text-sm text-red-600 hover:bg-red-50 font-medium">
                                        <i class="fas fa-sign-out-alt w-5"></i> Tizimdan chiqish
                                    </a>
                                </div>
                            </div>
                        </div>
                        <a href="<?php echo $dashboard_url; ?>" class="hover-target sm:hidden w-10 h-10 rounded-full border border-slate-200 flex items-center justify-center bg-white shadow-sm text-brand-500">
                            <i class="fas fa-user text-lg"></i>
                        </a>
                    <?php else: ?>
                        <a href="login.php" class="hover-target inline-flex items-center justify-center px-6 py-2.5 border border-transparent rounded-full text-sm font-bold text-white bg-brand-500 hover:bg-brand-600 transition-all shadow-lg shadow-brand-500/30">
                            Kirish <span class="hidden sm:inline">&nbsp;/ Ro'yxatdan o'tish</span>
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </nav>

    <!-- Mobile Bottom Navigation -->
    <div class="md:hidden fixed bottom-0 left-0 w-full z-40 glass-panel border-t border-slate-200" style="padding-bottom: env(safe-area-inset-bottom);">
        <div class="flex justify-around items-center h-16 px-2">
            <a href="index.php" class="flex flex-col items-center justify-center w-full h-full text-slate-400 hover:text-brand-600 transition-colors">
                <i class="fas fa-home text-xl mb-1"></i>
                <span class="text-[10px] font-bold">Asosiy</span>
            </a>
            <a href="index.php#contests" class="flex flex-col items-center justify-center w-full h-full text-slate-400 hover:text-brand-600 transition-colors">
                <i class="fas fa-trophy text-xl mb-1"></i>
                <span class="text-[10px] font-bold">Tanlovlar</span>
            </a>
            <a href="videos.php" class="flex flex-col items-center justify-center w-full h-full text-brand-600 transition-colors">
                <i class="fas fa-video text-xl mb-1"></i>
                <span class="text-[10px] font-bold">Darslar</span>
            </a>
            <a href="results.php" class="flex flex-col items-center justify-center w-full h-full text-slate-400 hover:text-brand-600 transition-colors">
                <i class="fas fa-chart-bar text-xl mb-1"></i>
                <span class="text-[10px] font-bold">Natijalar</span>
            </a>
            <button id="mobile-menu-btn" class="flex flex-col items-center justify-center w-full h-full text-slate-400 hover:text-brand-600 transition-colors">
                <i class="fas fa-bars text-xl mb-1"></i>
                <span class="text-[10px] font-bold">Menyu</span>
            </button>
        </div>
    </div>

    <!-- Mobile Drawer Menu -->
    <div id="mobile-menu" class="fixed inset-0 z-50 bg-slate-900/40 backdrop-blur-sm transform translate-x-full transition-transform duration-300 flex flex-col md:hidden">
        <div class="w-4/5 max-w-sm h-full bg-white ml-auto shadow-2xl flex flex-col transform transition-transform duration-300" id="mobile-menu-content">
            <div class="flex items-center justify-between p-6 border-b border-slate-100 mt-safe">
                <div class="flex items-center gap-3">
                    <img src="assets/img/martaba-logo.png" alt="Martaba system menu" class="h-8 md:h-10 w-auto">
                    <span class="font-black text-xl text-slate-800">Menyu</span>
                </div>
                <button id="close-menu-btn" class="text-slate-400 hover:text-slate-800 p-2 text-2xl w-10 h-10 flex items-center justify-center rounded-full bg-slate-50">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <div class="flex-1 overflow-y-auto p-6 flex flex-col gap-3">
                <a href="index.php" class="mobile-nav-link flex items-center gap-4 text-lg font-bold text-slate-700 p-4 rounded-2xl hover:bg-slate-50 transition-all">
                    <div class="w-10 h-10 rounded-full bg-slate-100 text-slate-500 flex items-center justify-center"><i class="fas fa-home text-lg"></i></div> Bosh sahifa
                </a>
                <a href="index.php#contests" class="mobile-nav-link flex items-center gap-4 text-lg font-bold text-slate-700 p-4 rounded-2xl hover:bg-slate-50 transition-all">
                    <div class="w-10 h-10 rounded-full bg-yellow-50 text-yellow-500 flex items-center justify-center"><i class="fas fa-trophy text-lg"></i></div> Tanlovlar
                </a>
                <a href="videos.php" class="mobile-nav-link flex items-center gap-4 text-lg font-bold text-brand-600 p-4 rounded-2xl bg-brand-50 border border-brand-100 transition-all">
                    <div class="w-10 h-10 rounded-full bg-brand-100 text-brand-600 flex items-center justify-center"><i class="fas fa-video text-lg"></i></div> Video darslar
                </a>
                <a href="results.php" class="mobile-nav-link flex items-center gap-4 text-lg font-bold text-slate-700 p-4 rounded-2xl hover:bg-slate-50 transition-all">
                    <div class="w-10 h-10 rounded-full bg-blue-50 text-blue-500 flex items-center justify-center"><i class="fas fa-chart-bar text-lg"></i></div> Natijalar
                </a>
                <div class="mt-auto pt-6">
                    <?php if ($is_logged_in): ?>
                        <a href="<?php echo $dashboard_url; ?>" class="mobile-nav-link mb-3 flex items-center justify-center gap-3 text-lg font-bold text-white p-4 rounded-2xl bg-brand-500 hover:bg-brand-600 transition-all shadow-lg shadow-brand-500/30">
                            <i class="fas fa-user-circle"></i> Mening profilim
                        </a>
                        <a href="logout.php" class="flex items-center justify-center gap-3 text-lg font-bold text-red-600 p-4 rounded-2xl bg-red-50 hover:bg-red-100 transition-all">
                            <i class="fas fa-sign-out-alt"></i> Tizimdan chiqish
                        </a>
                    <?php else: ?>
                        <a href="login.php" class="mobile-nav-link flex items-center justify-center gap-3 text-lg font-bold text-white p-4 rounded-2xl bg-brand-500 hover:bg-brand-600 transition-all shadow-lg shadow-brand-500/30">
                            <i class="fas fa-sign-in-alt"></i> Tizimga kirish
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Header Section -->
    <header class="pt-32 pb-12 lg:pt-40 lg:pb-16 relative z-10 overflow-hidden">
        <div class="particles-bg" id="particles-container"></div>
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 text-center relative z-10">
            <div class="inline-flex items-center justify-center px-4 py-1.5 rounded-full bg-brand-50 border border-brand-200 text-brand-600 text-sm font-bold tracking-wide uppercase mb-6 shadow-sm animate-fade-up" style="animation-delay: 0.1s">
                <i class="fas fa-play-circle mr-2"></i> Tizimdagi barcha
            </div>
            <h1 class="text-4xl md:text-5xl lg:text-6xl font-black text-slate-800 tracking-tight mb-6 animate-fade-up" style="animation-delay: 0.2s">
                Video <span class="text-transparent bg-clip-text bg-gradient-to-r from-brand-500 to-blue-600">Darsliklar</span>
            </h1>
            <p class="text-lg md:text-xl text-slate-600 max-w-2xl mx-auto leading-relaxed animate-fade-up" style="animation-delay: 0.3s">
                Platformadagi malakali ustozlar tomonidan yaratilgan bepul va foydali video darsliklarni ko'rib o'rganing.
            </p>
        </div>
    </header>

    <!-- Main Content -->
    <main class="flex-1 max-w-7xl mx-auto w-full px-4 sm:px-6 lg:px-8 py-12 lg:py-16 z-10 relative">
        <?php if (empty($videos)): ?>
            <div class="bg-white border border-slate-200 p-16 rounded-3xl text-center shadow-sm max-w-2xl mx-auto animate-fade-up" style="animation-delay: 0.4s">
                <div class="w-24 h-24 rounded-full bg-slate-50 flex items-center justify-center mx-auto mb-6 text-slate-400 shadow-inner">
                    <i class="fas fa-video-slash text-4xl"></i>
                </div>
                <h2 class="text-2xl font-bold text-slate-800 mb-2">Videolar mavjud emas</h2>
                <p class="text-slate-500">Hozircha tizimga hech qanday video dars qo'shilmagan.</p>
            </div>
        <?php else: ?>
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-8">
                <?php foreach ($videos as $index => $video): 
                    $video_path = "uploads/videos/" . $video['video_file'];
                    $delay = 0.4 + ($index * 0.1);
                ?>
                <!-- Video Card -->
                <a href="<?php echo $is_logged_in ? 'watch.php?id=' . $video['id'] : 'login.php'; ?>" class="video-card hover-target group rounded-2xl overflow-hidden cursor-pointer flex flex-col block animate-fade-up" style="animation-delay: <?php echo $delay; ?>s">
                    
                    <!-- Thumbnail Container -->
                    <div class="relative aspect-video overflow-hidden bg-slate-100">
                        <video src="<?php echo htmlspecialchars($video_path); ?>" class="w-full h-full object-cover transition-transform duration-700 group-hover:scale-105" preload="metadata" muted></video>
                        
                        <!-- Overlay & Play Button -->
                        <div class="absolute inset-0 bg-slate-900/10 group-hover:bg-slate-900/30 transition-colors flex items-center justify-center">
                            <div class="play-btn w-16 h-16 rounded-full bg-white/90 backdrop-blur-md flex items-center justify-center text-brand-600 transition-all duration-300 shadow-lg">
                                <i class="fas fa-play text-xl ml-1"></i>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Content -->
                    <div class="p-6 flex-1 flex flex-col bg-white">
                        <div class="flex items-center gap-3 text-xs text-slate-500 mb-3 font-semibold">
                            <span class="flex items-center gap-1.5"><i class="fas fa-calendar-alt"></i> <?php echo date('d.m.Y', strtotime($video['created_at'])); ?></span>
                            <span>•</span>
                            <span class="flex items-center gap-1.5 text-brand-600 bg-brand-50 px-2 py-1 rounded-md"><i class="fas fa-chalkboard-teacher"></i> <?php echo htmlspecialchars($video['teacher_name']); ?></span>
                        </div>
                        
                        <h3 class="text-lg font-bold text-slate-800 mb-2 leading-tight group-hover:text-brand-600 transition-colors">
                            <?php echo htmlspecialchars($video['title']); ?>
                        </h3>
                    </div>
                </a>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </main>

    <!-- Footer -->
    <footer class="border-t border-slate-200 bg-white relative z-10 mt-auto">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 flex flex-col md:flex-row items-center justify-between gap-4">
            <p class="text-slate-500 text-sm font-semibold">
                © <?php echo date('Y'); ?> <span class="text-slate-800">Martaba system</span>. Barcha huquqlar himoyalangan.
            </p>
            <div class="flex items-center gap-4 text-xl">
                <a href="#" class="text-slate-400 hover:text-brand-500 transition-colors hover-target"><i class="fab fa-telegram"></i></a>
                <a href="#" class="text-slate-400 hover:text-brand-500 transition-colors hover-target"><i class="fab fa-instagram"></i></a>
                <a href="#" class="text-slate-400 hover:text-brand-500 transition-colors hover-target"><i class="fab fa-youtube"></i></a>
            </div>
        </div>
    </footer>

    <!-- Scripts -->
    <script>
        // Custom Cursor
        const cursorDot = document.getElementById('cursor-dot');
        const cursorOutline = document.getElementById('cursor-outline');
        
        if (cursorDot && cursorOutline && window.matchMedia("(pointer: fine)").matches) {
            window.addEventListener('mousemove', (e) => {
                const posX = e.clientX;
                const posY = e.clientY;
                
                cursorDot.style.left = `${posX}px`;
                cursorDot.style.top = `${posY}px`;
                
                cursorOutline.animate({
                    left: `${posX}px`,
                    top: `${posY}px`
                }, { duration: 500, fill: "forwards" });
            });
            
            document.querySelectorAll('a, button, .hover-target, input, select').forEach(el => {
                el.addEventListener('mouseenter', () => {
                    cursorOutline.style.width = '60px';
                    cursorOutline.style.height = '60px';
                    cursorOutline.style.backgroundColor = 'rgba(34, 197, 94, 0.1)';
                });
                el.addEventListener('mouseleave', () => {
                    cursorOutline.style.width = '40px';
                    cursorOutline.style.height = '40px';
                    cursorOutline.style.backgroundColor = 'transparent';
                });
            });
        }

        // Particles Background
        function initParticles() {
            const container = document.getElementById('particles-container');
            if (!container) return;
            const particleCount = window.innerWidth < 768 ? 15 : 30;
            
            for (let i = 0; i < particleCount; i++) {
                const particle = document.createElement('div');
                particle.classList.add('particle');
                
                const size = Math.random() * 15 + 5;
                const posX = Math.random() * 100;
                const posY = Math.random() * 100;
                const delay = Math.random() * 5;
                const duration = Math.random() * 10 + 10;
                
                particle.style.width = `${size}px`;
                particle.style.height = `${size}px`;
                particle.style.left = `${posX}%`;
                particle.style.top = `${posY}%`;
                particle.style.animationDelay = `${delay}s`;
                particle.style.animationDuration = `${duration}s`;
                
                container.appendChild(particle);
            }
        }
        initParticles();

        // Mobile Drawer logic
        const mobileMenuBtn = document.getElementById('mobile-menu-btn');
        const closeMenuBtn = document.getElementById('close-menu-btn');
        const mobileMenu = document.getElementById('mobile-menu');
        const mobileMenuContent = document.getElementById('mobile-menu-content');
        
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
        mobileMenu.addEventListener('click', (e) => {
            if (e.target === mobileMenu) closeMenu();
        });
    </script>
</body>
</html>
