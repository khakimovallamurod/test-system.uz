<?php
require_once '../config.php';
require_once '../includes/auth.php';
check_role_access('teacher');

$teacher_id = $_SESSION['user_id'];
$contest_id = isset($_GET['contest_id']) ? (int)$_GET['contest_id'] : 0;

include '../includes/header.php';
include '../includes/sidebar.php';
?>

<div class="flex-1 flex flex-col min-w-0 bg-slate-50">
    <?php include '../includes/navbar.php'; ?>
    
    <main class="flex-1 overflow-y-auto p-4 sm:p-6 pb-24 md:pb-6">
        <div class="w-full">
            
            <?php if ($contest_id === 0): ?>
                <!-- List of Contests -->
                <div class="flex justify-between items-center mb-6">
                    <div>
                        <h1 class="text-2xl font-bold text-slate-900">Reytinglar</h1>
                        <p class="text-sm text-slate-500 mt-1">Tanlovlar bo'yicha o'quvchilar natijalari</p>
                    </div>
                </div>

                <?php
                // Fetch contests and stats
                $query = "SELECT c.*, 
                          (SELECT COUNT(id) FROM tests WHERE contest_id = c.id) as tests_count,
                          (SELECT COUNT(DISTINCT tr.user_id) 
                           FROM test_results tr 
                           JOIN tests t ON tr.test_id = t.id 
                           WHERE t.contest_id = c.id) as participants_count 
                          FROM contests c 
                          WHERE c.teacher_id = $teacher_id 
                          ORDER BY c.id DESC";
                $result = $db->query($query);
                $contests = [];
                if($result) {
                    while($row = mysqli_fetch_assoc($result)) {
                        $contests[] = $row;
                    }
                }
                ?>

                <?php if (empty($contests)): ?>
                <div class="bg-white rounded-3xl shadow-sm border border-slate-200 text-center py-20 px-4">
                    <div class="w-20 h-20 bg-slate-50 rounded-full flex items-center justify-center mx-auto mb-5">
                        <i class="fas fa-trophy text-slate-400 text-3xl"></i>
                    </div>
                    <h3 class="text-lg font-bold text-slate-800 mb-2">Hali tanlovlar yo'q</h3>
                    <p class="text-slate-500">Reytinglarni ko'rish uchun avval tanlov yarating.</p>
                </div>
                <?php else: ?>
                <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-6">
                    <?php foreach ($contests as $contest): ?>
                    <div class="bg-white rounded-2xl shadow-sm border border-slate-200 p-5 hover:shadow-md transition-shadow flex flex-col">
                        <div class="flex items-start gap-4 mb-4">
                            <?php if($contest['image']): ?>
                                <img src="../uploads/<?php echo htmlspecialchars($contest['image']); ?>" alt="Img" class="w-16 h-16 rounded-xl object-cover border border-slate-100 flex-shrink-0">
                            <?php else: ?>
                                <div class="w-16 h-16 rounded-xl bg-slate-100 flex items-center justify-center text-slate-400 flex-shrink-0">
                                    <i class="fas fa-image text-xl"></i>
                                </div>
                            <?php endif; ?>
                            <div class="flex-1 min-w-0">
                                <h3 class="font-bold text-slate-900 text-lg truncate"><?php echo htmlspecialchars($contest['name']); ?></h3>
                                <p class="text-xs text-slate-500 mt-1 line-clamp-2"><?php echo htmlspecialchars($contest['description']); ?></p>
                            </div>
                        </div>
                        
                        <div class="grid grid-cols-2 gap-3 mb-5">
                            <div class="bg-blue-50 rounded-xl p-3">
                                <p class="text-[10px] text-blue-600 font-bold uppercase tracking-wider mb-1">Testlar</p>
                                <p class="text-lg font-bold text-blue-900"><?php echo $contest['tests_count']; ?></p>
                            </div>
                            <div class="bg-emerald-50 rounded-xl p-3">
                                <p class="text-[10px] text-emerald-600 font-bold uppercase tracking-wider mb-1">Ishtirokchilar</p>
                                <p class="text-lg font-bold text-emerald-900"><?php echo $contest['participants_count']; ?></p>
                            </div>
                        </div>

                        <div class="mt-auto pt-4 border-t border-slate-100">
                            <a href="ratings.php?contest_id=<?php echo $contest['id']; ?>" class="w-full flex items-center justify-center gap-2 bg-[#064e3b] hover:bg-green-900 text-white font-medium py-2.5 rounded-xl transition-colors">
                                <i class="fas fa-chart-bar"></i> Natijalarni ko'rish
                            </a>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>

            <?php else: ?>
                <!-- Single Contest Rating -->
                <?php
                // Verify contest ownership
                $contest = $db->get_data_by_table('contests', ['id' => $contest_id, 'teacher_id' => $teacher_id]);
                if (!$contest) {
                    echo "<script>window.location.href='ratings.php';</script>";
                    exit;
                }

                // Query to get student overall results for this contest
                // This will sum the score and total of all tests taken by the user in this contest
                $res_query = "SELECT u.id as user_id, u.first_name, u.last_name, 
                              SUM(tr.score) as total_score, 
                              SUM(tr.total) as total_questions,
                              COUNT(tr.id) as attempts_count,
                              MAX(tr.completed_at) as last_attempt
                              FROM test_results tr
                              JOIN tests t ON tr.test_id = t.id
                              JOIN users u ON tr.user_id = u.id
                              WHERE t.contest_id = $contest_id
                              GROUP BY u.id
                              ORDER BY total_score DESC, total_questions ASC, last_attempt ASC";
                $results_data = [];
                $res_obj = $db->query($res_query);
                if($res_obj) {
                    while($r = mysqli_fetch_assoc($res_obj)) {
                        $results_data[] = $r;
                    }
                }
                ?>

                <div class="flex items-center gap-4 mb-6">
                    <a href="ratings.php" class="w-10 h-10 bg-white border border-slate-200 rounded-xl flex items-center justify-center hover:bg-slate-50 transition shadow-sm text-slate-600">
                        <i class="fas fa-arrow-left"></i>
                    </a>
                    <div>
                        <h1 class="text-2xl font-bold text-slate-900">Reyting</h1>
                        <p class="text-sm text-slate-500 mt-1"><?php echo htmlspecialchars($contest['name']); ?> natijalari</p>
                    </div>
                </div>

                <div class="bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden">
                    <div class="overflow-x-auto w-full">
                        <table class="min-w-full w-full divide-y divide-slate-200">
                            <thead class="bg-slate-50">
                                <tr>
                                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-slate-500 uppercase tracking-wider">O'rin</th>
                                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-slate-500 uppercase tracking-wider">F.I.Sh</th>
                                    <th scope="col" class="px-6 py-3 text-center text-xs font-medium text-slate-500 uppercase tracking-wider">Testlar (urinish)</th>
                                    <th scope="col" class="px-6 py-3 text-center text-xs font-medium text-slate-500 uppercase tracking-wider">To'g'ri javoblar</th>
                                    <th scope="col" class="px-6 py-3 text-center text-xs font-medium text-slate-500 uppercase tracking-wider">Foiz</th>
                                    <th scope="col" class="px-6 py-3 text-right text-xs font-medium text-slate-500 uppercase tracking-wider">So'nggi faollik</th>
                                </tr>
                            </thead>
                            <tbody class="bg-white divide-y divide-slate-200">
                                <?php if (count($results_data) > 0): ?>
                                    <?php foreach ($results_data as $index => $row): 
                                        $rank = $index + 1;
                                        $percent = $row['total_questions'] > 0 ? round(($row['total_score'] / $row['total_questions']) * 100, 1) : 0;
                                        
                                        // Top 3 style
                                        $rankClass = "text-slate-500 font-medium";
                                        $medal = "";
                                        if($rank == 1) { $rankClass = "text-amber-500 font-bold text-lg"; $medal = "🏆"; }
                                        elseif($rank == 2) { $rankClass = "text-slate-400 font-bold text-lg"; $medal = "🥈"; }
                                        elseif($rank == 3) { $rankClass = "text-orange-400 font-bold text-lg"; $medal = "🥉"; }
                                    ?>
                                        <tr class="hover:bg-slate-50 transition-colors">
                                            <td class="px-6 py-4 whitespace-nowrap text-sm <?php echo $rankClass; ?>">
                                                <?php echo $rank; ?> <?php echo $medal; ?>
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap">
                                                <div class="text-sm font-bold text-slate-900"><?php echo htmlspecialchars($row['first_name'] . ' ' . $row['last_name']); ?></div>
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap text-center">
                                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-slate-100 text-slate-800">
                                                    <?php echo $row['attempts_count']; ?> marta
                                                </span>
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap text-center">
                                                <div class="text-sm font-bold text-green-600"><?php echo $row['total_score']; ?> / <?php echo $row['total_questions']; ?></div>
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap text-center">
                                                <div class="w-full bg-slate-200 rounded-full h-2.5 mb-1 max-w-[80px] mx-auto">
                                                  <div class="bg-green-500 h-2.5 rounded-full" style="width: <?php echo $percent; ?>%"></div>
                                                </div>
                                                <span class="text-xs font-semibold text-slate-700"><?php echo $percent; ?>%</span>
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap text-right text-sm text-slate-500">
                                                <?php echo date('d.m.Y H:i', strtotime($row['last_attempt'])); ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="6" class="px-6 py-10 text-center text-slate-500">
                                            <i class="fas fa-info-circle text-xl mb-2 block"></i>
                                            Bu tanlovda hali hech kim test ishlamagan.
                                        </td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            <?php endif; ?>

        </div>
    </main>
</div>

<?php include '../includes/footer.php'; ?>
