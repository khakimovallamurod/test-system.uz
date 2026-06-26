<?php
require_once '../config.php';
require_once '../includes/auth.php';

require_login();
check_role_access('admin');

// Handle Actions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $id = (int)$_POST['user_id'];
    if ($_POST['action'] === 'delete') {
        if ($id !== $_SESSION['user_id']) {
            $db->query("DELETE FROM users WHERE id = $id");
            $_SESSION['flash_success'] = "Foydalanuvchi muvaffaqiyatli o'chirildi!";
        } else {
            $_SESSION['flash_error'] = "O'zingizni o'chira olmaysiz!";
        }
    } elseif ($_POST['action'] === 'block') {
        if ($id !== $_SESSION['user_id']) {
            $db->query("UPDATE users SET status = 'blocked' WHERE id = $id");
            $_SESSION['flash_success'] = "Foydalanuvchi bloklandi!";
        } else {
            $_SESSION['flash_error'] = "O'zingizni bloklay olmaysiz!";
        }
    } elseif ($_POST['action'] === 'unblock') {
        $db->query("UPDATE users SET status = 'active' WHERE id = $id");
        $_SESSION['flash_success'] = "Foydalanuvchi blokdan chiqarildi!";
    }
    header("Location: users.php");
    exit;
}

$users_query = "SELECT * FROM users ORDER BY created_at DESC";
$users_result = $db->query($users_query);
$users = [];
if($users_result) {
    while($row = mysqli_fetch_assoc($users_result)) {
        $users[] = $row;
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
                    <h1 class="text-2xl font-bold text-slate-900">Barcha foydalanuvchilar</h1>
                    <p class="text-sm text-slate-500 mt-1">Tizimdagi o'quvchi va o'qituvchilar hisobini boshqarish</p>
                </div>
                <div class="w-full sm:w-auto">
                    <div class="relative">
                        <input type="text" id="searchInput" onkeyup="searchTable()" placeholder="Foydalanuvchini qidirish..." class="w-full sm:w-64 pl-10 pr-4 py-2 bg-white border border-slate-200 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500 transition-colors">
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
            <?php if (isset($_SESSION['flash_error'])): ?>
                <div class="mb-6 p-4 rounded-xl bg-red-50 border border-red-200 text-red-700 flex items-center">
                    <i class="fas fa-exclamation-circle mr-3"></i>
                    <?php echo $_SESSION['flash_error']; unset($_SESSION['flash_error']); ?>
                </div>
            <?php endif; ?>

            <div class="bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="bg-slate-50 border-b border-slate-200 text-sm">
                                <th class="py-4 px-6 font-semibold text-slate-600">ID</th>
                                <th class="py-4 px-6 font-semibold text-slate-600">F.I.SH</th>
                                <th class="py-4 px-6 font-semibold text-slate-600">Telefon</th>
                                <th class="py-4 px-6 font-semibold text-slate-600">Holat</th>
                                <th class="py-4 px-6 font-semibold text-slate-600">Rol</th>
                                <th class="py-4 px-6 font-semibold text-slate-600">Sanasi</th>
                                <th class="py-4 px-6 font-semibold text-slate-600 text-right">Harakat</th>
                            </tr>
                        </thead>
                        <tbody id="usersTableBody" class="divide-y divide-slate-100 text-sm">
                            <?php if (count($users) > 0): ?>
                                <?php foreach ($users as $u): ?>
                                    <tr class="hover:bg-slate-50 transition-colors">
                                        <td class="py-4 px-6 text-slate-500">#<?php echo $u['id']; ?></td>
                                        <td class="py-4 px-6 font-medium text-slate-900">
                                            <?php echo htmlspecialchars($u['last_name'] . ' ' . $u['first_name']); ?>
                                        </td>
                                        <td class="py-4 px-6 text-slate-600"><?php echo htmlspecialchars($u['phone']); ?></td>
                                        <td class="py-4 px-6">
                                            <?php if (isset($u['status']) && $u['status'] === 'blocked'): ?>
                                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-red-100 text-red-800">Bloklangan</span>
                                            <?php else: ?>
                                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-green-100 text-green-800">Faol</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="py-4 px-6">
                                            <?php if ($u['role'] === 'admin'): ?>
                                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-purple-100 text-purple-800">Admin</span>
                                            <?php elseif ($u['role'] === 'teacher'): ?>
                                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-blue-100 text-blue-800">O'qituvchi</span>
                                            <?php else: ?>
                                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-slate-100 text-slate-800">O'quvchi</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="py-4 px-6 text-slate-500"><?php echo date('d.m.Y H:i', strtotime($u['created_at'])); ?></td>
                                        <td class="py-4 px-6 text-right">
                                            <?php if ($u['id'] !== $_SESSION['user_id']): ?>
                                            
                                            <?php if (isset($u['status']) && $u['status'] === 'blocked'): ?>
                                                <form action="users.php" method="POST" class="inline-block">
                                                    <input type="hidden" name="action" value="unblock">
                                                    <input type="hidden" name="user_id" value="<?php echo $u['id']; ?>">
                                                    <button type="submit" class="p-2 text-slate-400 hover:text-green-600 hover:bg-green-50 rounded-lg transition-colors" title="Blokdan chiqarish">
                                                        <i class="fas fa-unlock"></i>
                                                    </button>
                                                </form>
                                            <?php else: ?>
                                                <form action="users.php" method="POST" class="inline-block">
                                                    <input type="hidden" name="action" value="block">
                                                    <input type="hidden" name="user_id" value="<?php echo $u['id']; ?>">
                                                    <button type="submit" class="p-2 text-slate-400 hover:text-orange-600 hover:bg-orange-50 rounded-lg transition-colors" title="Bloklash">
                                                        <i class="fas fa-ban"></i>
                                                    </button>
                                                </form>
                                            <?php endif; ?>

                                            <form action="users.php" method="POST" class="inline-block" onsubmit="return confirm('Rostdan ham ushbu foydalanuvchini o\'chirmoqchimisiz?');">
                                                <input type="hidden" name="action" value="delete">
                                                <input type="hidden" name="user_id" value="<?php echo $u['id']; ?>">
                                                <button type="submit" class="p-2 text-slate-400 hover:text-red-600 hover:bg-red-50 rounded-lg transition-colors" title="O'chirish">
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                            </form>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="6" class="py-8 text-center text-slate-500">
                                        Hozircha foydalanuvchilar yo'q.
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
    let tbody = document.getElementById("usersTableBody");
    let tr = tbody.getElementsByTagName("tr");

    for (let i = 0; i < tr.length; i++) {
        let tdName = tr[i].getElementsByTagName("td")[1];
        let tdPhone = tr[i].getElementsByTagName("td")[2];
        if (tdName || tdPhone) {
            let txtName = tdName.textContent || tdName.innerText;
            let txtPhone = tdPhone.textContent || tdPhone.innerText;
            if (txtName.toLowerCase().indexOf(filter) > -1 || txtPhone.toLowerCase().indexOf(filter) > -1) {
                tr[i].style.display = "";
            } else {
                tr[i].style.display = "none";
            }
        }
    }
}
</script>

<?php include '../includes/footer.php'; ?>
