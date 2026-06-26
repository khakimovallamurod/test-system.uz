<?php
require_once '../config.php';
require_once '../includes/auth.php';

require_login();
check_role_access('admin');

$query = "
    SELECT r.*, u.first_name, u.last_name, t.name as test_title, c.name as contest_name
    FROM test_results r
    JOIN users u ON r.user_id = u.id
    JOIN tests t ON r.test_id = t.id
    JOIN contests c ON t.contest_id = c.id
    ORDER BY r.completed_at DESC
";
$result = $db->query($query);
$results = [];
if($result) {
    while($row = mysqli_fetch_assoc($result)) {
        $results[] = $row;
    }
}

include '../includes/header.php';
include '../includes/sidebar.php';
?>

<div class="flex-1 flex flex-col min-w-0 bg-slate-50">
    <?php include '../includes/navbar.php'; ?>
    
    <main class="flex-1 overflow-y-auto p-4 sm:p-6 lg:p-8">
        <div class="w-full">
            
            <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4 mb-8">
                <div>
                    <h1 class="text-2xl font-bold text-slate-900">Umumiy Natijalar</h1>
                    <p class="text-sm text-slate-500 mt-1">Tizimdagi barcha ishlangan testlar natijalari reytingi</p>
                </div>
            </div>

            <div class="bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="bg-slate-50 border-b border-slate-200 text-sm">
                                <th class="py-4 px-6 font-semibold text-slate-600">O'quvchi</th>
                                <th class="py-4 px-6 font-semibold text-slate-600">Tanlov / Test</th>
                                <th class="py-4 px-6 font-semibold text-slate-600">Natija</th>
                                <th class="py-4 px-6 font-semibold text-slate-600">Sanasi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 text-sm">
                            <?php if (count($results) > 0): ?>
                                <?php foreach ($results as $r): 
                                    $score_percentage = ($r['total'] > 0) ? round(($r['score'] / $r['total']) * 100) : 0;
                                    $status_color = $score_percentage >= 80 ? 'text-emerald-600 bg-emerald-50' : 
                                                  ($score_percentage >= 60 ? 'text-blue-600 bg-blue-50' : 
                                                  ($score_percentage >= 40 ? 'text-yellow-600 bg-yellow-50' : 'text-red-600 bg-red-50'));
                                ?>
                                    <tr class="hover:bg-slate-50 transition-colors">
                                        <td class="py-4 px-6 font-medium text-slate-900">
                                            <?php echo htmlspecialchars($r['last_name'] . ' ' . $r['first_name']); ?>
                                        </td>
                                        <td class="py-4 px-6 text-slate-600">
                                            <div class="font-medium text-slate-900"><?php echo htmlspecialchars($r['contest_name']); ?></div>
                                            <div class="text-xs text-slate-500"><?php echo htmlspecialchars($r['test_title']); ?></div>
                                        </td>
                                        <td class="py-4 px-6">
                                            <span class="inline-flex items-center px-2.5 py-1 rounded-lg font-medium <?php echo $status_color; ?>">
                                                <?php echo $r['score']; ?> / <?php echo $r['total']; ?> (<?php echo $score_percentage; ?>%)
                                            </span>
                                        </td>
                                        <td class="py-4 px-6 text-slate-500">
                                            <?php echo date('d.m.Y H:i', strtotime($r['completed_at'])); ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="4" class="py-8 text-center text-slate-500">
                                        Hozircha natijalar yo'q.
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

        </div>
    </main>
</div>

<?php include '../includes/footer.php'; ?>
