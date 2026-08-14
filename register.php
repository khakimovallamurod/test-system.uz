<?php
require_once 'config.php';
require_once 'includes/auth.php';

// Redirect if already logged in
if (is_logged_in()) {
    if (has_role('admin')) {
        header("Location: admin/dashboard.php");
        exit;
    } else if (has_role('teacher')) {
        header("Location: teacher/dashboard.php");
        exit;
    } else if (has_role('user')) {
        header("Location: index.php");
        exit;
    } else {
        // Invalid session
        session_unset();
        session_destroy();
    }
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $first_name = trim($_POST['first_name'] ?? '');
    $last_name = trim($_POST['last_name'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $password = $_POST['password'] ?? '';
    $password_repeat = $_POST['password_repeat'] ?? '';
    
    // Rate Limiting
    if (!isset($_SESSION['register_attempts'])) {
        $_SESSION['register_attempts'] = 0;
        $_SESSION['register_first_attempt'] = time();
    }

    if ($_SESSION['register_attempts'] >= 5 && time() - $_SESSION['register_first_attempt'] < 60) {
        $error = "Juda ko'p urinishlar! Iltimos 1 daqiqadan so'ng qayta urinib ko'ring.";
    } else {
        if ($_SESSION['register_attempts'] >= 5) {
            $_SESSION['register_attempts'] = 0;
            $_SESSION['register_first_attempt'] = time();
        }
        
        if (!isset($_POST['csrf_token']) || !verify_csrf_token($_POST['csrf_token'])) {
            $error = "Xavfsizlik xatosi (CSRF). Iltimos sahifani yangilang va qaytadan urinib ko'ring.";
            $_SESSION['register_attempts']++;
        } else {
            if (empty($first_name) || empty($last_name) || empty($phone) || empty($password) || empty($password_repeat)) {
                $error = 'Barcha maydonlarni to\'ldiring.';
                $_SESSION['register_attempts']++;
            } else if (strlen($password) < 6) {
                $error = 'Parol kamida 6 ta belgidan iborat bo\'lishi kerak.';
                $_SESSION['register_attempts']++;
            } else if ($password !== $password_repeat) {
                $error = 'Parollar mos kelmadi.';
                $_SESSION['register_attempts']++;
            } else {
                // Check if phone already exists
                $check = $db->get_data_by_table('users', ['phone' => $phone]);
                if ($check) {
                    $error = 'Ushbu telefon raqam orqali avval ro\'yxatdan o\'tilgan.';
                    $_SESSION['register_attempts']++;
                } else {
                    // Insert user
                    $insert_data = [
                        'first_name' => $first_name,
                        'last_name' => $last_name,
                        'phone' => $phone,
                        'password' => md5($password),
                        'role' => 'user'
                    ];
                    
                    $insert_id = $db->insert('users', $insert_data);
                    if ($insert_id) {
                        unset($_SESSION['register_attempts'], $_SESSION['register_first_attempt']);
                        // Auto login
                        $_SESSION['user_id'] = $insert_id;
                        $_SESSION['user_role'] = 'user';
                        $_SESSION['user_phone'] = $phone;
                        $_SESSION['full_name'] = $first_name . ' ' . $last_name;
                        
                        header("Location: index.php");
                        exit;
                    } else {
                        $error = 'Xatolik yuz berdi. Iltimos qaytadan urinib ko\'ring.';
                        $_SESSION['register_attempts']++;
                    }
                }
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="uz">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ro'yxatdan o'tish - Online Test System</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Inter', sans-serif;
            background-color: #F8FAFC;
            overflow-x: hidden;
        }
        
        /* Premium Background Elements */
        .bg-shape {
            position: absolute;
            border-radius: 50%;
            filter: blur(100px);
            z-index: -1;
            opacity: 0.6;
        }
        .shape-1 {
            width: 400px;
            height: 400px;
            background-color: #dcfce7;
            top: -100px;
            left: -100px;
        }
        .shape-2 {
            width: 500px;
            height: 500px;
            background-color: #bbf7d0;
            bottom: -150px;
            right: -100px;
        }

        /* Animations */
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        .animate-fade-in {
            animation: fadeIn 0.6s ease-out forwards;
        }

        /* Card Hover */
        .login-card {
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }
        .login-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.1);
        }

        /* Custom Input Height */
        .input-h-44 {
            height: 44px;
        }

        /* Loading Spinner */
        .spinner {
            display: none;
            width: 20px;
            height: 20px;
            border: 2px solid rgba(255, 255, 255, 0.3);
            border-radius: 50%;
            border-top-color: white;
            animation: spin 0.8s ease-in-out infinite;
        }

        @keyframes spin {
            to { transform: rotate(360deg); }
        }
    </style>
</head>
<body class="relative min-h-screen flex items-center justify-center py-10">

    <!-- Background Shapes -->
    <div class="bg-shape shape-1"></div>
    <div class="bg-shape shape-2 fixed"></div>

    <!-- Login Card -->
    <div class="login-card animate-fade-in bg-white w-full max-w-[500px] rounded-[24px] shadow-xl p-10 mx-4 relative z-10">
        
        <!-- Back Button -->
        <a href="index.php" class="absolute top-6 left-6 text-slate-400 hover:text-green-600 transition-colors flex items-center gap-2 text-sm font-medium">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" class="w-4 h-4">
                <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5L3 12m0 0l7.5-7.5M3 12h18" />
            </svg>
            Bosh sahifa
        </a>

        <!-- Header -->
        <div class="text-center mb-8 mt-4">
            <h1 class="text-2xl font-bold text-slate-900 tracking-tight">Ro'yxatdan o'tish</h1>
            <p class="text-slate-500 mt-2 font-medium">Online Test System</p>
        </div>

        <?php if (!empty($error)): ?>
        <div class="mb-6 p-4 rounded-xl bg-red-50 border border-red-100 text-red-600 text-sm flex items-center">
            <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 mr-2" viewBox="0 0 20 20" fill="currentColor">
                <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd" />
            </svg>
            <?php echo htmlspecialchars($error); ?>
        </div>
        <?php endif; ?>

        <?php if (!empty($success)): ?>
        <div class="mb-6 p-4 rounded-xl bg-green-50 border border-green-100 text-green-600 text-sm flex items-center">
            <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 mr-2" viewBox="0 0 20 20" fill="currentColor">
                <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd" />
            </svg>
            <?php echo htmlspecialchars($success); ?>
        </div>
        <div class="text-center mb-6">
            <a href="login.php" class="inline-flex justify-center py-2 px-4 border border-transparent rounded-xl shadow-sm text-sm font-semibold text-white bg-[#064e3b] hover:bg-green-900 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-green-900 transition-colors input-h-44 items-center">
                Tizimga kirish sahifasiga o'tish
            </a>
        </div>
        <?php else: ?>

        <!-- Form -->
        <form id="registerForm" method="POST" action="register.php" class="space-y-4">
                    <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
            
            <!-- First Name -->
            <div>
                <label for="first_name" class="block text-sm font-medium text-slate-700 mb-1">Ism</label>
                <input type="text" name="first_name" id="first_name" required
                    class="block w-full px-3 py-2 input-h-44 border border-slate-200 rounded-xl text-slate-900 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-green-600 focus:border-transparent transition-shadow"
                    placeholder="Ismingiz" value="<?php echo htmlspecialchars($_POST['first_name'] ?? ''); ?>">
            </div>

            <!-- Last Name -->
            <div>
                <label for="last_name" class="block text-sm font-medium text-slate-700 mb-1">Familiya</label>
                <input type="text" name="last_name" id="last_name" required
                    class="block w-full px-3 py-2 input-h-44 border border-slate-200 rounded-xl text-slate-900 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-green-600 focus:border-transparent transition-shadow"
                    placeholder="Familiyangiz" value="<?php echo htmlspecialchars($_POST['last_name'] ?? ''); ?>">
            </div>

            <!-- Phone Input -->
            <div>
                <label for="phone" class="block text-sm font-medium text-slate-700 mb-1">Telefon raqam</label>
                <div class="relative">
                    <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                        <svg class="h-5 w-5 text-slate-400" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z" />
                        </svg>
                    </div>
                    <input type="text" name="phone" id="phone" required
                        class="block w-full pl-10 pr-3 py-2 input-h-44 border border-slate-200 rounded-xl text-slate-900 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-green-600 focus:border-transparent transition-shadow"
                        placeholder="+998 (__) ___-__-__" value="<?php echo htmlspecialchars($_POST['phone'] ?? ''); ?>">
                </div>
            </div>

            <!-- Password Input -->
            <div>
                <label for="password" class="block text-sm font-medium text-slate-700 mb-1">Parol (kamida 6 ta belgi)</label>
                <div class="relative">
                    <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                        <svg class="h-5 w-5 text-slate-400" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                        </svg>
                    </div>
                    <input type="password" name="password" id="password" required minlength="6"
                        class="block w-full pl-10 pr-10 py-2 input-h-44 border border-slate-200 rounded-xl text-slate-900 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-green-600 focus:border-transparent transition-shadow"
                        placeholder="Parolni kiriting">
                    
                    <button type="button" class="togglePassword absolute inset-y-0 right-0 pr-3 flex items-center text-slate-400 hover:text-slate-600 focus:outline-none" data-target="password">
                        <svg class="eyeIcon h-5 w-5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                        </svg>
                        <svg class="eyeSlashIcon h-5 w-5 hidden" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21" />
                        </svg>
                    </button>
                </div>
            </div>

            <!-- Password Repeat Input -->
            <div>
                <label for="password_repeat" class="block text-sm font-medium text-slate-700 mb-1">Parolni takrorlang</label>
                <div class="relative">
                    <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                        <svg class="h-5 w-5 text-slate-400" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                        </svg>
                    </div>
                    <input type="password" name="password_repeat" id="password_repeat" required minlength="6"
                        class="block w-full pl-10 pr-10 py-2 input-h-44 border border-slate-200 rounded-xl text-slate-900 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-green-600 focus:border-transparent transition-shadow"
                        placeholder="Parolni qayta kiriting">
                    
                    <button type="button" class="togglePassword absolute inset-y-0 right-0 pr-3 flex items-center text-slate-400 hover:text-slate-600 focus:outline-none" data-target="password_repeat">
                        <svg class="eyeIcon h-5 w-5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                        </svg>
                        <svg class="eyeSlashIcon h-5 w-5 hidden" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21" />
                        </svg>
                    </button>
                </div>
            </div>

            <!-- Submit Button -->
            <div class="pt-4">
                <button type="submit" id="submitBtn" class="relative w-full flex justify-center py-2 px-4 border border-transparent rounded-xl shadow-sm text-sm font-semibold text-white bg-[#064e3b] hover:bg-green-900 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-green-900 transition-colors input-h-44 items-center overflow-hidden">
                    <span id="btnText">Ro'yxatdan o'tish</span>
                    <div id="btnSpinner" class="spinner ml-2"></div>
                </button>
            </div>

            <div class="text-center mt-4 text-sm text-slate-600">
                Hisobingiz bormi? <a href="login.php" class="font-medium text-green-600 hover:text-green-500 transition-colors">Tizimga kirish</a>
            </div>
        </form>
        <?php endif; ?>
    </div>

    <!-- Scripts -->
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            // Phone Number Formatter
            const phoneInput = document.getElementById('phone');
            if (phoneInput) {
                phoneInput.addEventListener('input', function (e) {
                    let x = e.target.value.replace(/\D/g, '').match(/(\d{0,3})(\d{0,2})(\d{0,3})(\d{0,2})(\d{0,2})/);
                    if (!x[1]) {
                        e.target.value = '+998';
                        return;
                    }
                    
                    if (x[1] !== '998') {
                        x[1] = '998';
                    }

                    e.target.value = '+' + x[1] + (x[2] ? ' (' + x[2] : '') + (x[3] ? ') ' + x[3] : '') + (x[4] ? '-' + x[4] : '') + (x[5] ? '-' + x[5] : '');
                });
                
                phoneInput.addEventListener('focus', function(e) {
                    if (e.target.value === '') {
                        e.target.value = '+998 ';
                    }
                });
            }

            // Password Toggle
            const toggleBtns = document.querySelectorAll('.togglePassword');
            toggleBtns.forEach(btn => {
                btn.addEventListener('click', () => {
                    const targetId = btn.getAttribute('data-target');
                    const passwordInput = document.getElementById(targetId);
                    const eyeIcon = btn.querySelector('.eyeIcon');
                    const eyeSlashIcon = btn.querySelector('.eyeSlashIcon');

                    const type = passwordInput.getAttribute('type') === 'password' ? 'text' : 'password';
                    passwordInput.setAttribute('type', type);
                    
                    if (type === 'text') {
                        eyeIcon.classList.add('hidden');
                        eyeSlashIcon.classList.remove('hidden');
                    } else {
                        eyeIcon.classList.remove('hidden');
                        eyeSlashIcon.classList.add('hidden');
                    }
                });
            });

            // Form Submit Animation
            const registerForm = document.getElementById('registerForm');
            if (registerForm) {
                const submitBtn = document.getElementById('submitBtn');
                const btnText = document.getElementById('btnText');
                const btnSpinner = document.getElementById('btnSpinner');

                registerForm.addEventListener('submit', (e) => {
                    if (document.getElementById('password').value !== document.getElementById('password_repeat').value) {
                        e.preventDefault();
                        alert("Parollar mos kelmadi!");
                        return;
                    }

                    if (registerForm.checkValidity()) {
                        submitBtn.disabled = true;
                        submitBtn.classList.add('opacity-90', 'cursor-not-allowed');
                        btnText.textContent = 'Kuting...';
                        btnSpinner.style.display = 'block';
                        registerForm.submit();
                    }
                });
            }
        });
    </script>
</body>
</html>
