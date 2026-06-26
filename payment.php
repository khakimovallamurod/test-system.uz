<?php
require_once 'config.php';
require_once 'includes/auth.php';

if (!is_logged_in() || !has_role('user')) {
    header("Location: login.php");
    exit;
}

$contest_id = isset($_GET['contest_id']) ? (int)$_GET['contest_id'] : 0;
$user_id = $_SESSION['user_id'];

// Get contest
$contest = $db->get_data_by_table('contests', ['id' => $contest_id, 'status' => 'active']);
if (!$contest) {
    die("Tanlov topilmadi yoki faol emas!");
}

$price = (int)$contest['price'];
if ($price <= 0) {
    header("Location: contest_detail.php?id=$contest_id");
    exit;
}

// Check if already paid
$check_payment = $db->get_data_by_table('payments', ['user_id' => $user_id, 'contest_id' => $contest_id, 'status' => 'completed']);
if ($check_payment) {
    header("Location: contest_detail.php?id=$contest_id");
    exit;
}

// Handle payment simulation
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $provider = $_POST['provider'] ?? 'click';
    if (!in_array($provider, ['click', 'payme'])) {
        $provider = 'click';
    }
    
    // Validate card inputs (simulation)
    $card_number = $_POST['card_number'] ?? '';
    $expiry = $_POST['expiry'] ?? '';
    
    if(strlen(str_replace(' ', '', $card_number)) === 16 && strlen($expiry) === 5) {
        // Simulate payment success
        $db->insert('payments', [
            'user_id' => $user_id,
            'contest_id' => $contest_id,
            'amount' => $price,
            'provider' => $provider,
            'status' => 'completed'
        ]);
        
        // Redirect with success flag
        header("Location: contest_detail.php?id=$contest_id&paid=1");
        exit;
    } else {
        $error = "Karta ma'lumotlari noto'g'ri kiritildi!";
    }
}
?>
<!DOCTYPE html>
<html lang="uz">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>To'lov qilish - <?php echo htmlspecialchars($contest['name']); ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: { sans: ['Outfit', 'sans-serif'] },
                    colors: {
                        brand: { 500: '#22c55e', 600: '#16a34a' },
                        dark: { 900: '#0f172a', 950: '#020617' }
                    }
                }
            }
        }
    </script>
    <style>
        body { background-color: #0f172a; color: #f8fafc; }
        .glass-panel {
            background: rgba(30, 41, 59, 0.7);
            backdrop-filter: blur(12px);
            border: 1px solid rgba(255, 255, 255, 0.1);
        }
        
        .payment-radio:checked + div {
            border-color: #22c55e;
            background-color: rgba(34, 197, 94, 0.1);
            transform: translateY(-2px);
            box-shadow: 0 10px 25px -5px rgba(34, 197, 94, 0.2);
        }
        .payment-radio:checked + div .check-icon {
            opacity: 1;
            transform: scale(1);
        }
        
        .card-input-wrapper {
            transition: all 0.3s ease;
        }
        
        input::placeholder { color: #475569; }
    </style>
</head>
<body class="antialiased min-h-screen flex items-center justify-center p-4 sm:p-8 relative overflow-x-hidden">
    
    <!-- Background glows -->
    <div class="fixed top-0 left-0 w-[600px] h-[600px] bg-brand-500/10 rounded-full blur-[150px] pointer-events-none z-0"></div>
    <div class="fixed bottom-0 right-0 w-[600px] h-[600px] bg-blue-500/10 rounded-full blur-[150px] pointer-events-none z-0"></div>

    <div class="w-full max-w-3xl relative z-10 flex flex-col md:flex-row gap-8 items-start">
        
        <!-- Left Column: Details -->
        <div class="w-full md:w-1/3 flex flex-col gap-6">
            <a href="contest_detail.php?id=<?php echo $contest_id; ?>" class="inline-flex items-center text-slate-400 hover:text-white transition-colors font-medium bg-white/5 hover:bg-white/10 px-4 py-2 rounded-xl self-start">
                <i class="fas fa-arrow-left mr-2"></i> Orqaga qaytish
            </a>

            <div class="glass-panel rounded-3xl p-6 shadow-2xl relative overflow-hidden">
                <div class="absolute top-0 right-0 w-32 h-32 bg-brand-500/10 blur-2xl rounded-full"></div>
                
                <div class="w-12 h-12 bg-brand-500/20 text-brand-500 rounded-xl flex items-center justify-center text-xl mb-4 relative z-10">
                    <i class="fas fa-wallet"></i>
                </div>
                
                <h2 class="text-xl font-bold text-white mb-2 relative z-10">To'lov ma'lumoti</h2>
                <p class="text-slate-400 text-sm mb-6 relative z-10 line-clamp-3">"<?php echo htmlspecialchars($contest['name']); ?>" tanlovida qatnashish huquqi</p>
                
                <div class="bg-dark-950 rounded-2xl p-5 border border-white/5 relative z-10">
                    <div class="text-xs text-slate-500 font-medium mb-1 uppercase tracking-widest">Jami summa</div>
                    <div class="text-3xl font-black text-brand-400 tracking-tight"><?php echo number_format($price, 0, '', ' '); ?> <span class="text-lg text-slate-300">UZS</span></div>
                </div>
            </div>
        </div>

        <!-- Right Column: Payment Form -->
        <div class="w-full md:w-2/3 glass-panel rounded-3xl p-6 sm:p-8 shadow-2xl relative">
            
            <?php if(isset($error)): ?>
                <div class="mb-6 p-4 rounded-xl bg-red-500/10 border border-red-500/20 text-red-400 text-sm flex items-center gap-3">
                    <i class="fas fa-exclamation-circle text-lg"></i> <?php echo htmlspecialchars($error); ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="" id="paymentForm">
                <h3 class="text-white font-bold text-lg mb-4 flex items-center gap-2">
                    <span class="w-8 h-8 rounded-full bg-white/10 flex items-center justify-center text-sm">1</span> To'lov usulini tanlang
                </h3>
                
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mb-8">
                    <!-- Click -->
                    <label class="block cursor-pointer relative">
                        <input type="radio" name="provider" value="click" class="payment-radio absolute opacity-0 w-0 h-0" checked>
                        <div class="flex flex-col items-center justify-center p-6 rounded-2xl border border-white/10 bg-white/5 transition-all h-full">
                            <div class="h-12 flex items-center justify-center mb-3">
                                <img src="https://click.uz/click/images/logo.png" alt="Click" class="h-10 object-contain drop-shadow-md">
                            </div>
                            <span class="font-bold text-white text-sm">Click Evolution</span>
                            <div class="check-icon absolute top-3 right-3 w-6 h-6 rounded-full bg-brand-500 text-white flex items-center justify-center opacity-0 scale-50 transition-all duration-300 shadow-lg shadow-brand-500/50">
                                <i class="fas fa-check text-xs"></i>
                            </div>
                        </div>
                    </label>

                    <!-- Payme -->
                    <label class="block cursor-pointer relative">
                        <input type="radio" name="provider" value="payme" class="payment-radio absolute opacity-0 w-0 h-0">
                        <div class="flex flex-col items-center justify-center p-6 rounded-2xl border border-white/10 bg-white/5 transition-all h-full">
                            <div class="h-12 flex items-center justify-center mb-3">
                                <img src="https://cdn.payme.uz/logo/payme_color.svg" alt="Payme" class="h-8 object-contain drop-shadow-md">
                            </div>
                            <span class="font-bold text-white text-sm">Payme</span>
                            <div class="check-icon absolute top-3 right-3 w-6 h-6 rounded-full bg-brand-500 text-white flex items-center justify-center opacity-0 scale-50 transition-all duration-300 shadow-lg shadow-brand-500/50">
                                <i class="fas fa-check text-xs"></i>
                            </div>
                        </div>
                    </label>
                </div>

                <div class="w-full h-px bg-gradient-to-r from-transparent via-white/10 to-transparent mb-8"></div>

                <h3 class="text-white font-bold text-lg mb-4 flex items-center gap-2">
                    <span class="w-8 h-8 rounded-full bg-white/10 flex items-center justify-center text-sm">2</span> Karta ma'lumotlari
                </h3>

                <div class="bg-dark-950/50 rounded-2xl p-6 border border-white/5 mb-8 card-input-wrapper">
                    <div class="mb-5 relative">
                        <label class="block text-xs font-bold text-slate-500 uppercase tracking-widest mb-2">Karta raqami</label>
                        <div class="relative">
                            <input type="text" name="card_number" id="cardNumber" placeholder="8600 1234 5678 9012" required maxlength="19" class="w-full bg-transparent border-b-2 border-white/10 focus:border-brand-500 text-white text-xl py-2 pl-12 focus:outline-none transition-colors font-mono tracking-wider">
                            <i class="fas fa-credit-card absolute left-2 top-3 text-slate-500 text-xl"></i>
                        </div>
                    </div>
                    
                    <div class="w-1/2 relative">
                        <label class="block text-xs font-bold text-slate-500 uppercase tracking-widest mb-2">Amal qilish muddati</label>
                        <input type="text" name="expiry" id="cardExpiry" placeholder="00/00" required maxlength="5" class="w-full bg-transparent border-b-2 border-white/10 focus:border-brand-500 text-white text-xl py-2 focus:outline-none transition-colors font-mono tracking-widest text-center">
                    </div>
                </div>

                <button type="submit" id="payBtn" class="w-full py-4 bg-brand-500 hover:bg-brand-400 text-dark-950 font-black rounded-xl transition-all shadow-[0_0_20px_rgba(34,197,94,0.3)] hover:shadow-[0_0_30px_rgba(34,197,94,0.5)] flex items-center justify-center gap-3 text-lg uppercase tracking-wider group">
                    <span><?php echo number_format($price, 0, '', ' '); ?> so'm to'lash</span>
                    <i class="fas fa-arrow-right group-hover:translate-x-1 transition-transform"></i>
                </button>
            </form>
            
            <p class="text-center text-xs text-slate-500 mt-6 flex items-center justify-center gap-2">
                <i class="fas fa-lock text-slate-400"></i> Ma'lumotlaringiz to'liq himoyalangan va shifrlangan
            </p>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            // Card Number Formatter
            const cardNumber = document.getElementById('cardNumber');
            cardNumber.addEventListener('input', function (e) {
                let value = e.target.value.replace(/\D/g, '');
                let formattedValue = '';
                for (let i = 0; i < value.length; i++) {
                    if (i > 0 && i % 4 === 0) {
                        formattedValue += ' ';
                    }
                    formattedValue += value[i];
                }
                e.target.value = formattedValue;
            });

            // Card Expiry Formatter
            const cardExpiry = document.getElementById('cardExpiry');
            cardExpiry.addEventListener('input', function (e) {
                let value = e.target.value.replace(/\D/g, '');
                
                if (value.length >= 2) {
                    let month = parseInt(value.substring(0, 2));
                    if (month > 12) value = '12' + value.substring(2);
                    if (month === 0) value = '01' + value.substring(2);
                }
                
                if (value.length > 2) {
                    e.target.value = value.substring(0, 2) + '/' + value.substring(2, 4);
                } else {
                    e.target.value = value;
                }
            });
            
            // Payment provider change animation
            const radios = document.querySelectorAll('input[name="provider"]');
            radios.forEach(radio => {
                radio.addEventListener('change', (e) => {
                    const btn = document.getElementById('payBtn');
                    btn.style.transform = 'scale(0.98)';
                    setTimeout(() => btn.style.transform = 'scale(1)', 100);
                });
            });
        });
    </script>
</body>
</html>