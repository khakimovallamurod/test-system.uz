<?php
require_once '../config.php';
require_once '../includes/auth.php';

require_login();
check_role_access('admin');

// Get generic counts
$users_count = $db->query("SELECT COUNT(*) as cnt FROM users WHERE role='user'")->fetch_assoc()['cnt'];
$teachers_count = $db->query("SELECT COUNT(*) as cnt FROM users WHERE role='teacher'")->fetch_assoc()['cnt'];
$tests_count = $db->query("SELECT COUNT(*) as cnt FROM tests")->fetch_assoc()['cnt'];
$contests_count = $db->query("SELECT COUNT(*) as cnt FROM contests")->fetch_assoc()['cnt'];
$questions_count = $db->query("SELECT COUNT(*) as cnt FROM questions")->fetch_assoc()['cnt'];

// Get total revenue
$total_revenue_q = $db->query("SELECT SUM(amount) as total FROM payments WHERE status='completed'")->fetch_assoc();
$total_revenue = $total_revenue_q['total'] ?? 0;

// Get monthly revenue for Chart.js
$monthly_data = array_fill(1, 12, 0); // 1 to 12 months initialized to 0
$chart_query = "SELECT MONTH(created_at) as month, SUM(amount) as total FROM payments WHERE status='completed' AND YEAR(created_at) = YEAR(CURDATE()) GROUP BY MONTH(created_at)";
$chart_result = $db->query($chart_query);
if ($chart_result) {
    while($row = mysqli_fetch_assoc($chart_result)) {
        $monthly_data[(int)$row['month']] = (int)$row['total'];
    }
}
$monthly_data_json = json_encode(array_values($monthly_data));

// Get recent payments
$recent_payments_query = "
    SELECT p.*, CONCAT(u.first_name, ' ', u.last_name) as full_name, c.name as contest_name 
    FROM payments p 
    LEFT JOIN users u ON p.user_id = u.id 
    LEFT JOIN contests c ON p.contest_id = c.id 
    ORDER BY p.id DESC 
    LIMIT 6
";
$recent_payments = [];
$res = $db->query($recent_payments_query);
if($res){
    while($row = mysqli_fetch_assoc($res)){
        $recent_payments[] = $row;
    }
}

include '../includes/header.php';
include '../includes/sidebar.php';
?>

<div class="flex-1 flex flex-col min-w-0 bg-slate-50">
    <?php include '../includes/navbar.php'; ?>
    
    <!-- Main Content Area -->
    <main class="flex-1 overflow-y-auto p-4 sm:p-6 pb-24 md:pb-6">
        
        <!-- Welcome Banner -->
        <div class="relative overflow-hidden bg-gradient-to-r from-slate-900 to-[#064e3b] rounded-3xl shadow-lg p-8 sm:p-10 mb-8 flex items-center justify-between">
            <div class="relative z-10 text-white">
                <h1 class="text-3xl sm:text-4xl font-black mb-3 text-transparent bg-clip-text bg-gradient-to-r from-white to-green-200">Xush kelibsiz, Admin!</h1>
                <p class="text-green-100/80 text-lg max-w-xl leading-relaxed">
                    Test System platformasining barcha ko'rsatkichlari, moliyaviy tushumlar va foydalanuvchilar harakatini aynan shu yerdan to'liq nazorat qilishingiz mumkin.
                </p>
            </div>
            
            <!-- Decorational Elements -->
            <div class="absolute right-0 top-0 h-full w-1/3 bg-gradient-to-l from-green-500/20 to-transparent"></div>
            <div class="hidden md:block absolute -right-10 -bottom-10 opacity-20">
                <svg width="300" height="300" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"></path>
                    <polyline points="3.27 6.96 12 12.01 20.73 6.96"></polyline>
                    <line x1="12" y1="22.08" x2="12" y2="12"></line>
                </svg>
            </div>
        </div>

        <!-- KPI Cards -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
            <!-- Revenue Card -->
            <div class="bg-white rounded-3xl p-6 shadow-sm border border-slate-200 hover:shadow-lg transition-all duration-300 transform hover:-translate-y-1 relative overflow-hidden group">
                <div class="absolute top-0 right-0 w-32 h-32 bg-emerald-50 rounded-bl-full -mr-16 -mt-16 transition-transform group-hover:scale-110"></div>
                <div class="flex items-center justify-between relative z-10 mb-4">
                    <div class="w-12 h-12 rounded-2xl bg-emerald-100 text-emerald-600 flex items-center justify-center text-xl shadow-inner">
                        <i class="fas fa-wallet"></i>
                    </div>
                    <span class="px-3 py-1 bg-emerald-50 text-emerald-600 text-xs font-bold rounded-full border border-emerald-100">Umumiy Tushum</span>
                </div>
                <div class="relative z-10">
                    <h3 class="text-3xl font-black text-slate-800 mb-1"><?php echo number_format($total_revenue, 0, '', ' '); ?> <span class="text-lg font-bold text-slate-400">UZS</span></h3>
                    <p class="text-sm font-medium text-emerald-600 flex items-center gap-1">
                        <i class="fas fa-chart-line"></i> Barcha muvaffaqiyatli to'lovlar
                    </p>
                </div>
            </div>

            <!-- Users Card -->
            <div class="bg-white rounded-3xl p-6 shadow-sm border border-slate-200 hover:shadow-lg transition-all duration-300 transform hover:-translate-y-1 relative overflow-hidden group">
                <div class="absolute top-0 right-0 w-32 h-32 bg-blue-50 rounded-bl-full -mr-16 -mt-16 transition-transform group-hover:scale-110"></div>
                <div class="flex items-center justify-between relative z-10 mb-4">
                    <div class="w-12 h-12 rounded-2xl bg-blue-100 text-blue-600 flex items-center justify-center text-xl shadow-inner">
                        <i class="fas fa-users"></i>
                    </div>
                </div>
                <div class="relative z-10">
                    <h3 class="text-3xl font-black text-slate-800 mb-1"><?php echo number_format($users_count); ?></h3>
                    <p class="text-sm font-medium text-slate-500">Jami O'quvchilar</p>
                </div>
            </div>

            <!-- Teachers Card -->
            <div class="bg-white rounded-3xl p-6 shadow-sm border border-slate-200 hover:shadow-lg transition-all duration-300 transform hover:-translate-y-1 relative overflow-hidden group">
                <div class="absolute top-0 right-0 w-32 h-32 bg-purple-50 rounded-bl-full -mr-16 -mt-16 transition-transform group-hover:scale-110"></div>
                <div class="flex items-center justify-between relative z-10 mb-4">
                    <div class="w-12 h-12 rounded-2xl bg-purple-100 text-purple-600 flex items-center justify-center text-xl shadow-inner">
                        <i class="fas fa-chalkboard-teacher"></i>
                    </div>
                </div>
                <div class="relative z-10">
                    <h3 class="text-3xl font-black text-slate-800 mb-1"><?php echo number_format($teachers_count); ?></h3>
                    <p class="text-sm font-medium text-slate-500">Jami O'qituvchilar</p>
                </div>
            </div>

            <!-- Content Card -->
            <div class="bg-white rounded-3xl p-6 shadow-sm border border-slate-200 hover:shadow-lg transition-all duration-300 transform hover:-translate-y-1 relative overflow-hidden group">
                <div class="absolute top-0 right-0 w-32 h-32 bg-orange-50 rounded-bl-full -mr-16 -mt-16 transition-transform group-hover:scale-110"></div>
                <div class="flex items-center justify-between relative z-10 mb-4">
                    <div class="w-12 h-12 rounded-2xl bg-orange-100 text-orange-600 flex items-center justify-center text-xl shadow-inner">
                        <i class="fas fa-layer-group"></i>
                    </div>
                </div>
                <div class="relative z-10">
                    <h3 class="text-3xl font-black text-slate-800 mb-1"><?php echo number_format($contests_count); ?></h3>
                    <p class="text-sm font-medium text-slate-500">Jami Tanlovlar (<?php echo $tests_count; ?> test)</p>
                </div>
            </div>
        </div>

        <div class="grid grid-cols-1 xl:grid-cols-3 gap-8">
            
            <!-- Left: Chart Area -->
            <div class="xl:col-span-2 flex flex-col gap-8">
                <!-- Revenue Chart -->
                <div class="bg-white rounded-3xl shadow-sm border border-slate-200 p-6 sm:p-8">
                    <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center mb-8 gap-4">
                        <div>
                            <h2 class="text-xl font-bold text-slate-800">Moliyaviy Tushumlar</h2>
                            <p class="text-sm text-slate-500 mt-1">Joriy yildagi oylar kesimidagi barcha muvaffaqiyatli to'lovlar summasi (UZS)</p>
                        </div>
                        <div class="px-4 py-2 bg-emerald-50 text-emerald-700 rounded-xl font-bold text-sm border border-emerald-100">
                            <i class="fas fa-calendar-alt mr-2"></i> 2026-yil
                        </div>
                    </div>
                    <div class="relative h-[350px] w-full">
                        <canvas id="revenueChart"></canvas>
                    </div>
                </div>

                <!-- Recent Payments Table -->
                <div class="bg-white rounded-3xl shadow-sm border border-slate-200 overflow-hidden">
                    <div class="p-6 sm:p-8 border-b border-slate-100 flex justify-between items-center bg-slate-50/50">
                        <h2 class="text-xl font-bold text-slate-800">Oxirgi To'lovlar</h2>
                        <span class="px-3 py-1 bg-blue-100 text-blue-700 text-xs font-bold rounded-full">So'nggi 6 ta</span>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full text-left border-collapse">
                            <thead>
                                <tr class="bg-slate-50 text-slate-500 text-xs uppercase tracking-wider">
                                    <th class="p-4 font-semibold">Foydalanuvchi</th>
                                    <th class="p-4 font-semibold">Tanlov</th>
                                    <th class="p-4 font-semibold">To'lov Tizimi</th>
                                    <th class="p-4 font-semibold">Summa (UZS)</th>
                                    <th class="p-4 font-semibold">Sana</th>
                                    <th class="p-4 font-semibold text-right">Holat</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 text-sm">
                                <?php if(empty($recent_payments)): ?>
                                    <tr><td colspan="6" class="p-8 text-center text-slate-500">Hozircha to'lovlar mavjud emas</td></tr>
                                <?php else: ?>
                                    <?php foreach($recent_payments as $rp): ?>
                                    <tr class="hover:bg-slate-50/50 transition-colors">
                                        <td class="p-4">
                                            <div class="flex items-center gap-3">
                                                <div class="w-8 h-8 rounded-full bg-slate-200 flex items-center justify-center text-slate-600 font-bold text-xs">
                                                    <?php echo strtoupper(substr($rp['full_name'] ?? 'U', 0, 1)); ?>
                                                </div>
                                                <span class="font-medium text-slate-800"><?php echo htmlspecialchars($rp['full_name'] ?? 'Noma\'lum'); ?></span>
                                            </div>
                                        </td>
                                        <td class="p-4 text-slate-600 truncate max-w-[150px]" title="<?php echo htmlspecialchars($rp['contest_name']); ?>">
                                            <?php echo htmlspecialchars($rp['contest_name']); ?>
                                        </td>
                                        <td class="p-4">
                                            <?php if($rp['provider'] == 'click'): ?>
                                                <span class="px-2 py-1 bg-[#00a1ff]/10 text-[#00a1ff] rounded font-bold text-[10px] tracking-wider uppercase">CLICK</span>
                                            <?php else: ?>
                                                <span class="px-2 py-1 bg-[#33cccc]/10 text-[#33cccc] rounded font-bold text-[10px] tracking-wider uppercase">PAYME</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="p-4 font-bold text-slate-800">
                                            <?php echo number_format($rp['amount'], 0, '', ' '); ?>
                                        </td>
                                        <td class="p-4 text-slate-500 text-xs">
                                            <?php echo date('d.m.Y H:i', strtotime($rp['created_at'])); ?>
                                        </td>
                                        <td class="p-4 text-right">
                                            <?php if($rp['status'] == 'completed'): ?>
                                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold bg-emerald-100 text-emerald-700">
                                                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span> To'langan
                                                </span>
                                            <?php elseif($rp['status'] == 'failed'): ?>
                                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold bg-red-100 text-red-700">
                                                    <span class="w-1.5 h-1.5 rounded-full bg-red-500"></span> Xato
                                                </span>
                                            <?php else: ?>
                                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold bg-amber-100 text-amber-700">
                                                    <span class="w-1.5 h-1.5 rounded-full bg-amber-500 animate-pulse"></span> Kutilmoqda
                                                </span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Right: Admin Actions & Extra Info -->
            <div class="flex flex-col gap-6">
                <!-- System Status -->
                <div class="bg-white rounded-3xl shadow-sm border border-slate-200 p-6">
                    <h3 class="text-lg font-bold text-slate-800 mb-5">Tizim holati</h3>
                    
                    <div class="space-y-5">
                        <div>
                            <div class="flex justify-between text-sm mb-2">
                                <span class="text-slate-600 font-medium">Baza hajmi</span>
                                <span class="text-slate-800 font-bold">Yaxshi</span>
                            </div>
                            <div class="w-full bg-slate-100 rounded-full h-2">
                                <div class="bg-emerald-500 h-2 rounded-full" style="width: 25%"></div>
                            </div>
                        </div>
                        
                        <div>
                            <div class="flex justify-between text-sm mb-2">
                                <span class="text-slate-600 font-medium">Savollar bazasi</span>
                                <span class="text-slate-800 font-bold"><?php echo $questions_count; ?> ta</span>
                            </div>
                        </div>
                        
                        <div class="pt-4 border-t border-slate-100">
                            <div class="flex items-center gap-3 text-emerald-600 bg-emerald-50 p-3 rounded-xl">
                                <i class="fas fa-check-circle text-lg"></i>
                                <span class="text-sm font-semibold">Tizim barqaror ishlamoqda</span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Quick Actions -->
                <div class="bg-white rounded-3xl shadow-sm border border-slate-200 p-6">
                    <h3 class="text-lg font-bold text-slate-800 mb-5">Tezkor amallar</h3>
                    
                    <div class="space-y-3">
                        <a href="users.php" class="flex items-center justify-between p-4 rounded-xl border border-slate-100 hover:border-blue-300 hover:bg-blue-50 transition-colors group">
                            <div class="flex items-center gap-3 text-slate-700 group-hover:text-blue-700 font-medium text-sm">
                                <div class="w-8 h-8 rounded-lg bg-blue-100 text-blue-600 flex items-center justify-center">
                                    <i class="fas fa-user-cog"></i>
                                </div>
                                Foydalanuvchilarni boshqarish
                            </div>
                            <i class="fas fa-chevron-right text-slate-400 group-hover:text-blue-500 text-xs"></i>
                        </a>
                        
                        <a href="all_contests.php" class="flex items-center justify-between p-4 rounded-xl border border-slate-100 hover:border-emerald-300 hover:bg-emerald-50 transition-colors group">
                            <div class="flex items-center gap-3 text-slate-700 group-hover:text-emerald-700 font-medium text-sm">
                                <div class="w-8 h-8 rounded-lg bg-emerald-100 text-emerald-600 flex items-center justify-center">
                                    <i class="fas fa-trophy"></i>
                                </div>
                                Barcha tanlovlarni ko'rish
                            </div>
                            <i class="fas fa-chevron-right text-slate-400 group-hover:text-emerald-500 text-xs"></i>
                        </a>

                        <a href="results.php" class="flex items-center justify-between p-4 rounded-xl border border-slate-100 hover:border-purple-300 hover:bg-purple-50 transition-colors group">
                            <div class="flex items-center gap-3 text-slate-700 group-hover:text-purple-700 font-medium text-sm">
                                <div class="w-8 h-8 rounded-lg bg-purple-100 text-purple-600 flex items-center justify-center">
                                    <i class="fas fa-chart-bar"></i>
                                </div>
                                Umumiy natijalarni ko'rish
                            </div>
                            <i class="fas fa-chevron-right text-slate-400 group-hover:text-purple-500 text-xs"></i>
                        </a>
                    </div>
                </div>
            </div>
        </div>

    </main>
</div>

<!-- Chart.js -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    const ctx = document.getElementById('revenueChart').getContext('2d');
    
    // Gradient fill for line chart
    let gradient = ctx.createLinearGradient(0, 0, 0, 400);
    gradient.addColorStop(0, 'rgba(16, 185, 129, 0.5)'); // emerald-500
    gradient.addColorStop(1, 'rgba(16, 185, 129, 0.0)');
    
    const monthlyData = <?php echo $monthly_data_json; ?>;

    const myChart = new Chart(ctx, {
        type: 'line',
        data: {
            labels: ['Yan', 'Fev', 'Mar', 'Apr', 'May', 'Iyun', 'Iyul', 'Avg', 'Sen', 'Okt', 'Noy', 'Dek'],
            datasets: [{
                label: 'Tushum (UZS)',
                data: monthlyData,
                backgroundColor: gradient,
                borderColor: '#10b981', // emerald-500
                borderWidth: 3,
                pointBackgroundColor: '#ffffff',
                pointBorderColor: '#10b981',
                pointBorderWidth: 2,
                pointRadius: 4,
                pointHoverRadius: 6,
                fill: true,
                tension: 0.4 // curve
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    display: false
                },
                tooltip: {
                    backgroundColor: '#1e293b', // slate-800
                    titleFont: { family: 'Outfit', size: 13 },
                    bodyFont: { family: 'Outfit', size: 14, weight: 'bold' },
                    padding: 12,
                    cornerRadius: 8,
                    displayColors: false,
                    callbacks: {
                        label: function(context) {
                            let label = context.parsed.y || 0;
                            return new Intl.NumberFormat('uz-UZ').format(label) + ' UZS';
                        }
                    }
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    grid: {
                        color: '#f1f5f9', // slate-100
                        drawBorder: false
                    },
                    ticks: {
                        font: { family: 'Outfit' },
                        color: '#94a3b8', // slate-400
                        callback: function(value) {
                            if (value >= 1000000) {
                                return (value / 1000000) + ' mln';
                            } else if (value >= 1000) {
                                return (value / 1000) + ' ming';
                            }
                            return value;
                        }
                    }
                },
                x: {
                    grid: {
                        display: false,
                        drawBorder: false
                    },
                    ticks: {
                        font: { family: 'Outfit' },
                        color: '#64748b' // slate-500
                    }
                }
            },
            interaction: {
                intersect: false,
                mode: 'index',
            },
        }
    });
});
</script>

<?php include '../includes/footer.php'; ?>