<?php
require_once '../config.php';
require_once '../includes/auth.php';
check_role_access('teacher');

$teacher_id = $_SESSION['user_id'];
$error = '';
$success = '';

// Handle POST actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        if ($_POST['action'] === 'add') {
            $name = trim($_POST['name'] ?? '');
            if (empty($name)) {
                $_SESSION['flash_error'] = "Toifa nomini kiriting!";
            } else {
                $insert = $db->insert('question_categories', ['name' => $name]);
                if ($insert) $_SESSION['flash_success'] = "Toifa qo'shildi!";
                else $_SESSION['flash_error'] = "Xatolik yuz berdi!";
            }
        } elseif ($_POST['action'] === 'edit') {
            $id = (int)$_POST['id'];
            $name = trim($_POST['name'] ?? '');
            if (!empty($name)) {
                $update = $db->update('question_categories', ['name' => $name], "id=$id");
                if ($update) $_SESSION['flash_success'] = "Toifa yangilandi!";
            }
        } elseif ($_POST['action'] === 'delete') {
            $id = (int)$_POST['id'];
            $delete = $db->delete('question_categories', "id=$id");
            if ($delete) $_SESSION['flash_success'] = "Toifa o'chirildi!";
            else $_SESSION['flash_error'] = "Xatolik yuz berdi!";
        }
    }
    header("Location: question_categories.php");
    exit;
}

$error = $_SESSION['flash_error'] ?? '';
$success = $_SESSION['flash_success'] ?? '';
unset($_SESSION['flash_error'], $_SESSION['flash_success']);

$categories = $db->get_data_by_table_all('question_categories', "ORDER BY id ASC");

include '../includes/header.php';
include '../includes/sidebar.php';
?>

<div class="flex-1 flex flex-col min-w-0 bg-slate-50">
    <?php include '../includes/navbar.php'; ?>
    <main class="flex-1 overflow-y-auto p-4 sm:p-6 pb-24 md:pb-6">
        <div class="flex justify-between items-center mb-6">
            <h1 class="text-2xl font-bold text-slate-900">Savollar Bazasi (Toifalar)</h1>
            <button onclick="openAddModal()" class="px-4 py-2 bg-[#064e3b] text-white rounded-lg text-sm font-medium">Yangi toifa</button>
        </div>
        
        <?php if ($error) echo "<div class='mb-4 p-4 bg-red-50 text-red-600 rounded'>$error</div>"; ?>
        <?php if ($success) echo "<div class='mb-4 p-4 bg-green-50 text-green-600 rounded'>$success</div>"; ?>
        
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
            <?php foreach ($categories as $cat): 
                $q_count = $db->query("SELECT COUNT(*) as cnt FROM questions WHERE category_id = {$cat['id']}");
                $cnt = mysqli_fetch_assoc($q_count)['cnt'];
            ?>
            <div class="bg-white p-5 rounded-xl shadow-sm border border-slate-200">
                <h3 class="font-bold text-lg text-slate-800 mb-2"><?php echo htmlspecialchars($cat['name']); ?></h3>
                <p class="text-sm text-slate-500 mb-4"><?php echo $cnt; ?> ta savol</p>
                <div class="flex gap-2">
                    <a href="questions.php?category_id=<?php echo $cat['id']; ?>" class="flex-1 text-center bg-blue-50 text-blue-600 py-2 rounded-lg text-sm font-medium hover:bg-blue-100">Savollarni ko'rish</a>
                    <button onclick='openEditModal(<?php echo htmlspecialchars(json_encode($cat), ENT_QUOTES, "UTF-8"); ?>)' class="px-3 bg-slate-100 text-slate-600 rounded-lg hover:bg-slate-200"><i class="fas fa-edit"></i></button>
                    <button onclick="deleteCat(<?php echo $cat['id']; ?>)" class="px-3 bg-red-50 text-red-600 rounded-lg hover:bg-red-100"><i class="fas fa-trash"></i></button>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </main>
</div>

<!-- Modal -->
<div id="catModal" class="fixed inset-0 z-50 hidden overflow-y-auto bg-slate-900/50">
    <div class="flex items-center justify-center min-h-screen p-4">
        <div class="bg-white rounded-2xl w-full max-w-md p-6">
            <h3 class="text-lg font-bold mb-4" id="modalTitle">Yangi toifa</h3>
            <form method="POST">
                <input type="hidden" name="action" id="modalAction" value="add">
                <input type="hidden" name="id" id="modalId" value="">
                <input type="text" name="name" id="catName" class="w-full border rounded-lg p-2 mb-4" placeholder="Toifa nomi" required>
                <div class="flex justify-end gap-2">
                    <button type="button" onclick="closeModal()" class="px-4 py-2 border rounded-lg text-sm">Bekor qilish</button>
                    <button type="submit" class="px-4 py-2 bg-[#064e3b] text-white rounded-lg text-sm">Saqlash</button>
                </div>
            </form>
        </div>
    </div>
</div>

<form id="deleteForm" method="POST" class="hidden">
    <input type="hidden" name="action" value="delete">
    <input type="hidden" name="id" id="deleteId" value="">
</form>

<script>
    function openAddModal() {
        document.getElementById('modalTitle').innerText = 'Yangi toifa';
        document.getElementById('modalAction').value = 'add';
        document.getElementById('catName').value = '';
        document.getElementById('catModal').classList.remove('hidden');
    }
    function openEditModal(data) {
        document.getElementById('modalTitle').innerText = 'Toifani tahrirlash';
        document.getElementById('modalAction').value = 'edit';
        document.getElementById('modalId').value = data.id;
        document.getElementById('catName').value = data.name;
        document.getElementById('catModal').classList.remove('hidden');
    }
    function closeModal() { document.getElementById('catModal').classList.add('hidden'); }
    function deleteCat(id) {
        if (confirm("Rostdan o'chirmoqchimisiz?")) {
            document.getElementById('deleteId').value = id;
            document.getElementById('deleteForm').submit();
        }
    }
</script>
<?php include '../includes/footer.php'; ?>
