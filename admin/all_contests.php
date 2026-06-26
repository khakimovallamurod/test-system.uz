<?php
require_once '../config.php';
require_once '../includes/auth.php';

require_login();
check_role_access('admin');

// Handle Actions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $id = (int)$_POST['contest_id'];
    if ($_POST['action'] === 'delete') {
        $db->query("DELETE FROM contests WHERE id = $id");
        $_SESSION['flash_success'] = "Tanlov muvaffaqiyatli o'chirildi!";
    } elseif ($_POST['action'] === 'block') {
        $db->query("UPDATE contests SET status = 'inactive' WHERE id = $id");
        $_SESSION['flash_success'] = "Tanlov to'xtatildi!";
    } elseif ($_POST['action'] === 'unblock') {
        $db->query("UPDATE contests SET status = 'active' WHERE id = $id");
        $_SESSION['flash_success'] = "Tanlov qayta faollashtirildi!";
    }
    header("Location: all_contests.php");
    exit;
}

$query = "
    SELECT c.*, u.first_name, u.last_name 
    FROM contests c
    JOIN users u ON c.teacher_id = u.id
    ORDER BY c.created_at DESC
";
$result = $db->query($query);
$contests = [];
if($result) {
    while($row = mysqli_fetch_assoc($result)) {
        $contests[] = $row;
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
                    <h1 class="text-2xl font-bold text-slate-900">Barcha Tanlovlar</h1>
                    <p class="text-sm text-slate-500 mt-1">Tizimdagi barcha o'qituvchilar tomonidan yaratilgan tanlovlar</p>
                </div>
                <div class="w-full sm:w-auto">
                    <div class="relative">
                        <input type="text" id="searchInput" onkeyup="searchTable()" placeholder="Tanlov yoki muallif qidirish..." class="w-full sm:w-64 pl-10 pr-4 py-2 bg-white border border-slate-200 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500 transition-colors">
                        <div class="absolute left-3 top-2.5 text-slate-400">
                            <i class="fas fa-search"></i>
                        </div>
                    </div>
                </div>
            </div>

            <?php if (isset($_SESSION['flash_success'])): ?>
                <div class="mb-6 p-4 rounded-xl bg-green-50 border border-green-200 text-green-700 flex items-center">
                    <i class="fas fa-check-circle mr-3"></i>
                    <?php echo $_SESSION['flash_success']; unset($_SESSION['flash_success']); ?>
                </div>
            <?php endif; ?>

            <div class="bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="bg-slate-50 border-b border-slate-200 text-sm">
                                <th class="py-4 px-6 font-semibold text-slate-600">Nomi</th>
                                <th class="py-4 px-6 font-semibold text-slate-600">Muallif</th>
                                <th class="py-4 px-6 font-semibold text-slate-600">Vaqti</th>
                                <th class="py-4 px-6 font-semibold text-slate-600">Holati</th>
                                <th class="py-4 px-6 font-semibold text-slate-600 text-right">Harakat</th>
                            </tr>
                        </thead>
                        <tbody id="contestsTableBody" class="divide-y divide-slate-100 text-sm">
                            <?php if (count($contests) > 0): ?>
                                <?php foreach ($contests as $c): ?>
                                    <tr class="hover:bg-slate-50 transition-colors">
                                        <td class="py-4 px-6 font-medium text-slate-900">
                                            <?php echo htmlspecialchars($c['name']); ?>
                                        </td>
                                        <td class="py-4 px-6 text-slate-600">
                                            <?php echo htmlspecialchars($c['last_name'] . ' ' . $c['first_name']); ?>
                                        </td>
                                        <td class="py-4 px-6 text-slate-500">
                                            <?php echo htmlspecialchars($c['date'] . ' ' . $c['start_time']); ?>
                                        </td>
                                        <td class="py-4 px-6">
                                            <?php if ($c['status'] === 'active'): ?>
                                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-emerald-100 text-emerald-800">Faol</span>
                                            <?php else: ?>
                                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-slate-100 text-slate-800">Faol emas</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="py-4 px-6 text-right">
                                            <?php if ($c['status'] === 'inactive'): ?>
                                                <form action="all_contests.php" method="POST" class="inline-block">
                                                    <input type="hidden" name="action" value="unblock">
                                                    <input type="hidden" name="contest_id" value="<?php echo $c['id']; ?>">
                                                    <button type="submit" class="p-2 text-slate-400 hover:text-green-600 hover:bg-green-50 rounded-lg transition-colors" title="Faollashtirish">
                                                        <i class="fas fa-play"></i>
                                                    </button>
                                                </form>
                                            <?php else: ?>
                                                <form action="all_contests.php" method="POST" class="inline-block">
                                                    <input type="hidden" name="action" value="block">
                                                    <input type="hidden" name="contest_id" value="<?php echo $c['id']; ?>">
                                                    <button type="submit" class="p-2 text-slate-400 hover:text-orange-600 hover:bg-orange-50 rounded-lg transition-colors" title="To'xtatish">
                                                        <i class="fas fa-pause"></i>
                                                    </button>
                                                </form>
                                            <?php endif; ?>

                                            <form action="all_contests.php" method="POST" class="inline-block" onsubmit="return confirm('Rostdan ham ushbu tanlovni o\'chirmoqchimisiz?');">
                                                <input type="hidden" name="action" value="delete">
                                                <input type="hidden" name="contest_id" value="<?php echo $c['id']; ?>">
                                                <button type="submit" class="p-2 text-slate-400 hover:text-red-600 hover:bg-red-50 rounded-lg transition-colors" title="O'chirish">
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="5" class="py-8 text-center text-slate-500">
                                        Hozircha tanlovlar yo'q.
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

<script>
function searchTable() {
    let input = document.getElementById("searchInput");
    let filter = input.value.toLowerCase();
    let tbody = document.getElementById("contestsTableBody");
    let tr = tbody.getElementsByTagName("tr");

    for (let i = 0; i < tr.length; i++) {
        let tdName = tr[i].getElementsByTagName("td")[0];
        let tdAuthor = tr[i].getElementsByTagName("td")[1];
        if (tdName || tdAuthor) {
            let txtName = tdName.textContent || tdName.innerText;
            let txtAuthor = tdAuthor.textContent || tdAuthor.innerText;
            if (txtName.toLowerCase().indexOf(filter) > -1 || txtAuthor.toLowerCase().indexOf(filter) > -1) {
                tr[i].style.display = "";
            } else {
                tr[i].style.display = "none";
            }
        }
    }
}
</script>

<?php include '../includes/footer.php'; ?>
