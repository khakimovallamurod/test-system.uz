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
                            500: '#22c55e',
                            600: '#16a34a',
                            900: '#14532d',
                            950: '#052e16'
                        },
                        dark: {
                            900: '#0f172a',
                            950: '#020617'
                        }
                    },
                    animation: {
                        'blob': 'blob 7s infinite',
                        'fade-up': 'fadeUp 1s ease-out forwards',
                    },
                    keyframes: {
                        blob: {
                            '0%': { transform: 'translate(0px, 0px) scale(1)' },
                            '33%': { transform: 'translate(30px, -50px) scale(1.1)' },
                            '66%': { transform: 'translate(-20px, 20px) scale(0.9)' },
                            '100%': { transform: 'translate(0px, 0px) scale(1)' },
                        },
                        fadeUp: {
                            '0%': { opacity: 0, transform: 'translateY(30px)' },
                            '100%': { opacity: 1, transform: 'translateY(0)' },
                        }
                    }
                }
            }
        }
    </script>
    <style>
        body {
            background-color: #020617;
            color: #f8fafc;
            cursor: none; /* Hide default cursor */
            overflow-x: hidden;
            /* Extra padding for mobile bottom nav */
            padding-bottom: env(safe-area-inset-bottom);
        }
        @media (max-width: 768px) {
            body {
                padding-bottom: calc(4rem + env(safe-area-inset-bottom));
            }
        }

        /* Custom Cursor */
        .cursor-dot,
        .cursor-outline {
            position: fixed;
            top: 0;
            left: 0;
            transform: translate(-50%, -50%);
            border-radius: 50%;
            z-index: 9999;
            pointer-events: none;
        }
        .cursor-dot {
            width: 8px;
            height: 8px;
            background-color: #22c55e;
        }
        .cursor-outline {
            width: 40px;
            height: 40px;
            border: 2px solid rgba(34, 197, 94, 0.5);
            transition: width 0.2s, height 0.2s, background-color 0.2s;
        }
        
        /* Interactive element hover effect for cursor */
        a:hover ~ .cursor-outline, button:hover ~ .cursor-outline, .hover-target:hover ~ .cursor-outline {
            width: 60px;
            height: 60px;
            background-color: rgba(34, 197, 94, 0.1);
            border-color: #22c55e;
        }

        /* Glassmorphism */
        .glass-panel {
            background: rgba(15, 23, 42, 0.4);
            backdrop-filter: blur(12px);
            -webkit-backdrop-filter: blur(12px);
            border: 1px solid rgba(255, 255, 255, 0.05);
        }

        /* Glowing Effects */
        .glow-text {
            text-shadow: 0 0 30px rgba(34, 197, 94, 0.5);
        }
        
        .card-hover {
            transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
        }
        .card-hover:hover {
            transform: translateY(-10px);
            box-shadow: 0 20px 40px -15px rgba(34, 197, 94, 0.3);
            border-color: rgba(34, 197, 94, 0.3);
        }
        
        /* Gradient Text */
        .text-gradient {
            background: linear-gradient(to right, #4ade80, #3b82f6);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }
        
        /* Hide scrollbar */
        ::-webkit-scrollbar { width: 8px; }
        ::-webkit-scrollbar-track { background: #020617; }
        ::-webkit-scrollbar-thumb { background: #1e293b; border-radius: 4px; }
        ::-webkit-scrollbar-thumb:hover { background: #334155; }
    </style>
</head>
<body class="antialiased selection:bg-brand-500 selection:text-white">

    <!-- Custom Cursor Elements -->
    <div class="cursor-dot" id="cursor-dot"></div>
    <div class="cursor-outline" id="cursor-outline"></div>

    <!-- Background Blobs -->
    <div class="fixed inset-0 overflow-hidden pointer-events-none z-0">
        <div class="absolute top-[-10%] left-[-10%] w-[500px] h-[500px] rounded-full bg-brand-600/20 mix-blend-screen filter blur-[100px] animate-blob"></div>
        <div class="absolute top-[20%] right-[-10%] w-[600px] h-[600px] rounded-full bg-blue-600/20 mix-blend-screen filter blur-[120px] animate-blob" style="animation-delay: 2s;"></div>
        <div class="absolute bottom-[-20%] left-[20%] w-[700px] h-[700px] rounded-full bg-emerald-600/10 mix-blend-screen filter blur-[150px] animate-blob" style="animation-delay: 4s;"></div>
    </div>

    <!-- Navbar -->
    <nav class="fixed top-0 w-full z-40 glass-panel border-b border-white/5 transition-all duration-300" id="navbar">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex items-center justify-between h-20">
                <!-- Logo -->
                <div class="flex-shrink-0 flex items-center gap-3 cursor-pointer hover-target">
                    <div class="w-10 h-10 rounded-xl bg-gradient-to-br from-brand-400 to-blue-500 flex items-center justify-center text-white shadow-lg shadow-brand-500/30">
                        <i class="fas fa-layer-group text-xl"></i>
                    </div>
                    <span class="font-black text-xl tracking-tight text-white">Martaba <span class="text-brand-500">system</span></span>
                </div>
                
                <!-- Desktop Menu -->
                <div class="hidden md:block">
                    <div class="flex items-center space-x-8">
                        <a href="#" class="text-slate-300 hover:text-white transition-colors text-sm font-medium hover-target">Bosh sahifa</a>
                        <a href="#contests" class="text-slate-300 hover:text-white transition-colors text-sm font-medium hover-target">Tanlovlar</a>
                        <a href="videos.php" class="text-slate-300 hover:text-white transition-colors text-sm font-medium hover-target">Video darslar</a>
                        <a href="#" class="text-slate-300 hover:text-white transition-colors text-sm font-medium hover-target">Test ishlash</a>
                        <a href="results.php" class="text-slate-300 hover:text-white transition-colors text-sm font-medium hover-target">Natijalar</a>
                        <a href="#" class="text-slate-300 hover:text-white transition-colors text-sm font-medium hover-target">Haqida</a>
                    </div>
                </div>

                <!-- Action Button -->
                <div class="flex items-center gap-4">
                    <?php if ($is_logged_in): ?>
                        <div class="relative group hidden sm:block">
                            <button class="hover-target inline-flex items-center justify-center px-4 py-2 border border-brand-500/30 rounded-xl text-sm font-bold text-white bg-white/5 hover:bg-white/10 transition-all">
                                <i class="fas fa-user-circle text-brand-400 text-lg mr-2"></i>
                                <span><?php echo htmlspecialchars($_SESSION['full_name'] ?? 'Profil'); ?></span>
                                <i class="fas fa-chevron-down ml-2 text-xs text-slate-400"></i>
                            </button>
                            <div class="absolute right-0 mt-2 w-48 rounded-xl shadow-lg bg-dark-900 border border-white/10 opacity-0 invisible group-hover:opacity-100 group-hover:visible transition-all duration-200 transform origin-top-right z-50">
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
                        <!-- Mobile User Avatar Only -->
                        <a href="<?php echo $dashboard_url; ?>" class="sm:hidden w-10 h-10 rounded-full border border-brand-500/50 flex items-center justify-center bg-brand-500/10 text-brand-400">
                            <i class="fas fa-user text-lg"></i>
                        </a>
                    <?php else: ?>
                        <a href="login.php" class="hover-target inline-flex items-center justify-center px-6 py-2 sm:py-2.5 border border-brand-500/50 rounded-full text-xs sm:text-sm font-bold text-white hover:bg-brand-500/10 transition-all shadow-[0_0_15px_rgba(34,197,94,0.15)] hover:shadow-[0_0_25px_rgba(34,197,94,0.3)]">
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
            <a href="#" class="flex flex-col items-center justify-center w-full h-full text-brand-400 hover:text-brand-300 transition-colors">
                <i class="fas fa-home text-xl mb-1"></i>
                <span class="text-[10px] font-medium">Asosiy</span>
            </a>
            <a href="#contests" class="flex flex-col items-center justify-center w-full h-full text-slate-400 hover:text-white transition-colors">
                <i class="fas fa-trophy text-xl mb-1"></i>
                <span class="text-[10px] font-medium">Tanlovlar</span>
            </a>
            <a href="videos.php" class="flex flex-col items-center justify-center w-full h-full text-slate-400 hover:text-white transition-colors">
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

    <!-- Mobile Fullscreen Drawer Menu -->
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
            <a href="#" class="mobile-nav-link flex items-center gap-4 text-lg font-bold text-white p-4 rounded-2xl bg-white/5 border border-white/5 active:bg-brand-500/20 active:border-brand-500/50 transition-all">
                <div class="w-10 h-10 rounded-full bg-brand-500/20 text-brand-400 flex items-center justify-center"><i class="fas fa-home text-lg"></i></div> Bosh sahifa
            </a>
            <a href="#contests" class="mobile-nav-link flex items-center gap-4 text-lg font-bold text-white p-4 rounded-2xl bg-white/5 border border-white/5 active:bg-yellow-500/20 active:border-yellow-500/50 transition-all">
                <div class="w-10 h-10 rounded-full bg-yellow-500/20 text-yellow-400 flex items-center justify-center"><i class="fas fa-trophy text-lg"></i></div> Tanlovlar
            </a>
            <a href="videos.php" class="mobile-nav-link flex items-center gap-4 text-lg font-bold text-white p-4 rounded-2xl bg-white/5 border border-white/5 active:bg-red-500/20 active:border-red-500/50 transition-all">
                <div class="w-10 h-10 rounded-full bg-red-500/20 text-red-400 flex items-center justify-center"><i class="fas fa-video text-lg"></i></div> Video darslar
            </a>
            <a href="#" class="mobile-nav-link flex items-center gap-4 text-lg font-bold text-white p-4 rounded-2xl bg-white/5 border border-white/5 active:bg-purple-500/20 active:border-purple-500/50 transition-all">
                <div class="w-10 h-10 rounded-full bg-purple-500/20 text-purple-400 flex items-center justify-center"><i class="fas fa-file-alt text-lg"></i></div> Test ishlash
            </a>
            <a href="results.php" class="mobile-nav-link flex items-center gap-4 text-lg font-bold text-white p-4 rounded-2xl bg-white/5 border border-white/5 active:bg-blue-500/20 active:border-blue-500/50 transition-all">
                <div class="w-10 h-10 rounded-full bg-blue-500/20 text-blue-400 flex items-center justify-center"><i class="fas fa-chart-bar text-lg"></i></div> Natijalar
            </a>
            <a href="#" class="mobile-nav-link flex items-center gap-4 text-lg font-bold text-white p-4 rounded-2xl bg-white/5 border border-white/5 active:bg-slate-500/20 active:border-slate-500/50 transition-all">
                <div class="w-10 h-10 rounded-full bg-slate-500/20 text-slate-400 flex items-center justify-center"><i class="fas fa-info-circle text-lg"></i></div> Haqida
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
                            background: '#0f172a',
                            color: '#fff',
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
                <div class="text-left">
                    <div class="inline-flex items-center px-4 py-2 rounded-full glass-panel border-brand-500/30 text-brand-400 text-sm font-semibold mb-8 animate-fade-up">
                        <span class="w-2 h-2 rounded-full bg-brand-500 mr-2 animate-pulse"></span>
                        Ochiq Test Platformasi
                    </div>
                    
                    <h1 class="text-4xl sm:text-5xl md:text-7xl lg:text-[5rem] font-black tracking-tight mb-6 sm:mb-8 animate-fade-up leading-tight" style="animation-delay: 0.1s;">
                        BILIMINGIZNI <br>
                        <span class="text-gradient glow-text">SINOVDAN</span> <br>
                        O'TKAZING
                    </h1>
                    
                    <p class="mt-6 max-w-lg text-lg md:text-xl text-slate-400 mb-10 animate-fade-up" style="animation-delay: 0.2s;">
                        O'zbekistondagi eng ilg'or online test tizimi. Bilimingizni tekshiring, tanlovlarda ishtirok eting va reytingda yuqoriga ko'tariling.
                    </p>
                    
                    <div class="flex flex-col sm:flex-row gap-4 animate-fade-up" style="animation-delay: 0.3s;">
                        <?php if ($is_logged_in): ?>
                            <a href="#contests" class="hover-target w-full sm:w-auto px-8 py-4 bg-brand-500 hover:bg-brand-400 text-dark-950 font-bold rounded-2xl transition-all flex items-center justify-center gap-3 text-lg shadow-[0_0_40px_rgba(34,197,94,0.4)]">
                                <i class="fas fa-rocket"></i> Boshlash
                            </a>
                        <?php else: ?>
                            <a href="register.php" class="hover-target w-full sm:w-auto px-8 py-4 bg-brand-500 hover:bg-brand-400 text-dark-950 font-bold rounded-2xl transition-all flex items-center justify-center gap-3 text-lg shadow-[0_0_40px_rgba(34,197,94,0.4)]">
                                <i class="fas fa-user-plus"></i> Ro'yxatdan o'tish
                            </a>
                        <?php endif; ?>
                        
                        <a href="#contests" class="hover-target w-full sm:w-auto px-8 py-4 glass-panel hover:bg-white/5 text-white font-semibold rounded-2xl transition-all flex items-center justify-center gap-3 text-lg border border-white/10">
                            <i class="fas fa-play-circle text-brand-500"></i> Batafsil
                        </a>
                    </div>

                    <!-- Stats -->
                    <div class="mt-12 sm:mt-16 flex flex-wrap gap-6 sm:gap-8 border-t border-white/10 pt-8 animate-fade-up" style="animation-delay: 0.4s;">
                        <div>
                            <div class="text-2xl sm:text-3xl font-black text-white mb-1 glow-text text-brand-400">10k+</div>
                            <div class="text-[10px] sm:text-xs text-slate-400 uppercase tracking-widest font-bold">Foydalanuvchi</div>
                        </div>
                        <div>
                            <div class="text-2xl sm:text-3xl font-black text-white mb-1 glow-text text-blue-400">500+</div>
                            <div class="text-[10px] sm:text-xs text-slate-400 uppercase tracking-widest font-bold">Testlar</div>
                        </div>
                        <div>
                            <div class="text-2xl sm:text-3xl font-black text-white mb-1 glow-text text-purple-400">50+</div>
                            <div class="text-[10px] sm:text-xs text-slate-400 uppercase tracking-widest font-bold">Tanlovlar</div>
                        </div>
                    </div>
                </div>

                <!-- Right Side: Hero image -->
                <div class="relative animate-fade-up lg:pl-6" style="animation-delay: 0.3s;">
                    <div class="absolute -inset-8 bg-brand-500/20 blur-[90px] rounded-full"></div>
                    <div class="relative rounded-[2rem] overflow-hidden border border-white/10 shadow-2xl shadow-black/40">
                        <img src="assets/img/bosh-menu.png" alt="Martaba system platformasi" class="w-full aspect-[3/2] object-cover object-center">
                        <div class="absolute inset-0 bg-gradient-to-t from-dark-950/35 via-transparent to-transparent pointer-events-none"></div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Contests Section -->
    <section id="contests" class="py-20 relative z-10">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex items-end justify-between mb-12">
                <div>
                    <h2 class="text-3xl md:text-5xl font-black text-white mb-4">FAOL TANLOVLAR</h2>
                    <p class="text-slate-400 max-w-2xl text-lg">O'z bilimingizni sinab ko'rish uchun hozir qatnashish mumkin bo'lgan tanlovlar ro'yxati.</p>
                </div>
                <a href="#" class="hidden md:inline-flex items-center text-brand-400 hover:text-brand-300 font-semibold transition-colors hover-target">
                    Barchasini ko'rish <i class="fas fa-arrow-right ml-2"></i>
                </a>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                <?php if (empty($contests)): ?>
                    <div class="col-span-full py-10 text-center text-slate-500 glass-panel rounded-3xl">
                        <i class="fas fa-ghost text-4xl mb-4 opacity-50"></i>
                        <p class="text-xl font-semibold">Hozircha faol tanlovlar yo'q</p>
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
                    <div class="glass-panel rounded-3xl overflow-hidden card-hover group flex flex-col hover-target">
                        <!-- Image -->
                        <div class="relative h-48 overflow-hidden">
                            <?php if($contest['image']): ?>
                                <img src="uploads/<?php echo htmlspecialchars($contest['image']); ?>" class="w-full h-full object-cover transform group-hover:scale-110 transition-transform duration-700" alt="Tanlov">
                            <?php else: ?>
                                <div class="w-full h-full bg-gradient-to-br from-slate-800 to-slate-900 flex items-center justify-center transform group-hover:scale-110 transition-transform duration-700">
                                    <i class="fas fa-trophy text-5xl text-slate-700"></i>
                                </div>
                            <?php endif; ?>
                            <div class="absolute inset-0 bg-gradient-to-t from-dark-900 via-transparent to-transparent"></div>
                            
                            <!-- Status Badge -->
                            <div class="absolute top-4 left-4">
                                <?php if($status === 'ended'): ?>
                                    <span class="px-3 py-1 bg-red-500/20 text-red-400 border border-red-500/30 rounded-full text-xs font-bold backdrop-blur-md">
                                        <i class="fas fa-clock mr-1"></i> TUGAGAN
                                    </span>
                                <?php elseif($status === 'active'): ?>
                                    <span class="px-3 py-1 bg-blue-500/20 text-blue-400 border border-blue-500/30 rounded-full text-xs font-bold backdrop-blur-md animate-pulse">
                                        <i class="fas fa-fire mr-1"></i> FAOL
                                    </span>
                                <?php else: ?>
                                    <span class="px-3 py-1 bg-brand-500/20 text-brand-400 border border-brand-500/30 rounded-full text-xs font-bold backdrop-blur-md">
                                        <i class="fas fa-bolt mr-1"></i> KUTILMOQDA
                                    </span>
                                <?php endif; ?>
                            </div>
                        </div>

                        <!-- Content -->
                        <div class="p-6 flex-1 flex flex-col">
                            <h3 class="text-xl font-bold text-white mb-2 line-clamp-1"><?php echo htmlspecialchars($contest['name']); ?></h3>
                            <p class="text-sm text-slate-400 mb-6 line-clamp-2 flex-1"><?php echo htmlspecialchars($contest['description']); ?></p>
                            
                            <!-- Timer -->
                            <div class="bg-dark-950/50 rounded-2xl p-4 mb-6 border border-white/5">
                                <?php if($status === 'ended'): ?>
                                    <div class="text-[10px] text-slate-500 uppercase tracking-widest font-bold mb-2 text-center">Tanlov holati</div>
                                    <div class="text-center font-bold text-red-400 py-2">
                                        Tanlov yakunlangan
                                    </div>
                                <?php elseif($status === 'active'): ?>
                                    <div class="text-[10px] text-slate-500 uppercase tracking-widest font-bold mb-2 text-center">Tanlov holati</div>
                                    <div class="text-center font-bold text-blue-400 py-2 animate-pulse">
                                        Tanlov jarayonda...
                                    </div>
                                <?php else: ?>
                                    <div class="text-[10px] text-slate-500 uppercase tracking-widest font-bold mb-2 text-center">Boshlanish vaqti</div>
                                    <!-- Countdown Container -->
                                    <div class="countdown-timer flex justify-center gap-2 text-center" data-target="<?php echo date('Y-m-d\TH:i:s', $start_timestamp); ?>">
                                        <div class="flex flex-col">
                                            <span class="days text-xl font-black text-white w-10 bg-slate-800/50 rounded-lg py-1">00</span>
                                            <span class="text-[9px] text-slate-500 mt-1 uppercase">Kun</span>
                                        </div>
                                        <span class="text-xl font-black text-slate-600">:</span>
                                        <div class="flex flex-col">
                                            <span class="hours text-xl font-black text-white w-10 bg-slate-800/50 rounded-lg py-1">00</span>
                                            <span class="text-[9px] text-slate-500 mt-1 uppercase">Soat</span>
                                        </div>
                                        <span class="text-xl font-black text-slate-600">:</span>
                                        <div class="flex flex-col">
                                            <span class="minutes text-xl font-black text-white w-10 bg-slate-800/50 rounded-lg py-1">00</span>
                                            <span class="text-[9px] text-slate-500 mt-1 uppercase">Daq</span>
                                        </div>
                                        <span class="text-xl font-black text-slate-600">:</span>
                                        <div class="flex flex-col">
                                            <span class="seconds text-xl font-black text-brand-400 w-10 bg-brand-500/10 rounded-lg py-1">00</span>
                                            <span class="text-[9px] text-brand-500/70 mt-1 uppercase">Son</span>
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
                                    <button class="w-full py-3 rounded-xl bg-slate-800 text-slate-500 font-bold cursor-not-allowed border border-slate-700" disabled>Vaqti tugagan</button>
                                <?php elseif ($status === 'active'): ?>
                                    <?php if ($check_participant): ?>
                                        <a href="contest_detail.php?id=<?php echo $contest['id']; ?>" class="w-full py-3 rounded-xl bg-blue-500 hover:bg-blue-400 text-white font-bold text-center transition-colors hover-target shadow-[0_0_20px_rgba(59,130,246,0.4)]">
                                            <i class="fas fa-play mr-2"></i> Tanlovga o'tish
                                        </a>
                                    <?php else: ?>
                                        <a href="participate.php?contest_id=<?php echo $contest['id']; ?>" class="w-full py-3 rounded-xl bg-brand-500 hover:bg-brand-400 text-dark-950 font-bold text-center transition-colors hover-target">Ishtirok etish</a>
                                    <?php endif; ?>
                                <?php else: ?>
                                    <?php if($check_participant): ?>
                                        <button class="w-full py-3 rounded-xl bg-white/10 text-brand-400 font-bold border border-brand-500/30 cursor-default">
                                            <i class="fas fa-check-circle mr-1"></i> Siz ishtirokchisiz
                                        </button>
                                    <?php else: ?>
                                        <a href="participate.php?contest_id=<?php echo $contest['id']; ?>" class="w-full py-3 rounded-xl bg-brand-500 hover:bg-brand-400 text-dark-950 font-bold text-center transition-colors hover-target">Ishtirok etish</a>
                                    <?php endif; ?>
                                <?php endif; ?>
                            <?php else: ?>
                                <?php if ($status === 'ended'): ?>
                                    <button class="w-full py-3 rounded-xl bg-slate-800 text-slate-500 font-bold cursor-not-allowed border border-slate-700" disabled>Vaqti tugagan</button>
                                <?php else: ?>
                                    <a href="login.php" class="w-full py-3 rounded-xl bg-brand-500 hover:bg-brand-400 text-dark-950 font-bold text-center transition-colors hover-target">Ishtirok etish</a>
                                <?php endif; ?>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
            
            <div class="mt-8 text-center md:hidden">
                <a href="#" class="inline-flex items-center text-brand-400 hover:text-brand-300 font-semibold transition-colors hover-target">
                    Barchasini ko'rish <i class="fas fa-arrow-right ml-2"></i>
                </a>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer class="border-t border-white/5 bg-dark-900/50 pt-20 pb-10 relative z-10">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="grid grid-cols-1 md:grid-cols-4 gap-12 mb-16">
                <div class="col-span-1 md:col-span-2">
                    <div class="flex items-center gap-3 mb-6">
                        <div class="w-10 h-10 rounded-xl bg-gradient-to-br from-brand-400 to-blue-500 flex items-center justify-center text-white shadow-lg shadow-brand-500/30">
                            <i class="fas fa-layer-group text-xl"></i>
                        </div>
                        <span class="font-black text-2xl tracking-tight text-white">Martaba <span class="text-brand-500">system</span></span>
                    </div>
                    <p class="text-slate-400 text-sm leading-relaxed max-w-sm mb-6">
                        O'zbekistondagi eng ilg'or online test platformasi. O'quvchilar va talabalar uchun ochiq tanlovlar orqali o'z bilimlarini sinash imkoniyati.
                    </p>
                    <div class="flex space-x-4">
                        <a href="#" class="w-10 h-10 rounded-full bg-white/5 flex items-center justify-center text-slate-400 hover:bg-brand-500 hover:text-white transition-all hover-target"><i class="fab fa-telegram-plane"></i></a>
                        <a href="#" class="w-10 h-10 rounded-full bg-white/5 flex items-center justify-center text-slate-400 hover:bg-brand-500 hover:text-white transition-all hover-target"><i class="fab fa-instagram"></i></a>
                        <a href="#" class="w-10 h-10 rounded-full bg-white/5 flex items-center justify-center text-slate-400 hover:bg-brand-500 hover:text-white transition-all hover-target"><i class="fab fa-facebook-f"></i></a>
                    </div>
                </div>
                
                <div>
                    <h4 class="text-white font-bold mb-6">Platforma</h4>
                    <ul class="space-y-4">
                        <li><a href="#" class="text-slate-400 hover:text-brand-400 text-sm transition-colors hover-target">Bosh sahifa</a></li>
                        <li><a href="#contests" class="text-slate-400 hover:text-brand-400 text-sm transition-colors hover-target">Faol tanlovlar</a></li>
                        <li><a href="#" class="text-slate-400 hover:text-brand-400 text-sm transition-colors hover-target">Ochiq testlar</a></li>
                        <li><a href="#" class="text-slate-400 hover:text-brand-400 text-sm transition-colors hover-target">Umumiy reytinglar</a></li>
                    </ul>
                </div>
                
                <div>
                    <h4 class="text-white font-bold mb-6">Yordam</h4>
                    <ul class="space-y-4">
                        <li><a href="#" class="text-slate-400 hover:text-brand-400 text-sm transition-colors hover-target">Qoidalari</a></li>
                        <li><a href="#" class="text-slate-400 hover:text-brand-400 text-sm transition-colors hover-target">Yo'riqnoma</a></li>
                        <li><a href="#" class="text-slate-400 hover:text-brand-400 text-sm transition-colors hover-target">Maxfiylik siyosati</a></li>
                        <li><a href="#" class="text-slate-400 hover:text-brand-400 text-sm transition-colors hover-target">Aloqa uchun</a></li>
                    </ul>
                </div>
            </div>
            
            <div class="border-t border-white/5 pt-8 flex flex-col md:flex-row justify-between items-center gap-4">
                <p class="text-slate-500 text-sm">© <?php echo date('Y'); ?> Martaba system. Barcha huquqlar himoyalangan.</p>
            </div>
        </div>
    </footer>

    <!-- Custom Scripts -->
    <script>
        // Custom Cursor Logic
        const cursorDot = document.getElementById('cursor-dot');
        const cursorOutline = document.getElementById('cursor-outline');

        window.addEventListener('mousemove', function (e) {
            const posX = e.clientX;
            const posY = e.clientY;

            cursorDot.style.left = `${posX}px`;
            cursorDot.style.top = `${posY}px`;

            // Adding slight delay/smoothness to the outline
            cursorOutline.animate({
                left: `${posX}px`,
                top: `${posY}px`
            }, { duration: 500, fill: "forwards" });
        });

        // Hide cursor when mouse leaves window
        document.addEventListener('mouseleave', () => {
            cursorDot.style.opacity = '0';
            cursorOutline.style.opacity = '0';
        });
        document.addEventListener('mouseenter', () => {
            cursorDot.style.opacity = '1';
            cursorOutline.style.opacity = '1';
        });

        // Navbar blur on scroll
        const navbar = document.getElementById('navbar');
        window.addEventListener('scroll', () => {
            if (window.scrollY > 20) {
                navbar.classList.add('bg-dark-900/80', 'shadow-lg');
                navbar.classList.remove('border-white/5');
            } else {
                navbar.classList.remove('bg-dark-900/80', 'shadow-lg');
                navbar.classList.add('border-white/5');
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
                        timer.parentElement.innerHTML = '<div class="text-center font-bold text-red-400 py-2">Tanlov yakunlangan</div>';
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
        
        document.addEventListener('DOMContentLoaded', initCountdowns);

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
    </script>
</body>
</html>
