<?php
require_once 'config.php';
require_once 'includes/auth.php';

if (!is_logged_in() || !has_role('user')) {
    header("Location: login.php");
    exit;
}

$contest_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$user_id = $_SESSION['user_id'];
$tab = $_GET['tab'] ?? 'tests';

$contest = $db->get_data_by_table('contests', ['id' => $contest_id, 'status' => 'active']);
if (!$contest) {
    die("Tanlov topilmadi yoki faol emas!");
}

$check_participant = $db->get_data_by_table('contest_participants', ['user_id' => $user_id, 'contest_id' => $contest_id]);
if (!$check_participant) {
    echo '<!DOCTYPE html>
    <html lang="uz">
    <head>
        <meta charset="UTF-8">
        <title>Xatolik</title>
        <script src="https://cdn.tailwindcss.com"></script>
        <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
        <style>body { background-color: #020617; }</style>
    </head>
    <body>
        <script>
            const Toast = Swal.mixin({
                toast: true,
                position: "top-end",
                showConfirmButton: false,
                timer: 3000,
                timerProgressBar: true,
                background: "#1e293b",
                color: "#fff"
            });
            Toast.fire({
                icon: "error",
                title: "Siz bu tanlovda ishtirok etmayapsiz!"
            }).then(() => {
                window.location.href = "index.php";
            });
        </script>
    </body>
    </html>';
    exit;
}

$tab_data = [];
$total_blocks = 0;

// To'lov holatini tekshirish
$contest_price = (int)$contest['price'];
$has_paid = false;
if ($contest_price == 0) {
    $has_paid = true;
} else {
    $check_payment = $db->get_data_by_table('payments', ['user_id' => $user_id, 'contest_id' => $contest_id, 'status' => 'completed']);
    if ($check_payment) {
        $has_paid = true;
    }
}
// Testlar soni
$t_res = $db->query("SELECT COUNT(*) as cnt FROM tests WHERE contest_id = $contest_id AND status = 'active'");
if($t_res) { $r = mysqli_fetch_assoc($t_res); $total_blocks = $r['cnt']; }

if ($tab === 'tests') {
    $tests_result = $db->query("SELECT * FROM tests WHERE contest_id = $contest_id AND status = 'active'");
    if($tests_result) {
        while ($row = mysqli_fetch_assoc($tests_result)) {
            $tab_data[] = $row;
        }
    }
} elseif ($tab === 'ranking') {
    $q = "SELECT 
            u.id, 
            u.first_name, 
            u.last_name, 
            SUM(max_scores.best_score) as total_score,
            SUM(max_scores.best_total) as total_questions,
            SUM(max_scores.attempts) as total_attempts
          FROM users u
          JOIN (
              SELECT tr.user_id, MAX(tr.score) as best_score, MAX(tr.total) as best_total, COUNT(tr.id) as attempts
              FROM test_results tr
              JOIN tests t ON tr.test_id = t.id
              WHERE t.contest_id = $contest_id
              GROUP BY tr.user_id, tr.test_id
          ) as max_scores ON u.id = max_scores.user_id
          GROUP BY u.id
          ORDER BY total_score DESC, total_attempts ASC";
    $res = $db->query($q);
    if($res) {
        while($row = mysqli_fetch_assoc($res)) {
            $tab_data[] = $row;
        }
    }
} elseif ($tab === 'participants') {
    $q = "SELECT u.first_name, u.last_name, cp.joined_at
          FROM contest_participants cp
          JOIN users u ON cp.user_id = u.id
          WHERE cp.contest_id = $contest_id
          ORDER BY cp.joined_at DESC";
    $res = $db->query($q);
    if($res) {
        while($row = mysqli_fetch_assoc($res)) {
            $tab_data[] = $row;
        }
    }
} elseif ($tab === 'attempts') {
    $page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
    $limit = 10;
    $offset = ($page - 1) * $limit;

    $count_res = $db->query("SELECT COUNT(*) as cnt FROM test_results tr JOIN tests t ON tr.test_id = t.id WHERE t.contest_id = $contest_id");
    $total_attempts_count = $count_res ? mysqli_fetch_assoc($count_res)['cnt'] : 0;
    $total_pages = ceil($total_attempts_count / $limit);

    $q = "SELECT tr.*, t.name as test_name, u.first_name, u.last_name
          FROM test_results tr
          JOIN tests t ON tr.test_id = t.id
          JOIN users u ON tr.user_id = u.id
          WHERE t.contest_id = $contest_id
          ORDER BY tr.completed_at DESC
          LIMIT $limit OFFSET $offset";
    $res = $db->query($q);
    if($res) {
        while($row = mysqli_fetch_assoc($res)) {
            $tab_data[] = $row;
        }
    }
}

// Navigatsiya klaslari uchun helper
function tab_class($current_tab, $tab_name) {
    if ($current_tab === $tab_name) {
        return "px-4 py-3 border-b-2 border-brand-500 text-brand-500 font-bold whitespace-nowrap";
    }
    return "px-4 py-3 border-b-2 border-transparent text-slate-400 hover:text-white transition-colors whitespace-nowrap";
}
?>
<!DOCTYPE html>
<html lang="uz" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($contest['name']); ?> - Test System</title>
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
        body { background-color: #020617; color: #f8fafc; }
        .glass-panel {
            background: rgba(15, 23, 42, 0.4);
            backdrop-filter: blur(12px);
            border: 1px solid rgba(255, 255, 255, 0.05);
        }
        .hide-scrollbar::-webkit-scrollbar { display: none; }
        .hide-scrollbar { -ms-overflow-style: none; scrollbar-width: none; }
    </style>
</head>
<body class="antialiased selection:bg-brand-500 selection:text-white min-h-screen flex flex-col relative">
    
    <!-- Background glow -->
    <div class="fixed top-0 left-1/2 -translate-x-1/2 w-[800px] h-[400px] bg-brand-500/10 rounded-full blur-[100px] pointer-events-none z-0"></div>

    <!-- Nav -->
    <nav class="w-full z-50 glass-panel border-b border-white/5 relative">
        <div class="max-w-4xl mx-auto px-4">
            <div class="flex items-center justify-between h-20">
                <a href="index.php" class="flex items-center text-slate-400 hover:text-white transition-colors text-sm sm:text-base">
                    <i class="fas fa-arrow-left mr-2"></i> <span class="hidden sm:inline">Asosiy sahifaga qaytish</span><span class="sm:hidden">Orqaga</span>
                </a>
                <div class="font-bold text-white text-sm sm:text-base whitespace-nowrap overflow-hidden text-ellipsis max-w-[150px] sm:max-w-none"><i class="fas fa-user-circle text-brand-500 mr-1 sm:mr-2"></i> <?php echo htmlspecialchars($_SESSION['full_name']); ?></div>
            </div>
        </div>
    </nav>

    <!-- Content -->
    <main class="flex-1 relative z-10 max-w-4xl mx-auto w-full px-4 py-8 sm:py-12 pb-24 sm:pb-12">
        <?php if (isset($_SESSION['flash_error'])): ?>
            <script>
                document.addEventListener('DOMContentLoaded', function() {
                    const Toast = Swal.mixin({
                        toast: true,
                        position: 'top-end',
                        showConfirmButton: false,
                        timer: 4000,
                        timerProgressBar: true,
                        background: '#1e293b',
                        color: '#fff'
                    });
                    Toast.fire({
                        icon: 'error',
                        title: '<?php echo addslashes(htmlspecialchars($_SESSION['flash_error'])); ?>'
                    });
                });
            </script>
            <?php unset($_SESSION['flash_error']); ?>
        <?php endif; ?>

        <div class="glass-panel p-6 sm:p-8 md:p-12 rounded-2xl sm:rounded-3xl mb-6 sm:mb-8 border border-white/10 shadow-2xl relative overflow-hidden">
            <!-- Decorative icon -->
            <i class="fas fa-trophy absolute -right-10 -bottom-10 text-[100px] sm:text-[150px] text-white/[0.02] transform rotate-12"></i>

            <?php if (!empty($contest['image'])): ?>
                <div class="relative z-10 mb-6 sm:mb-8 overflow-hidden rounded-2xl border border-white/10 bg-dark-950/50 shadow-xl">
                    <img
                        src="uploads/<?php echo rawurlencode($contest['image']); ?>"
                        alt="<?php echo htmlspecialchars($contest['name']); ?>"
                        class="block w-full h-auto object-contain"
                    >
                    <div class="absolute inset-0 bg-gradient-to-t from-dark-950/25 via-transparent to-transparent pointer-events-none"></div>
                </div>
            <?php endif; ?>
            
            <h1 class="relative z-10 text-2xl sm:text-3xl md:text-5xl font-black text-white mb-3 sm:mb-4"><?php echo htmlspecialchars($contest['name']); ?></h1>
            <p class="relative z-10 text-slate-400 text-sm sm:text-lg mb-6 sm:mb-8"><?php echo nl2br(htmlspecialchars($contest['description'])); ?></p>
            
            <div class="grid grid-cols-2 sm:grid-cols-4 gap-4">
                <div class="bg-dark-950/50 rounded-2xl p-4 border border-white/5 text-center">
                    <i class="fas fa-calendar-alt text-brand-400 text-2xl mb-2"></i>
                    <div class="text-sm text-slate-500 uppercase tracking-widest font-bold">Sana</div>
                    <div class="font-bold text-white"><?php echo htmlspecialchars($contest['date']); ?></div>
                </div>
                <div class="bg-dark-950/50 rounded-2xl p-4 border border-white/5 text-center">
                    <i class="fas fa-clock text-blue-400 text-2xl mb-2"></i>
                    <div class="text-sm text-slate-500 uppercase tracking-widest font-bold">Vaqti</div>
                    <div class="font-bold text-white"><?php echo htmlspecialchars($contest['start_time']); ?></div>
                </div>
                                <div class="bg-dark-950/50 rounded-2xl p-4 border border-white/5 text-center">
                    <i class="fas fa-tag text-green-400 text-2xl mb-2"></i>
                    <div class="text-sm text-slate-500 uppercase tracking-widest font-bold">Narxi</div>
                    <div class="font-bold text-white"><?php echo $contest_price > 0 ? number_format($contest_price, 0, '', ' ') . " so'm" : "Bepul"; ?></div>
                </div>
                <div class="bg-dark-950/50 rounded-2xl p-4 border border-white/5 text-center">
                    <i class="fas fa-list-ol text-purple-400 text-2xl mb-2"></i>
                    <div class="text-sm text-slate-500 uppercase tracking-widest font-bold">Bloklar</div>
                    <div class="font-bold text-white"><?php echo $total_blocks; ?> ta test blok</div>
                </div>
            </div>
        </div>

        <!-- Navigation Tabs -->
        <div class="flex overflow-x-auto hide-scrollbar border-b border-white/10 mb-8 gap-2 sm:gap-6">
            <a href="?id=<?php echo $contest_id; ?>&tab=tests" class="<?php echo tab_class($tab, 'tests'); ?>">Testlar</a>
            <a href="?id=<?php echo $contest_id; ?>&tab=ranking" class="<?php echo tab_class($tab, 'ranking'); ?>">Natijalar (Reyting)</a>
            <a href="?id=<?php echo $contest_id; ?>&tab=participants" class="<?php echo tab_class($tab, 'participants'); ?>">Ishtirokchilar</a>
            <a href="?id=<?php echo $contest_id; ?>&tab=attempts" class="<?php echo tab_class($tab, 'attempts'); ?>">Barcha urinishlar</a>
        </div>
        
        <?php if ($tab === 'tests'): ?>
            <h2 class="text-2xl font-bold text-white mb-6">Tanlov bo'yicha Testlar</h2>
            
            <?php if (empty($tab_data)): ?>
                <div class="glass-panel p-8 rounded-3xl text-center text-slate-400">
                    Ushbu tanlov uchun hozircha testlar kiritilmagan.
                </div>
            <?php else: ?>
                <div class="space-y-4">
                    <?php foreach ($tab_data as $test): 
                        $test_id = $test['id'];
                        $taken_results = $db->get_data_by_table_all('test_results', "WHERE user_id = $user_id AND test_id = $test_id ORDER BY score DESC");
                        $taken_count = count($taken_results);
                        $best_result = $taken_count > 0 ? $taken_results[0] : null;
                        $max_attempts = (int)$test['attempts'];
                    ?>
                    <div class="glass-panel p-6 rounded-2xl flex flex-col sm:flex-row items-center justify-between gap-6 border border-white/5 hover:border-brand-500/30 transition-all group">
                        <div class="flex-1">
                            <h3 class="text-xl font-bold text-white mb-2"><?php echo htmlspecialchars($test['name']); ?></h3>
                            <div class="flex flex-wrap gap-4 text-sm text-slate-400">
                                <span class="flex items-center"><i class="fas fa-question-circle mr-2 text-brand-400"></i> <?php echo $test['questions_count']; ?> ta savol</span>
                                <span class="flex items-center"><i class="fas fa-stopwatch mr-2 text-blue-400"></i> <?php echo $test['duration_minutes']; ?> daqiqa (umumiy)</span>
                                <span class="flex items-center"><i class="fas fa-sync-alt mr-2 text-purple-400"></i> <?php echo $max_attempts; ?> marta urinish (<?php echo $taken_count; ?>/<?php echo $max_attempts; ?>)</span>
                            </div>
                        </div>
                        
                        <div class="w-full sm:w-auto shrink-0 flex flex-col gap-2 items-center">
                            <?php if ($best_result): 
                                $perc = ($best_result['total'] > 0) ? round(($best_result['score'] / $best_result['total']) * 100) : 0;
                            ?>
                                <div class="text-sm font-bold text-brand-400">
                                    Eng yaxshi natija: <?php echo $perc; ?>% (<?php echo $best_result['score']; ?>/<?php echo $best_result['total']; ?>)
                                </div>
                            <?php endif; ?>

                                                        <?php if ($taken_count >= $max_attempts): ?>
                                <button class="w-full sm:w-auto px-6 py-3 rounded-xl bg-slate-800 text-slate-400 font-bold cursor-not-allowed border border-slate-700" disabled>
                                    Urinishlar tugadi
                                </button>
                            <?php elseif (!$has_paid): ?>
                                <a href="payment.php?contest_id=<?php echo $contest_id; ?>" class="w-full sm:w-auto inline-flex items-center justify-center px-8 py-3 bg-brand-500 hover:bg-brand-400 text-dark-950 font-bold rounded-xl transition-all shadow-[0_0_20px_rgba(34,197,94,0.3)] group-hover:shadow-[0_0_30px_rgba(34,197,94,0.5)]">
                                    <i class="fas fa-credit-card mr-2"></i> To'lov qilish
                                </a>
                            <?php else: ?>
                                <a href="take_contest.php?test_id=<?php echo $test['id']; ?>" class="w-full sm:w-auto inline-flex items-center justify-center px-8 py-3 bg-brand-500 hover:bg-brand-400 text-dark-950 font-bold rounded-xl transition-all shadow-[0_0_20px_rgba(34,197,94,0.3)] group-hover:shadow-[0_0_30px_rgba(34,197,94,0.5)]">
                                    <i class="fas fa-play mr-2"></i> <?php echo $taken_count > 0 ? "Yana ishlash" : "Testni boshlash"; ?>
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <div class="mt-12 bg-blue-500/10 border border-blue-500/20 rounded-2xl p-6 relative overflow-hidden">
                <h3 class="text-blue-400 font-bold text-lg mb-2"><i class="fas fa-info-circle mr-2"></i> Qoidalar</h3>
                <ul class="list-disc list-inside text-slate-400 space-y-2 text-sm relative z-10">
                    <li>Har bir test faqat belgilan miqdorda ishlanadi.</li>
                    <li>Ajratilgan vaqt ichida javob belgilanmasa, avtomatik ravishda yakunlanadi.</li>
                    <li>Barcha savollar yakunlangach, natija darhol ekranda e'lon qilinadi.</li>
                </ul>
            </div>

            <?php
            // Foydalanuvchi test ishlaganmi?
            $user_has_results_q = "
                SELECT SUM(tr.score) as total_score, SUM(tr.total) as total_questions, COUNT(DISTINCT tr.test_id) as tests_taken
                FROM test_results tr 
                JOIN tests t ON tr.test_id = t.id 
                WHERE t.contest_id = $contest_id AND tr.user_id = $user_id
            ";
            $res_user_res = $db->query($user_has_results_q);
            $user_result_row = $res_user_res ? mysqli_fetch_assoc($res_user_res) : null;
            $user_has_any_result = $user_result_row && $user_result_row['tests_taken'] > 0;
            
            if ($user_has_any_result) {
                $total_score = (int)$user_result_row['total_score'];
                $total_questions = (int)$user_result_row['total_questions'];
                $percentage = $total_questions > 0 ? round(($total_score / $total_questions) * 100) : 0;
            }
            ?>
            <?php if ($user_has_any_result): ?>
                <?php if ($percentage >= 55): ?>
                <div class="mt-6 bg-gradient-to-r from-yellow-500/10 to-amber-500/10 border border-yellow-500/30 rounded-2xl p-6 flex flex-col sm:flex-row items-center justify-between gap-4">
                    <div>
                        <h3 class="text-yellow-400 font-bold text-lg mb-1"><i class="fas fa-certificate mr-2"></i> Sertifikat mavjud!</h3>
                        <p class="text-slate-400 text-sm">Siz bu tanlovda qatnashgansiz. Sertifikatingizni ko'ring va yuklab oling. O'rtacha natijangiz: <strong class="text-white"><?php echo $percentage; ?>%</strong></p>
                    </div>
                    <a href="certificate.php?contest_id=<?php echo $contest_id; ?>" class="shrink-0 inline-flex items-center gap-2 px-8 py-3 bg-gradient-to-r from-yellow-500 to-amber-500 hover:from-yellow-400 hover:to-amber-400 text-white font-bold rounded-xl transition-all shadow-[0_0_20px_rgba(234,179,8,0.3)]">
                        <i class="fas fa-download"></i> Sertifikatni olish
                    </a>
                </div>
                <?php else: ?>
                <div class="mt-6 bg-slate-800/50 border border-slate-700 rounded-2xl p-6 flex flex-col sm:flex-row items-center justify-between gap-4">
                    <div>
                        <h3 class="text-slate-300 font-bold text-lg mb-1"><i class="fas fa-lock mr-2"></i> Sertifikat yopiq</h3>
                        <p class="text-slate-400 text-sm">Sertifikat olish uchun kamida 55% natija ko'rsatishingiz kerak. Sizning natijangiz: <strong class="text-red-400"><?php echo $percentage; ?>%</strong></p>
                    </div>
                </div>
                <?php endif; ?>
            <?php endif; ?>

        <?php elseif ($tab === 'ranking'): ?>
            <h2 class="text-2xl font-bold text-white mb-6">Natijalar Reytingi</h2>
            <div class="glass-panel rounded-2xl overflow-hidden border border-white/5">
                <div class="overflow-x-auto">
                    <table class="w-full text-left">
                        <thead class="bg-white/5 border-b border-white/5">
                            <tr>
                                <th class="py-4 px-6 font-bold text-slate-300">O'rin</th>
                                <th class="py-4 px-6 font-bold text-slate-300">F.I.SH</th>
                                <th class="py-4 px-6 font-bold text-slate-300">Natija (To'g'ri / Jami)</th>
                                <th class="py-4 px-6 font-bold text-slate-300 text-center">Urinishlar</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-white/5 text-sm">
                            <?php if(empty($tab_data)): ?>
                                <tr>
                                    <td colspan="4" class="py-8 text-center text-slate-400">Hozircha natijalar yo'q.</td>
                                </tr>
                            <?php else: ?>
                                <?php $rank = 1; foreach($tab_data as $row): 
                                    $score_perc = ($row['total_questions'] > 0) ? round(($row['total_score'] / $row['total_questions']) * 100) : 0;
                                ?>
                                    <tr class="hover:bg-white/5 transition-colors <?php echo $row['id'] == $user_id ? 'bg-brand-500/10 border-l-4 border-brand-500' : ''; ?>">
                                        <td class="py-4 px-6 font-bold <?php echo $rank <= 3 ? 'text-brand-400' : 'text-slate-500'; ?>">
                                            #<?php echo $rank; ?>
                                        </td>
                                        <td class="py-4 px-6 font-medium text-white">
                                            <?php echo htmlspecialchars($row['last_name'] . ' ' . $row['first_name']); ?>
                                            <?php if($row['id'] == $user_id): ?><span class="ml-2 text-[10px] bg-brand-500/20 text-brand-400 px-2 py-0.5 rounded-full">Siz</span><?php endif; ?>
                                        </td>
                                        <td class="py-4 px-6 font-bold <?php echo $score_perc >= 60 ? 'text-brand-400' : 'text-red-400'; ?>">
                                            <?php echo $row['total_score']; ?> / <?php echo $row['total_questions']; ?> (<?php echo $score_perc; ?>%)
                                        </td>
                                        <td class="py-4 px-6 text-slate-400 font-bold text-center">
                                            <?php echo $row['total_attempts']; ?> ta
                                        </td>
                                    </tr>
                                <?php $rank++; endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

        <?php elseif ($tab === 'participants'): ?>
            <h2 class="text-2xl font-bold text-white mb-6">Ishtirokchilar</h2>
            <div class="glass-panel rounded-2xl overflow-hidden border border-white/5">
                <div class="overflow-x-auto">
                    <table class="w-full text-left">
                        <thead class="bg-white/5 border-b border-white/5">
                            <tr>
                                <th class="py-4 px-6 font-bold text-slate-300">F.I.SH</th>
                                <th class="py-4 px-6 font-bold text-slate-300 text-right">Qo'shilgan vaqti</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-white/5 text-sm">
                            <?php if(empty($tab_data)): ?>
                                <tr>
                                    <td colspan="2" class="py-8 text-center text-slate-400">Ishtirokchilar topilmadi.</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach($tab_data as $row): ?>
                                    <tr class="hover:bg-white/5 transition-colors">
                                        <td class="py-4 px-6 font-medium text-white">
                                            <?php echo htmlspecialchars($row['last_name'] . ' ' . $row['first_name']); ?>
                                        </td>
                                        <td class="py-4 px-6 text-slate-400 text-right">
                                            <?php echo date('d.m.Y H:i', strtotime($row['joined_at'])); ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

        <?php elseif ($tab === 'attempts'): ?>
            <h2 class="text-2xl font-bold text-white mb-6">Barcha urinishlar</h2>
            <div class="glass-panel rounded-2xl overflow-hidden border border-white/5">
                <div class="overflow-x-auto">
                    <table class="w-full text-left">
                        <thead class="bg-white/5 border-b border-white/5">
                            <tr>
                                <th class="py-4 px-6 font-bold text-slate-300">F.I.SH</th>
                                <th class="py-4 px-6 font-bold text-slate-300">Test nomi</th>
                                <th class="py-4 px-6 font-bold text-slate-300">Natija</th>
                                <th class="py-4 px-6 font-bold text-slate-300 text-right">Sana</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-white/5 text-sm">
                            <?php if(empty($tab_data)): ?>
                                <tr>
                                    <td colspan="4" class="py-8 text-center text-slate-400">Hozircha hech kim test ishlamagan.</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach($tab_data as $row): 
                                    $score_perc = ($row['total'] > 0) ? round(($row['score'] / $row['total']) * 100) : 0;
                                    $c_class = $score_perc >= 60 ? 'text-brand-400' : 'text-red-400';
                                ?>
                                    <tr class="hover:bg-white/5 transition-colors">
                                        <td class="py-4 px-6 font-medium text-white">
                                            <?php echo htmlspecialchars($row['last_name'] . ' ' . $row['first_name']); ?>
                                        </td>
                                        <td class="py-4 px-6 text-slate-300">
                                            <?php echo htmlspecialchars($row['test_name']); ?>
                                        </td>
                                        <td class="py-4 px-6 font-bold <?php echo $c_class; ?>">
                                            <?php echo $row['score']; ?> / <?php echo $row['total']; ?> (<?php echo $score_perc; ?>%)
                                        </td>
                                        <td class="py-4 px-6 text-slate-400 text-right">
                                            <?php echo date('d.m.Y H:i', strtotime($row['completed_at'])); ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            
            <!-- Pagination -->
            <?php if (!empty($tab_data) && $total_pages > 1): ?>
                <div class="flex justify-center items-center gap-2 mt-8">
                    <?php for($i = 1; $i <= $total_pages; $i++): ?>
                        <a href="?id=<?php echo $contest_id; ?>&tab=attempts&page=<?php echo $i; ?>" class="w-10 h-10 flex items-center justify-center rounded-xl font-bold transition-all <?php echo $i === $page ? 'bg-brand-500 text-dark-950 shadow-[0_0_15px_rgba(34,197,94,0.3)]' : 'bg-white/5 text-slate-400 hover:bg-white/10 hover:text-white border border-white/5'; ?>">
                            <?php echo $i; ?>
                        </a>
                    <?php endfor; ?>
                </div>
            <?php endif; ?>
            
        <?php endif; ?>
        
    </main>

</body>
</html>
