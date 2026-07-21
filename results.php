<?php
require_once 'config.php';
require_once 'includes/auth.php';

$selected_contest = isset($_GET['contest']) ? max(0, (int)$_GET['contest']) : 0;
$search = trim($_GET['q'] ?? '');
$contest_options = [];
$options_result = $db->query("SELECT c.id, c.name, c.date FROM contests c WHERE EXISTS (SELECT 1 FROM tests t JOIN test_results tr ON tr.test_id=t.id WHERE t.contest_id=c.id) ORDER BY c.date DESC, c.id DESC");
if ($options_result) while ($row = mysqli_fetch_assoc($options_result)) $contest_options[] = $row;

$conditions = [];
if ($selected_contest) $conditions[] = 'c.id = ' . $selected_contest;
if ($search !== '') {
    $escaped = $db->escape($search);
    $conditions[] = "(CONCAT(u.first_name, ' ', u.last_name) LIKE '%$escaped%' OR CONCAT(u.last_name, ' ', u.first_name) LIKE '%$escaped%' OR c.name LIKE '%$escaped%')";
}
$where = $conditions ? 'WHERE ' . implode(' AND ', $conditions) : '';

$rankings = [];
$rank_query = "SELECT c.id contest_id, c.name contest_name, c.date contest_date,
                      u.id user_id, CONCAT(u.first_name, ' ', u.last_name) full_name,
                      SUM(best.best_score) total_score, SUM(best.best_total) total_questions,
                      MAX(best.last_attempt) last_attempt
               FROM contests c
               JOIN tests t ON t.contest_id=c.id
               JOIN (SELECT user_id, test_id, MAX(score) best_score, MAX(total) best_total, MAX(completed_at) last_attempt
                     FROM test_results GROUP BY user_id, test_id) best ON best.test_id=t.id
               JOIN users u ON u.id=best.user_id
               $where
               GROUP BY c.id, c.name, c.date, u.id, u.first_name, u.last_name
               ORDER BY c.date DESC, c.id DESC, total_score DESC, total_questions ASC, last_attempt ASC";
$rank_result = $db->query($rank_query);
if ($rank_result) while ($row = mysqli_fetch_assoc($rank_result)) $rankings[] = $row;

$grouped = [];
foreach ($rankings as $row) $grouped[$row['contest_id']][] = $row;

$is_logged_in = is_logged_in();
$dashboard_url = 'login.php';
if ($is_logged_in) {
    $role = $_SESSION['user_role'] ?? 'user';
    $dashboard_url = $role === 'admin' ? 'admin/dashboard.php' : ($role === 'teacher' ? 'teacher/dashboard.php' : 'index.php');
}
?>
<!DOCTYPE html>
<html lang="uz">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Natijalar — Martaba system</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script>tailwind.config={theme:{extend:{fontFamily:{sans:['Outfit','sans-serif']},colors:{brand:{400:'#4ade80',500:'#22c55e',600:'#16a34a'},dark:{900:'#0f172a',950:'#020617'}}}}}</script>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" rel="stylesheet">
    <style>body{font-family:Outfit,sans-serif;background:#020617;color:#f8fafc}.glass,.glass-panel{background:rgba(15,23,42,.72);border:1px solid rgba(255,255,255,.07);backdrop-filter:blur(12px)}select option{background:#0f172a}</style>
</head>
<body class="min-h-screen">
<style>
    /* Extra padding for mobile bottom nav */
    @media (max-width: 768px) {
        body { padding-bottom: calc(4rem + env(safe-area-inset-bottom)); }
    }
</style>
<nav class="fixed top-0 w-full z-50 glass-panel border-b border-white/5">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex items-center justify-between h-20">
            <a href="index.php" class="flex-shrink-0 flex items-center gap-3">
                <span class="w-10 h-10 rounded-xl bg-gradient-to-br from-brand-400 to-blue-500 flex items-center justify-center text-white shadow-lg shadow-brand-500/30"><i class="fas fa-layer-group text-xl"></i></span>
                <span class="font-black text-xl tracking-tight text-white">Martaba <span class="text-brand-500">system</span></span>
            </a>
            <div class="hidden md:block"><div class="flex items-center space-x-8">
                <a href="index.php" class="text-slate-300 hover:text-white transition-colors text-sm font-medium">Bosh sahifa</a>
                <a href="index.php#contests" class="text-slate-300 hover:text-white transition-colors text-sm font-medium">Tanlovlar</a>
                <a href="videos.php" class="text-slate-300 hover:text-white transition-colors text-sm font-medium">Video darslar</a>
                <a href="index.php#contests" class="text-slate-300 hover:text-white transition-colors text-sm font-medium">Test ishlash</a>
                <a href="results.php" class="text-brand-400 text-sm font-semibold">Natijalar</a>
                <a href="index.php#about" class="text-slate-300 hover:text-white transition-colors text-sm font-medium">Haqida</a>
            </div></div>
            <div class="flex items-center gap-4">
                <?php if ($is_logged_in): ?>
                    <div class="relative group hidden sm:block">
                        <button class="inline-flex items-center justify-center px-3 py-2 sm:px-4 border border-brand-500/30 rounded-xl text-xs sm:text-sm font-bold text-white bg-white/5 hover:bg-white/10"><i class="fas fa-user-circle text-brand-400 text-lg mr-2"></i><span><?= htmlspecialchars($_SESSION['full_name'] ?? 'Profil') ?></span><i class="fas fa-chevron-down ml-2 text-xs text-slate-400"></i></button>
                        <div class="absolute right-0 mt-2 w-48 rounded-xl bg-dark-900 border border-white/10 opacity-0 invisible group-hover:opacity-100 group-hover:visible transition-all z-50"><div class="py-1">
                            <?php if (($_SESSION['user_role'] ?? 'user') !== 'user'): ?><a href="<?= htmlspecialchars($dashboard_url) ?>" class="block px-4 py-2 text-sm text-slate-300 hover:bg-white/5"><i class="fas fa-tachometer-alt w-5 text-brand-400"></i> Kabinetga o'tish</a><?php endif; ?>
                            <a href="logout.php" class="block px-4 py-2 text-sm text-red-400 hover:bg-red-500/10"><i class="fas fa-sign-out-alt w-5"></i> Tizimdan chiqish</a>
                        </div></div>
                    </div>
                    <!-- Mobile User Avatar Only -->
                    <a href="<?php echo $dashboard_url; ?>" class="sm:hidden w-10 h-10 rounded-full border border-brand-500/50 flex items-center justify-center bg-brand-500/10 text-brand-400">
                        <i class="fas fa-user text-lg"></i>
                    </a>
                <?php else: ?>
                    <a href="login.php" class="inline-flex items-center justify-center px-6 py-2.5 border border-brand-500/50 rounded-full text-sm font-bold text-white hover:bg-brand-500/10">Kirish <span class="hidden sm:inline">&nbsp;/ Ro'yxatdan o'tish</span></a>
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
        <a href="videos.php" class="flex flex-col items-center justify-center w-full h-full text-slate-400 hover:text-white transition-colors">
            <i class="fas fa-video text-xl mb-1"></i>
            <span class="text-[10px] font-medium">Darslar</span>
        </a>
        <a href="results.php" class="flex flex-col items-center justify-center w-full h-full text-brand-400 hover:text-brand-300 transition-colors">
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
        <a href="index.php#about" class="mobile-nav-link flex items-center gap-4 text-lg font-bold text-white p-4 rounded-2xl bg-white/5 border border-white/5 active:bg-slate-500/20 active:border-slate-500/50 transition-all">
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
<main class="pt-20">
    <section class="border-b border-white/10 bg-[radial-gradient(circle_at_75%_10%,rgba(20,184,166,.16),transparent_32%)]">
        <div class="mx-auto max-w-7xl px-5 py-16 lg:px-8"><p class="text-sm font-extrabold uppercase tracking-[.18em] text-brand-400">Ochiq reyting</p><h1 class="mt-3 text-4xl font-extrabold tracking-tight sm:text-5xl">Tanlov natijalari</h1><p class="mt-4 max-w-2xl text-slate-400">Tanlovni tanlang yoki ishtirokchi nomi bo‘yicha qidiring. Bu sahifada faqat natijasi mavjud tanlovlar ko‘rsatiladi.</p></div>
    </section>
    <section class="mx-auto max-w-7xl px-5 py-10 lg:px-8">
        <form method="get" class="glass mb-10 grid gap-4 rounded-2xl p-5 md:grid-cols-[1fr_1fr_auto]">
            <label><span class="mb-2 block text-xs font-bold uppercase tracking-wider text-slate-400">Tanlov</span><select name="contest" class="h-12 w-full rounded-xl border border-white/10 bg-white/5 px-4 outline-none focus:border-teal-400"><option value="0">Barcha tanlovlar</option><?php foreach ($contest_options as $option): ?><option value="<?= (int)$option['id'] ?>" <?= $selected_contest === (int)$option['id'] ? 'selected' : '' ?>><?= htmlspecialchars($option['name']) ?></option><?php endforeach; ?></select></label>
            <label><span class="mb-2 block text-xs font-bold uppercase tracking-wider text-slate-400">Qidiruv</span><div class="relative"><i class="fa-solid fa-magnifying-glass absolute left-4 top-4 text-slate-500"></i><input name="q" value="<?= htmlspecialchars($search) ?>" placeholder="Ishtirokchi yoki tanlov nomi" class="h-12 w-full rounded-xl border border-white/10 bg-white/5 pl-11 pr-4 outline-none placeholder:text-slate-600 focus:border-teal-400"></div></label>
            <button class="mt-auto h-12 rounded-xl bg-teal-400 px-7 font-extrabold text-[#07111f] hover:bg-teal-300">Filtrlash</button>
        </form>

        <?php if (!$grouped): ?>
            <div class="rounded-2xl border border-dashed border-white/15 py-20 text-center"><i class="fa-solid fa-chart-simple mb-4 text-4xl text-slate-600"></i><h2 class="text-xl font-extrabold">Natijalar topilmadi</h2><p class="mt-2 text-sm text-slate-500">Tanlangan filtr bo‘yicha hali natija mavjud emas.</p></div>
        <?php else: foreach ($grouped as $rows): $contest = $rows[0]; ?>
            <section class="glass mb-7 overflow-hidden rounded-2xl">
                <div class="flex flex-col gap-2 border-b border-white/10 px-5 py-5 sm:flex-row sm:items-center sm:justify-between"><div><h2 class="text-xl font-extrabold"><?= htmlspecialchars($contest['contest_name']) ?></h2><p class="mt-1 text-sm text-slate-500"><?= date('d.m.Y', strtotime($contest['contest_date'])) ?> · <?= count($rows) ?> ta natija</p></div><a href="contest_detail.php?id=<?= (int)$contest['contest_id'] ?>&tab=ranking" class="text-sm font-bold text-teal-300 hover:text-teal-200">Batafsil reyting <i class="fa-solid fa-arrow-right ml-1"></i></a></div>
                <div class="overflow-x-auto"><table class="w-full min-w-[680px] text-left"><thead class="bg-white/[.035] text-xs uppercase tracking-wider text-slate-500"><tr><th class="px-5 py-4">O‘rin</th><th class="px-5 py-4">Ishtirokchi</th><th class="px-5 py-4">Natija</th><th class="px-5 py-4">Foiz</th><th class="px-5 py-4">Topshirilgan vaqt</th></tr></thead><tbody class="divide-y divide-white/10">
                <?php foreach ($rows as $index => $row): $percent = $row['total_questions'] > 0 ? round($row['total_score'] / $row['total_questions'] * 100, 1) : 0; ?>
                    <tr class="hover:bg-white/[.025]"><td class="px-5 py-4 font-extrabold <?= $index < 3 ? 'text-teal-300' : 'text-slate-500' ?>"><?= $index < 3 ? ['🥇','🥈','🥉'][$index] : '#'.($index+1) ?></td><td class="px-5 py-4 font-bold"><?= htmlspecialchars($row['full_name']) ?></td><td class="px-5 py-4 font-bold"><?= (int)$row['total_score'] ?> / <?= (int)$row['total_questions'] ?></td><td class="px-5 py-4"><span class="rounded-lg bg-teal-400/10 px-2.5 py-1 text-sm font-extrabold text-teal-300"><?= $percent ?>%</span></td><td class="px-5 py-4 text-sm text-slate-400"><?= date('d.m.Y H:i', strtotime($row['last_attempt'])) ?></td></tr>
                <?php endforeach; ?></tbody></table></div>
            </section>
        <?php endforeach; endif; ?>
    </section>
</main>
<footer class="mt-10 border-t border-white/10"><div class="mx-auto max-w-7xl px-5 py-7 text-sm text-slate-500 lg:px-8">© <?= date('Y') ?> Martaba system</div></footer>
<script>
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
</body></html>
