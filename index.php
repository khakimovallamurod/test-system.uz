<?php
require_once 'config.php';
require_once 'includes/auth.php';

// PHP va MySQL serverlarining timezone sozlamalari farq qilishi mumkin.
// config.php dagi Asia/Tashkent vaqtini barcha taqqoslashlarda bir xil ishlatamiz.
$current_datetime = date('Y-m-d H:i:s');
$current_datetime_sql = $db->escape($current_datetime);

// Fetch latest contests
$contests_query = "SELECT * FROM contests
                   WHERE status = 'active'
                     AND (
                         TIMESTAMP(date, start_time) > '$current_datetime_sql'
                         OR '$current_datetime_sql' BETWEEN
                             TIMESTAMP(date, start_time)
                             AND TIMESTAMP(
                                 COALESCE(end_date, date),
                                 COALESCE(end_time, '23:59:59')
                             )
                     )
                   ORDER BY TIMESTAMP(date, start_time) ASC";
$result = $db->query($contests_query);
$contests = [];
if($result) {
    while($row = mysqli_fetch_assoc($result)) {
        $contests[] = $row;
    }
}

$is_logged_in = is_logged_in();
$dashboard_url = "login.php";
if ($is_logged_in) {
    $role = $_SESSION['user_role'] ?? 'user';
    $dashboard_url = ($role === 'admin') ? 'admin/dashboard.php' : (($role === 'teacher') ? 'teacher/dashboard.php' : 'user/dashboard.php');
}
?>
<!DOCTYPE html>
<html lang="uz" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Martaba system - Online Test Platformasi</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['Outfit', 'sans-serif'],
                    },
                    colors: {
                        brand: {
                            50: '#f0fdf4',
                            100: '#dcfce7',
                            400: '#4ade80',
                            500: '#22c55e',
                            600: '#16a34a',
                            900: '#14532d',
                        },
                        surface: {
                            50: '#f8fafc',
                            100: '#f1f5f9',
                            200: '#e2e8f0',
                            800: '#1e293b',
                            900: '#0f172a',
                        }
                    },
                    animation: {
                        'blob': 'blob 10s infinite alternate',
                        'fade-up': 'fadeUp 1s cubic-bezier(0.16, 1, 0.3, 1) forwards',
                        'float': 'float 6s ease-in-out infinite',
                        'pulse-slow': 'pulse 4s cubic-bezier(0.4, 0, 0.6, 1) infinite',
                    },
                    keyframes: {
                        blob: {
                            '0%': { transform: 'translate(0px, 0px) scale(1)' },
                            '100%': { transform: 'translate(30px, -50px) scale(1.1)' },
                        },
                        fadeUp: {
                            '0%': { opacity: 0, transform: 'translateY(40px)' },
                            '100%': { opacity: 1, transform: 'translateY(0)' },
                        },
                        float: {
                            '0%, 100%': { transform: 'translateY(0)' },
                            '50%': { transform: 'translateY(-15px)' },
                        }
                    }
                }
            }
        }
    </script>
    <style>
        body {
            background-color: #ffffff;
            color: #0f172a;
            overflow-x: hidden;
            padding-bottom: env(safe-area-inset-bottom);
            position: relative;
        }
        @media (max-width: 768px) {
            body {
                padding-bottom: calc(4rem + env(safe-area-inset-bottom));
            }
        }

        /* Glassmorphism Light */
        .glass-panel {
            background: rgba(255, 255, 255, 0.7);
            backdrop-filter: blur(20px);
            -webkit-backdrop-filter: blur(20px);
            border: 1px solid rgba(255, 255, 255, 0.5);
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.03);
        }

        .glass-card {
            background: rgba(255, 255, 255, 0.9);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(226, 232, 240, 0.8);
            box-shadow: 0 10px 40px -10px rgba(0,0,0,0.05);
        }

        .card-hover {
            transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
        }
        .card-hover:hover {
            transform: translateY(-8px);
            box-shadow: 0 20px 40px -15px rgba(34, 197, 94, 0.15);
            border-color: rgba(34, 197, 94, 0.3);
        }
        
        /* Gradient Text */
        .text-gradient {
            background: linear-gradient(135deg, #16a34a, #2563eb);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }
        
        .bg-gradient-primary {
            background: linear-gradient(135deg, #22c55e, #3b82f6);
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

        /* Animated Particles Background */
        .particles-bg {
            position: absolute;
            width: 100%;
            height: 100%;
            top: 0;
            left: 0;
            overflow: hidden;
            z-index: -1;
            pointer-events: none;
        }
        .particle {
            position: absolute;
            border-radius: 50%;
            background: linear-gradient(135deg, rgba(34,197,94,0.3), rgba(59,130,246,0.3));
            filter: blur(4px);
            animation: float 6s ease-in-out infinite;
        }

        /* Hide scrollbar */
        ::-webkit-scrollbar { width: 8px; }
        ::-webkit-scrollbar-track { background: #f8fafc; }
        ::-webkit-scrollbar-thumb { background: #cbd5e1; border-radius: 4px; }
        ::-webkit-scrollbar-thumb:hover { background: #94a3b8; }
    </style>
</head>
<body class="antialiased selection:bg-brand-500 selection:text-white relative">

    <div id="cursor-dot" class="hidden md:block"></div>
    <div id="cursor-outline" class="hidden md:block"></div>

    <!-- Ambient Background Blobs -->
    <div class="fixed inset-0 overflow-hidden pointer-events-none z-0">
        <div class="absolute top-[-10%] left-[-10%] w-[500px] h-[500px] rounded-full bg-brand-400/10 mix-blend-multiply filter blur-[80px] animate-blob"></div>
        <div class="absolute top-[20%] right-[-10%] w-[600px] h-[600px] rounded-full bg-blue-400/10 mix-blend-multiply filter blur-[100px] animate-blob" style="animation-delay: 2s;"></div>
        <div class="absolute bottom-[-20%] left-[20%] w-[700px] h-[700px] rounded-full bg-emerald-400/10 mix-blend-multiply filter blur-[120px] animate-blob" style="animation-delay: 4s;"></div>
    </div>
    
    <!-- Particles Container -->
    <div id="particles-container" class="particles-bg fixed z-0"></div>

    <!-- Navbar -->
    <nav class="fixed top-0 w-full z-40 glass-panel border-b border-slate-200/50 transition-all duration-300" id="navbar">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex items-center justify-between h-20">
                <!-- Logo -->
                <a href="index.php" class="flex-shrink-0 flex items-center gap-3 cursor-pointer group">
                    <img src="assets/img/martaba-logo.png" alt="Martaba system logo" class="h-10 md:h-12 w-auto group-hover:scale-105 transition-transform">
                    <span class="font-black text-xl tracking-tight text-slate-800">Martaba <span class="text-brand-600">system</span></span>
                </a>
                
                <!-- Desktop Menu -->
                <div class="hidden md:block">
                    <div class="flex items-center space-x-8">
                        <a href="#" class="text-slate-600 hover:text-brand-600 transition-colors text-sm font-semibold">Bosh sahifa</a>
                        <a href="#about" class="text-slate-600 hover:text-brand-600 transition-colors text-sm font-semibold">Haqida</a>
                        <a href="#contests" class="text-slate-600 hover:text-brand-600 transition-colors text-sm font-semibold">Tanlovlar</a>
                        <a href="videos.php" class="text-slate-600 hover:text-brand-600 transition-colors text-sm font-semibold">Video darslar</a>
                        <a href="results.php" class="text-slate-600 hover:text-brand-600 transition-colors text-sm font-semibold">Natijalar</a>
                    </div>
                </div>

                <!-- Action Button -->
                <div class="flex items-center gap-4">
                    <?php if ($is_logged_in): ?>
                        <div class="relative group hidden sm:block">
                            <button class="inline-flex items-center justify-center px-4 py-2 border border-slate-200 rounded-xl text-sm font-bold text-slate-700 bg-white hover:bg-slate-50 transition-all shadow-sm">
                                <i class="fas fa-user-circle text-brand-500 text-lg mr-2"></i>
                                <span><?php echo htmlspecialchars($_SESSION['full_name'] ?? 'Profil'); ?></span>
                                <i class="fas fa-chevron-down ml-2 text-xs text-slate-400"></i>
                            </button>
                            <div class="absolute right-0 mt-2 w-48 rounded-xl shadow-xl bg-white border border-slate-100 opacity-0 invisible group-hover:opacity-100 group-hover:visible transition-all duration-200 transform origin-top-right z-50">
                                <div class="py-1 rounded-xl">
                                    <?php if (isset($_SESSION['user_role']) && $_SESSION['user_role'] !== 'user'): ?>
                                    <a href="<?php echo $dashboard_url; ?>" class="block px-4 py-2 text-sm text-slate-600 hover:bg-slate-50 hover:text-brand-600">
                                        <i class="fas fa-tachometer-alt w-5 text-brand-500"></i> Kabinetga o'tish
                                    </a>
                                    <?php endif; ?>
                                    <a href="logout.php" class="block px-4 py-2 text-sm text-red-500 hover:bg-red-50">
                                        <i class="fas fa-sign-out-alt w-5"></i> Tizimdan chiqish
                                    </a>
                                </div>
                            </div>
                        </div>
                        <!-- Mobile User Avatar Only -->
                        <a href="<?php echo $dashboard_url; ?>" class="sm:hidden w-10 h-10 rounded-full border border-slate-200 flex items-center justify-center bg-white text-brand-500 shadow-sm">
                            <i class="fas fa-user text-lg"></i>
                        </a>
                    <?php else: ?>
                        <a href="login.php" class="inline-flex items-center justify-center px-6 py-2 sm:py-2.5 bg-slate-900 text-white rounded-full text-xs sm:text-sm font-bold hover:bg-slate-800 transition-all shadow-lg shadow-slate-900/20 hover:shadow-xl hover:shadow-slate-900/30">
                            Kirish <span class="hidden sm:inline">&nbsp;/ Ro'yxatdan o'tish</span>
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </nav>

    <!-- Mobile Bottom Navigation -->
    <div class="md:hidden fixed bottom-0 left-0 w-full z-40 glass-panel border-t border-slate-200/50" style="padding-bottom: env(safe-area-inset-bottom);">
        <div class="flex justify-around items-center h-16 px-2">
            <a href="#" class="flex flex-col items-center justify-center w-full h-full text-brand-600 transition-colors">
                <i class="fas fa-home text-xl mb-1"></i>
                <span class="text-[10px] font-medium">Asosiy</span>
            </a>
            <a href="#about" class="flex flex-col items-center justify-center w-full h-full text-slate-400 hover:text-brand-600 transition-colors">
                <i class="fas fa-info-circle text-xl mb-1"></i>
                <span class="text-[10px] font-medium">Haqida</span>
            </a>
            <a href="#contests" class="flex flex-col items-center justify-center w-full h-full text-slate-400 hover:text-brand-600 transition-colors">
                <i class="fas fa-trophy text-xl mb-1"></i>
                <span class="text-[10px] font-medium">Tanlovlar</span>
            </a>
            <a href="videos.php" class="flex flex-col items-center justify-center w-full h-full text-slate-400 hover:text-brand-600 transition-colors">
                <i class="fas fa-video text-xl mb-1"></i>
                <span class="text-[10px] font-medium">Darslar</span>
            </a>
            <button id="mobile-menu-btn" class="flex flex-col items-center justify-center w-full h-full text-slate-400 hover:text-brand-600 transition-colors">
                <i class="fas fa-bars text-xl mb-1"></i>
                <span class="text-[10px] font-medium">Menyu</span>
            </button>
        </div>
    </div>

    <!-- Mobile Fullscreen Drawer Menu -->
    <div id="mobile-menu" class="fixed inset-0 z-50 bg-white/95 backdrop-blur-xl transform translate-x-full transition-transform duration-300 flex flex-col md:hidden">
        <div class="flex items-center justify-between p-6 border-b border-slate-100 mt-safe">
            <div class="flex items-center gap-3">
                <img src="assets/img/martaba-logo.png" alt="Martaba system menu" class="h-8 md:h-10 w-auto">
                <span class="font-black text-xl text-slate-800">Menyu</span>
            </div>
            <button id="close-menu-btn" class="text-slate-400 hover:text-slate-600 p-2 text-2xl w-10 h-10 flex items-center justify-center rounded-full bg-slate-100 active:bg-slate-200">
                <i class="fas fa-times"></i>
            </button>
        </div>
        <div class="flex-1 overflow-y-auto p-6 flex flex-col gap-3">
            <a href="#" class="mobile-nav-link flex items-center gap-4 text-lg font-bold text-slate-700 p-4 rounded-2xl bg-slate-50 border border-slate-100 active:bg-brand-50 active:border-brand-200 transition-all">
                <div class="w-10 h-10 rounded-full bg-brand-100 text-brand-600 flex items-center justify-center"><i class="fas fa-home text-lg"></i></div> Bosh sahifa
            </a>
            <a href="#about" class="mobile-nav-link flex items-center gap-4 text-lg font-bold text-slate-700 p-4 rounded-2xl bg-slate-50 border border-slate-100 active:bg-indigo-50 active:border-indigo-200 transition-all">
                <div class="w-10 h-10 rounded-full bg-indigo-100 text-indigo-600 flex items-center justify-center"><i class="fas fa-info-circle text-lg"></i></div> Platforma haqida
            </a>
            <a href="#contests" class="mobile-nav-link flex items-center gap-4 text-lg font-bold text-slate-700 p-4 rounded-2xl bg-slate-50 border border-slate-100 active:bg-yellow-50 active:border-yellow-200 transition-all">
                <div class="w-10 h-10 rounded-full bg-yellow-100 text-yellow-600 flex items-center justify-center"><i class="fas fa-trophy text-lg"></i></div> Tanlovlar
            </a>
            <a href="videos.php" class="mobile-nav-link flex items-center gap-4 text-lg font-bold text-slate-700 p-4 rounded-2xl bg-slate-50 border border-slate-100 active:bg-red-50 active:border-red-200 transition-all">
                <div class="w-10 h-10 rounded-full bg-red-100 text-red-600 flex items-center justify-center"><i class="fas fa-video text-lg"></i></div> Video darslar
            </a>
            <a href="results.php" class="mobile-nav-link flex items-center gap-4 text-lg font-bold text-slate-700 p-4 rounded-2xl bg-slate-50 border border-slate-100 active:bg-blue-50 active:border-blue-200 transition-all">
                <div class="w-10 h-10 rounded-full bg-blue-100 text-blue-600 flex items-center justify-center"><i class="fas fa-chart-bar text-lg"></i></div> Natijalar
            </a>
            
            <div class="mt-auto pt-6">
                <?php if ($is_logged_in): ?>
                    <a href="<?php echo $dashboard_url; ?>" class="mobile-nav-link mb-3 flex items-center justify-center gap-3 text-lg font-bold text-white p-4 rounded-2xl bg-slate-900 active:bg-slate-800 transition-all shadow-lg shadow-slate-900/20">
                        <i class="fas fa-user-circle"></i> Mening profilim
                    </a>
                    <a href="logout.php" class="flex items-center justify-center gap-3 text-lg font-bold text-red-500 p-4 rounded-2xl bg-red-50 border border-red-100 active:bg-red-100 transition-all">
                        <i class="fas fa-sign-out-alt"></i> Tizimdan chiqish
                    </a>
                <?php else: ?>
                    <a href="login.php" class="mobile-nav-link flex items-center justify-center gap-3 text-lg font-bold text-white p-4 rounded-2xl bg-slate-900 active:bg-slate-800 transition-all shadow-lg shadow-slate-900/20">
                        <i class="fas fa-sign-in-alt"></i> Tizimga kirish
                    </a>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Hero Section -->
    <div class="relative pt-32 pb-20 lg:pt-48 lg:pb-32 overflow-hidden z-10">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 relative">
            <?php if (isset($_SESSION['flash_success'])): ?>
                <script>
                    document.addEventListener('DOMContentLoaded', function() {
                        const Toast = Swal.mixin({
                            toast: true,
                            position: 'top-end',
                            showConfirmButton: false,
                            timer: 3000,
                            timerProgressBar: true,
                            background: '#ffffff',
                            color: '#0f172a',
                            iconColor: '#22c55e',
                            didOpen: (toast) => {
                                toast.onmouseenter = Swal.stopTimer;
                                toast.onmouseleave = Swal.resumeTimer;
                            }
                        });

                        Toast.fire({
                            icon: 'success',
                            title: '<?php echo addslashes(htmlspecialchars($_SESSION['flash_success'])); ?>'
                        });
                    });
                </script>
                <?php unset($_SESSION['flash_success']); ?>
            <?php endif; ?>
            
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-12 lg:gap-8 items-center">
                
                <!-- Left Side: Text and CTA -->
                <div class="text-left relative z-10">
                    <div class="inline-flex items-center px-4 py-2 rounded-full bg-brand-50 border border-brand-100 text-brand-600 text-sm font-semibold mb-8 animate-fade-up shadow-sm">
                        <span class="w-2 h-2 rounded-full bg-brand-500 mr-2 animate-pulse"></span>
                        Ochiq Test Platformasi
                    </div>
                    
                    <h1 class="text-4xl sm:text-5xl md:text-6xl lg:text-[4.5rem] font-black tracking-tight mb-6 sm:mb-8 animate-fade-up leading-[1.1] text-slate-900" style="animation-delay: 0.1s;">
                        Kelajak uchun <br>
                        <span class="text-gradient inline-block mt-2">BILIMINGIZNI</span> <br>
                        sinovdan o'tkazing
                    </h1>
                    
                    <p class="mt-6 max-w-lg text-lg md:text-xl text-slate-500 mb-10 animate-fade-up font-medium" style="animation-delay: 0.2s;">
                        Maktab o'quvchilari va talabalar uchun maxsus ishlab chiqilgan ilg'or online platforma. Video darslar orqali o'rganing va testlar orqali mustahkamlang.
                    </p>
                    
                    <div class="flex flex-col sm:flex-row gap-4 animate-fade-up" style="animation-delay: 0.3s;">
                        <?php if ($is_logged_in): ?>
                            <a href="#contests" class="w-full sm:w-auto px-8 py-4 bg-brand-500 hover:bg-brand-600 text-white font-bold rounded-2xl transition-all flex items-center justify-center gap-3 text-lg shadow-[0_10px_20px_rgba(34,197,94,0.3)] hover:-translate-y-1">
                                <i class="fas fa-rocket"></i> Boshlash
                            </a>
                        <?php else: ?>
                            <a href="register.php" class="w-full sm:w-auto px-8 py-4 bg-slate-900 hover:bg-slate-800 text-white font-bold rounded-2xl transition-all flex items-center justify-center gap-3 text-lg shadow-[0_10px_20px_rgba(15,23,42,0.2)] hover:-translate-y-1">
                                <i class="fas fa-user-plus"></i> Ro'yxatdan o'tish
                            </a>
                        <?php endif; ?>
                        
                        <a href="#about" class="w-full sm:w-auto px-8 py-4 bg-white hover:bg-slate-50 text-slate-700 font-semibold rounded-2xl transition-all flex items-center justify-center gap-3 text-lg border border-slate-200 shadow-sm hover:-translate-y-1">
                            <i class="fas fa-play-circle text-brand-500 text-xl"></i> Platforma haqida
                        </a>
                    </div>

                    <!-- Stats -->
                    <div class="mt-12 sm:mt-16 flex flex-wrap gap-8 sm:gap-12 animate-fade-up" style="animation-delay: 0.4s;">
                        <div>
                            <div class="text-2xl sm:text-3xl font-black text-slate-800 mb-1">10k<span class="text-brand-500">+</span></div>
                            <div class="text-xs text-slate-500 uppercase tracking-wider font-bold">Foydalanuvchi</div>
                        </div>
                        <div class="w-px h-12 bg-slate-200 hidden sm:block"></div>
                        <div>
                            <div class="text-2xl sm:text-3xl font-black text-slate-800 mb-1">500<span class="text-blue-500">+</span></div>
                            <div class="text-xs text-slate-500 uppercase tracking-wider font-bold">Testlar</div>
                        </div>
                        <div class="w-px h-12 bg-slate-200 hidden sm:block"></div>
                        <div>
                            <div class="text-2xl sm:text-3xl font-black text-slate-800 mb-1">50<span class="text-purple-500">+</span></div>
                            <div class="text-xs text-slate-500 uppercase tracking-wider font-bold">Tanlovlar</div>
                        </div>
                    </div>
                </div>

                <!-- Right Side: Hero image -->
                <div class="relative animate-fade-up lg:pl-6" style="animation-delay: 0.3s;">
                    <div class="absolute -inset-4 bg-gradient-to-r from-brand-200 to-blue-200 blur-3xl opacity-50 rounded-full z-0"></div>
                    <div class="relative z-10 bg-white p-3 rounded-[2.5rem] shadow-[0_20px_50px_-12px_rgba(0,0,0,0.1)] border border-slate-100 transform transition-transform duration-700 hover:scale-[1.02]">
                        <div class="rounded-[2rem] overflow-hidden bg-slate-100 relative">
                            <img src="assets/img/bosh-menu.png" alt="Martaba system platformasi" class="w-full aspect-[4/3] md:aspect-[3/2] object-cover object-center relative z-10">
                            <!-- Overlay gradient to blend image nicely if needed -->
                            <div class="absolute inset-0 bg-gradient-to-tr from-slate-900/10 via-transparent to-transparent pointer-events-none rounded-[2rem] z-20"></div>
                        </div>
                        
                        <!-- Floating badges -->
                        <div class="absolute -left-6 top-1/4 bg-white p-4 rounded-2xl shadow-xl border border-slate-100 flex items-center gap-3 animate-float z-30">
                            <div class="w-10 h-10 rounded-full bg-brand-100 text-brand-600 flex items-center justify-center">
                                <i class="fas fa-check"></i>
                            </div>
                            <div>
                                <div class="text-sm font-bold text-slate-800">99.9%</div>
                                <div class="text-[10px] text-slate-500 font-medium">Aniqlik</div>
                            </div>
                        </div>
                        
                        <div class="absolute -right-6 bottom-1/4 bg-white p-4 rounded-2xl shadow-xl border border-slate-100 flex items-center gap-3 animate-float z-30" style="animation-delay: 2s;">
                            <div class="w-10 h-10 rounded-full bg-blue-100 text-blue-600 flex items-center justify-center">
                                <i class="fas fa-clock"></i>
                            </div>
                            <div>
                                <div class="text-sm font-bold text-slate-800">24/7</div>
                                <div class="text-[10px] text-slate-500 font-medium">Monitoring</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- About Section -->
    <section id="about" class="py-24 relative z-10 bg-slate-50/50">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="text-center max-w-3xl mx-auto mb-16 animate-fade-up">
                <h2 class="text-brand-600 font-bold tracking-wider uppercase text-sm mb-3">Platforma haqida</h2>
                <h3 class="text-3xl md:text-5xl font-black text-slate-900 mb-6">Ta'limni yangi bosqichga olib chiqamiz</h3>
                <p class="text-lg text-slate-500">
                    O'quvchilar va talabalar uchun maxsus ishlab chiqilgan tizim. Bizning asosiy maqsadimiz sizni ta'lim muassasalariga kirishga mukammal tayyorlash.
                </p>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-8">
                <!-- Feature 1 -->
                <div class="glass-card p-8 rounded-3xl card-hover animate-fade-up" style="animation-delay: 0.1s;">
                    <div class="w-14 h-14 rounded-2xl bg-blue-100 text-blue-600 flex items-center justify-center text-2xl mb-6 shadow-inner">
                        <i class="fas fa-laptop-code"></i>
                    </div>
                    <h4 class="text-xl font-bold text-slate-900 mb-3">Interaktiv Testlar</h4>
                    <p class="text-slate-500 leading-relaxed mb-6">
                        Turli yo'nalishlar bo'yicha minglab test savollari. O'z bilimingizni real vaqt rejimida tekshiring va natijalaringizni tahlil qiling.
                    </p>
                    <a href="#contests" class="inline-flex items-center text-blue-600 font-bold hover:text-blue-700 transition-colors">
                        Testlarni ko'rish <i class="fas fa-arrow-right ml-2 text-sm"></i>
                    </a>
                </div>

                <!-- Feature 2 -->
                <div class="glass-card p-8 rounded-3xl card-hover relative overflow-hidden animate-fade-up" style="animation-delay: 0.2s;">
                    <div class="absolute top-0 right-0 p-4">
                        <span class="flex h-3 w-3 relative">
                          <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-brand-400 opacity-75"></span>
                          <span class="relative inline-flex rounded-full h-3 w-3 bg-brand-500"></span>
                        </span>
                    </div>
                    <div class="w-14 h-14 rounded-2xl bg-brand-100 text-brand-600 flex items-center justify-center text-2xl mb-6 shadow-inner">
                        <i class="fas fa-video"></i>
                    </div>
                    <h4 class="text-xl font-bold text-slate-900 mb-3">Video Darsliklar</h4>
                    <p class="text-slate-500 leading-relaxed mb-6">
                        Malakali o'qituvchilar tomonidan tayyorlangan sifatli video darslar. Mavzularni tushunish endi yanada oson va qiziqarli.
                    </p>
                    <a href="videos.php" class="inline-flex items-center text-brand-600 font-bold hover:text-brand-700 transition-colors">
                        Darslarga o'tish <i class="fas fa-arrow-right ml-2 text-sm"></i>
                    </a>
                </div>

                <!-- Feature 3 -->
                <div class="glass-card p-8 rounded-3xl card-hover animate-fade-up" style="animation-delay: 0.3s;">
                    <div class="w-14 h-14 rounded-2xl bg-purple-100 text-purple-600 flex items-center justify-center text-2xl mb-6 shadow-inner">
                        <i class="fas fa-chart-line"></i>
                    </div>
                    <h4 class="text-xl font-bold text-slate-900 mb-3">Kuchli Tahlil</h4>
                    <p class="text-slate-500 leading-relaxed mb-6">
                        Har bir ishlagan testingiz va ko'rgan darsingiz bo'yicha mukammal statistika. O'z ustingizda ishlash uchun to'g'ri yo'nalish.
                    </p>
                    <a href="results.php" class="inline-flex items-center text-purple-600 font-bold hover:text-purple-700 transition-colors">
                        Natijalarni ko'rish <i class="fas fa-arrow-right ml-2 text-sm"></i>
                    </a>
                </div>
            </div>
        </div>
    </section>

    <!-- Contests Section -->
    <section id="contests" class="py-24 relative z-10">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex flex-col md:flex-row md:items-end justify-between mb-12 gap-6">
                <div class="max-w-2xl">
                    <h2 class="text-brand-600 font-bold tracking-wider uppercase text-sm mb-3">Tanlovlar</h2>
                    <h3 class="text-3xl md:text-5xl font-black text-slate-900 mb-4">FAOL TANLOVLAR</h3>
                    <p class="text-slate-500 text-lg">O'z bilimingizni sinab ko'rish va boshqalar bilan bellashish uchun hozir qatnashish mumkin bo'lgan tanlovlar ro'yxati.</p>
                </div>
                <a href="#" class="inline-flex items-center px-6 py-3 bg-white border border-slate-200 rounded-xl text-slate-700 font-bold hover:bg-slate-50 hover:text-brand-600 transition-all shadow-sm group">
                    Barchasini ko'rish <i class="fas fa-arrow-right ml-2 group-hover:translate-x-1 transition-transform"></i>
                </a>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-8">
                <?php if (empty($contests)): ?>
                    <div class="col-span-full py-16 text-center text-slate-500 bg-white rounded-3xl border border-slate-100 shadow-sm">
                        <i class="fas fa-ghost text-5xl mb-4 text-slate-300"></i>
                        <p class="text-xl font-semibold text-slate-600">Hozircha faol tanlovlar yo'q</p>
                    </div>
                <?php else: ?>
                    <?php foreach ($contests as $contest): 
                        // Target timestamps
                        $start_timestamp = strtotime($contest['date'] . ' ' . $contest['start_time']);
                        $end_timestamp = (!empty($contest['end_date']) && !empty($contest['end_time'])) ? strtotime($contest['end_date'] . ' ' . $contest['end_time']) : $start_timestamp + (24 * 3600);
                        $now = time();
                        
                        $status = 'active';
                        if ($now < $start_timestamp) {
                            $status = 'upcoming';
                        } elseif ($now > $end_timestamp) {
                            $status = 'ended';
                        }
                    ?>
                    <div class="glass-card rounded-[2rem] overflow-hidden card-hover group flex flex-col bg-white border border-slate-100 shadow-lg shadow-slate-200/50">
                        <!-- Image -->
                        <div class="relative h-56 overflow-hidden bg-slate-100">
                            <?php if($contest['image']): ?>
                                <img src="uploads/<?php echo htmlspecialchars($contest['image']); ?>" class="w-full h-full object-cover transform group-hover:scale-105 transition-transform duration-700" alt="Tanlov">
                            <?php else: ?>
                                <div class="w-full h-full bg-gradient-to-br from-slate-100 to-slate-200 flex items-center justify-center transform group-hover:scale-105 transition-transform duration-700">
                                    <i class="fas fa-trophy text-6xl text-slate-300"></i>
                                </div>
                            <?php endif; ?>
                            <div class="absolute inset-0 bg-gradient-to-t from-slate-900/60 via-slate-900/10 to-transparent"></div>
                            
                            <!-- Status Badge -->
                            <div class="absolute top-4 left-4">
                                <?php if($status === 'ended'): ?>
                                    <span class="px-3 py-1.5 bg-red-500/90 text-white rounded-full text-xs font-bold shadow-sm backdrop-blur-md">
                                        <i class="fas fa-clock mr-1"></i> TUGAGAN
                                    </span>
                                <?php elseif($status === 'active'): ?>
                                    <span class="px-3 py-1.5 bg-brand-500/90 text-white rounded-full text-xs font-bold shadow-sm backdrop-blur-md animate-pulse">
                                        <i class="fas fa-fire mr-1"></i> FAOL
                                    </span>
                                <?php else: ?>
                                    <span class="px-3 py-1.5 bg-blue-500/90 text-white rounded-full text-xs font-bold shadow-sm backdrop-blur-md">
                                        <i class="fas fa-bolt mr-1"></i> KUTILMOQDA
                                    </span>
                                <?php endif; ?>
                            </div>
                        </div>

                        <!-- Content -->
                        <div class="p-6 flex-1 flex flex-col">
                            <h3 class="text-xl font-bold text-slate-900 mb-2 line-clamp-1"><?php echo htmlspecialchars($contest['name']); ?></h3>
                            <p class="text-sm text-slate-500 mb-6 line-clamp-2 flex-1"><?php echo htmlspecialchars($contest['description']); ?></p>
                            
                            <!-- Timer -->
                            <div class="bg-slate-50 rounded-2xl p-4 mb-6 border border-slate-100">
                                <?php if($status === 'ended'): ?>
                                    <div class="text-[10px] text-slate-400 uppercase tracking-widest font-bold mb-2 text-center">Tanlov holati</div>
                                    <div class="text-center font-bold text-red-500 py-2">
                                        Tanlov yakunlangan
                                    </div>
                                <?php elseif($status === 'active'): ?>
                                    <div class="text-[10px] text-slate-400 uppercase tracking-widest font-bold mb-2 text-center">Tanlov holati</div>
                                    <div class="text-center font-bold text-brand-600 py-2 animate-pulse flex justify-center items-center gap-2">
                                        <span class="relative flex h-3 w-3">
                                          <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-brand-400 opacity-75"></span>
                                          <span class="relative inline-flex rounded-full h-3 w-3 bg-brand-500"></span>
                                        </span>
                                        Tanlov jarayonda...
                                    </div>
                                <?php else: ?>
                                    <div class="text-[10px] text-slate-400 uppercase tracking-widest font-bold mb-2 text-center">Boshlanish vaqti</div>
                                    <!-- Countdown Container -->
                                    <div class="countdown-timer flex justify-center gap-2 text-center" data-target="<?php echo date('Y-m-d\TH:i:s', $start_timestamp); ?>">
                                        <div class="flex flex-col">
                                            <span class="days text-xl font-black text-slate-800 w-10 bg-white border border-slate-200 rounded-lg py-1 shadow-sm">00</span>
                                            <span class="text-[9px] text-slate-500 mt-1 uppercase font-bold">Kun</span>
                                        </div>
                                        <span class="text-xl font-black text-slate-300 py-1">:</span>
                                        <div class="flex flex-col">
                                            <span class="hours text-xl font-black text-slate-800 w-10 bg-white border border-slate-200 rounded-lg py-1 shadow-sm">00</span>
                                            <span class="text-[9px] text-slate-500 mt-1 uppercase font-bold">Soat</span>
                                        </div>
                                        <span class="text-xl font-black text-slate-300 py-1">:</span>
                                        <div class="flex flex-col">
                                            <span class="minutes text-xl font-black text-slate-800 w-10 bg-white border border-slate-200 rounded-lg py-1 shadow-sm">00</span>
                                            <span class="text-[9px] text-slate-500 mt-1 uppercase font-bold">Daq</span>
                                        </div>
                                        <span class="text-xl font-black text-slate-300 py-1">:</span>
                                        <div class="flex flex-col">
                                            <span class="seconds text-xl font-black text-brand-600 w-10 bg-brand-50 border border-brand-100 rounded-lg py-1 shadow-sm">00</span>
                                            <span class="text-[9px] text-brand-600 mt-1 uppercase font-bold">Son</span>
                                        </div>
                                    </div>
                                <?php endif; ?>
                            </div>

                            <!-- Button -->
                            <?php if ($is_logged_in): ?>
                                <?php 
                                    $user_id = $_SESSION['user_id'];
                                    $contest_id = $contest['id'];
                                    $check_participant = $db->get_data_by_table('contest_participants', ['user_id' => $user_id, 'contest_id' => $contest_id]);
                                ?>
                                <?php if ($status === 'ended'): ?>
                                    <button class="w-full py-3.5 rounded-xl bg-slate-100 text-slate-400 font-bold cursor-not-allowed border border-slate-200" disabled>Vaqti tugagan</button>
                                <?php elseif ($status === 'active'): ?>
                                    <?php if ($check_participant): ?>
                                        <a href="contest_detail.php?id=<?php echo $contest['id']; ?>" class="w-full py-3.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-bold text-center transition-all shadow-md shadow-blue-600/20 hover:shadow-lg hover:shadow-blue-600/30">
                                            <i class="fas fa-play mr-2"></i> Tanlovga o'tish
                                        </a>
                                    <?php else: ?>
                                        <a href="participate.php?contest_id=<?php echo $contest['id']; ?>" class="w-full py-3.5 rounded-xl bg-brand-500 hover:bg-brand-600 text-white font-bold text-center transition-all shadow-md shadow-brand-500/20 hover:shadow-lg hover:shadow-brand-500/30">Ishtirok etish</a>
                                    <?php endif; ?>
                                <?php else: ?>
                                    <?php if($check_participant): ?>
                                        <button class="w-full py-3.5 rounded-xl bg-brand-50 text-brand-600 font-bold border border-brand-200 cursor-default">
                                            <i class="fas fa-check-circle mr-1"></i> Siz ishtirokchisiz
                                        </button>
                                    <?php else: ?>
                                        <a href="participate.php?contest_id=<?php echo $contest['id']; ?>" class="w-full py-3.5 rounded-xl bg-brand-500 hover:bg-brand-600 text-white font-bold text-center transition-all shadow-md shadow-brand-500/20 hover:shadow-lg hover:shadow-brand-500/30">Ishtirok etish</a>
                                    <?php endif; ?>
                                <?php endif; ?>
                            <?php else: ?>
                                <?php if ($status === 'ended'): ?>
                                    <button class="w-full py-3.5 rounded-xl bg-slate-100 text-slate-400 font-bold cursor-not-allowed border border-slate-200" disabled>Vaqti tugagan</button>
                                <?php else: ?>
                                    <a href="login.php" class="w-full py-3.5 rounded-xl bg-slate-900 hover:bg-slate-800 text-white font-bold text-center transition-all shadow-md shadow-slate-900/20 hover:shadow-lg hover:shadow-slate-900/30">Ishtirok etish</a>
                                <?php endif; ?>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
            
            <div class="mt-10 text-center md:hidden">
                <a href="#" class="inline-flex items-center px-6 py-3 bg-white border border-slate-200 rounded-xl text-slate-700 font-bold hover:bg-slate-50 transition-all shadow-sm">
                    Barchasini ko'rish <i class="fas fa-arrow-right ml-2"></i>
                </a>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer class="bg-white border-t border-slate-200 pt-20 pb-10 relative z-10 mt-12">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="grid grid-cols-1 md:grid-cols-4 gap-12 mb-16">
                <div class="col-span-1 md:col-span-2">
                    <div class="flex items-center gap-3 mb-6">
                        <img src="assets/img/martaba-logo.png" alt="Martaba system logo" class="h-12 w-auto">
                        <span class="font-black text-2xl tracking-tight text-slate-900">Martaba <span class="text-brand-600">system</span></span>
                    </div>
                    <p class="text-slate-500 text-sm leading-relaxed max-w-sm mb-8 font-medium">
                        O'zbekistondagi eng ilg'or online test platformasi. O'quvchilar va talabalar uchun ochiq tanlovlar orqali o'z bilimlarini sinash imkoniyati.
                    </p>
                    <div class="flex space-x-4">
                        <a href="#" class="w-10 h-10 rounded-full bg-slate-100 flex items-center justify-center text-slate-500 hover:bg-brand-500 hover:text-white transition-all shadow-sm hover:shadow-md"><i class="fab fa-telegram-plane"></i></a>
                        <a href="#" class="w-10 h-10 rounded-full bg-slate-100 flex items-center justify-center text-slate-500 hover:bg-brand-500 hover:text-white transition-all shadow-sm hover:shadow-md"><i class="fab fa-instagram"></i></a>
                        <a href="#" class="w-10 h-10 rounded-full bg-slate-100 flex items-center justify-center text-slate-500 hover:bg-brand-500 hover:text-white transition-all shadow-sm hover:shadow-md"><i class="fab fa-facebook-f"></i></a>
                    </div>
                </div>
                
                <div>
                    <h4 class="text-slate-900 font-bold mb-6 text-lg">Platforma</h4>
                    <ul class="space-y-4">
                        <li><a href="#" class="text-slate-500 hover:text-brand-600 text-sm font-medium transition-colors">Bosh sahifa</a></li>
                        <li><a href="#about" class="text-slate-500 hover:text-brand-600 text-sm font-medium transition-colors">Haqida</a></li>
                        <li><a href="#contests" class="text-slate-500 hover:text-brand-600 text-sm font-medium transition-colors">Faol tanlovlar</a></li>
                        <li><a href="#" class="text-slate-500 hover:text-brand-600 text-sm font-medium transition-colors">Video darslar</a></li>
                    </ul>
                </div>
                
                <div>
                    <h4 class="text-slate-900 font-bold mb-6 text-lg">Yordam</h4>
                    <ul class="space-y-4">
                        <li><a href="#" class="text-slate-500 hover:text-brand-600 text-sm font-medium transition-colors">Qoidalari</a></li>
                        <li><a href="#" class="text-slate-500 hover:text-brand-600 text-sm font-medium transition-colors">Yo'riqnoma</a></li>
                        <li><a href="#" class="text-slate-500 hover:text-brand-600 text-sm font-medium transition-colors">Maxfiylik siyosati</a></li>
                        <li><a href="#" class="text-slate-500 hover:text-brand-600 text-sm font-medium transition-colors">Aloqa uchun</a></li>
                    </ul>
                </div>
            </div>
            
            <div class="border-t border-slate-200 pt-8 flex flex-col md:flex-row justify-between items-center gap-4">
                <p class="text-slate-400 text-sm font-medium">© <?php echo date('Y'); ?> Martaba system. Barcha huquqlar himoyalangan.</p>
                <div class="flex items-center gap-2 text-sm font-medium text-slate-400">
                    O'zbekistonda ishlab chiqilgan <i class="fas fa-heart text-red-500"></i>
                </div>
            </div>
        </div>
    </footer>

    <!-- Custom Scripts -->
    <script>
        // Generate Background Particles
        function initParticles() {
            const container = document.getElementById('particles-container');
            const particleCount = window.innerWidth < 768 ? 15 : 30;
            
            for (let i = 0; i < particleCount; i++) {
                const particle = document.createElement('div');
                particle.classList.add('particle');
                
                const size = Math.random() * 15 + 5; // 5px to 20px
                const posX = Math.random() * 100; // 0 to 100%
                const posY = Math.random() * 100; // 0 to 100%
                const delay = Math.random() * 5; // 0 to 5s
                const duration = Math.random() * 10 + 10; // 10s to 20s
                
                particle.style.width = `${size}px`;
                particle.style.height = `${size}px`;
                particle.style.left = `${posX}%`;
                particle.style.top = `${posY}%`;
                particle.style.animationDelay = `${delay}s`;
                particle.style.animationDuration = `${duration}s`;
                
                // Add some variety in colors
                if (Math.random() > 0.5) {
                    particle.style.background = 'linear-gradient(135deg, rgba(59,130,246,0.3), rgba(168,85,247,0.3))';
                }
                
                container.appendChild(particle);
            }
        }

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

        // Navbar blur on scroll
        const navbar = document.getElementById('navbar');
        window.addEventListener('scroll', () => {
            if (window.scrollY > 20) {
                navbar.classList.add('bg-white/90', 'shadow-sm');
                navbar.classList.remove('border-slate-200/50');
            } else {
                navbar.classList.remove('bg-white/90', 'shadow-sm');
                navbar.classList.add('border-slate-200/50');
            }
        });

        // Countdown Logic
        function initCountdowns() {
            const timers = document.querySelectorAll('.countdown-timer');
            
            timers.forEach(timer => {
                const targetDate = new Date(timer.getAttribute('data-target')).getTime();
                
                const updateTimer = setInterval(() => {
                    const now = new Date().getTime();
                    const distance = targetDate - now;
                    
                    if (distance <= 0) {
                        clearInterval(updateTimer);
                        // Swap timer HTML to "Tanlov yakunlangan"
                        timer.parentElement.innerHTML = '<div class="text-center font-bold text-red-500 py-2">Tanlov yakunlangan</div>';
                        return;
                    }
                    
                    const days = Math.floor(distance / (1000 * 60 * 60 * 24));
                    const hours = Math.floor((distance % (1000 * 60 * 60 * 24)) / (1000 * 60 * 60));
                    const minutes = Math.floor((distance % (1000 * 60 * 60)) / (1000 * 60));
                    const seconds = Math.floor((distance % (1000 * 60)) / 1000);
                    
                    timer.querySelector('.days').innerText = days < 10 ? '0' + days : days;
                    timer.querySelector('.hours').innerText = hours < 10 ? '0' + hours : hours;
                    timer.querySelector('.minutes').innerText = minutes < 10 ? '0' + minutes : minutes;
                    timer.querySelector('.seconds').innerText = seconds < 10 ? '0' + seconds : seconds;
                    
                }, 1000);
            });
        }
        
        // Mobile Menu Drawer Logic
        const mobileMenuBtn = document.getElementById('mobile-menu-btn');
        const closeMenuBtn = document.getElementById('close-menu-btn');
        const mobileMenu = document.getElementById('mobile-menu');
        const mobileNavLinks = document.querySelectorAll('.mobile-nav-link');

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
        
        mobileNavLinks.forEach(link => {
            link.addEventListener('click', closeMenu);
        });

        // Initialize everything on load
        document.addEventListener('DOMContentLoaded', () => {
            initCountdowns();
            initParticles();
        });
    </script>
</body>
</html>
