<?php
require_once '../config.php';
require_once '../includes/auth.php';

require_login();
check_role_access('teacher');

$teacher_id = $_SESSION['user_id'];
$error = '';
$success = '';

// Handle POST actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        if ($_POST['action'] === 'add') {
            $name = trim($_POST['name'] ?? '');
            $description = trim($_POST['description'] ?? '');
            $date = $_POST['date'] ?? '';
            $start_time = $_POST['start_time'] ?? '';
            $end_date = $_POST['end_date'] ?? '';
            $end_time = $_POST['end_time'] ?? '';
            $price = isset($_POST['price']) ? (int)preg_replace('/[\s\x{00A0}\x{202F},]+/u', '', $_POST['price']) : 0;
            if (empty($name) || empty($date) || empty($start_time) || empty($end_date) || empty($end_time)) {
                $_SESSION['flash_error'] = "Barcha majburiy maydonlarni to'ldiring!";
            } else {
                $image = null;
                if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
                    $ext = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
                    $allowed_exts = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
                    if (!in_array($ext, $allowed_exts)) {
                        $_SESSION['flash_error'] = "Faqat rasm formatidagi fayllar (jpg, png, gif, webp) yuklash mumkin!";
                        header("Location: contests.php");
                        exit;
                    }
                    $image = uniqid('img_') . '.' . $ext;
                    move_uploaded_file($_FILES['image']['tmp_name'], '../uploads/' . $image);
                }
                
                $insert = $db->insert('contests', [
                    'name' => $name,
                    'description' => $description,
                    'date' => $date,
                    'start_time' => $start_time,
                    'end_date' => $end_date,
                    'end_time' => $end_time,
                    'price' => $price,
                    'image' => $image,
                    'teacher_id' => $teacher_id
                ]);
                if ($insert) $_SESSION['flash_success'] = "Tanlov muvaffaqiyatli qo'shildi!";
                else $_SESSION['flash_error'] = "Xatolik yuz berdi!";
            }
        } elseif ($_POST['action'] === 'edit') {
            $id = (int)$_POST['id'];
            $name = trim($_POST['name'] ?? '');
            $description = trim($_POST['description'] ?? '');
            $date = $_POST['date'] ?? '';
            $start_time = $_POST['start_time'] ?? '';
            $end_date = $_POST['end_date'] ?? '';
            $end_time = $_POST['end_time'] ?? '';
            $price = isset($_POST['price']) ? (int)preg_replace('/[\s\x{00A0}\x{202F},]+/u', '', $_POST['price']) : 0;
            if (empty($name) || empty($date) || empty($start_time) || empty($end_date) || empty($end_time)) {
                $_SESSION['flash_error'] = "Barcha majburiy maydonlarni to'ldiring!";
            } else {
                // Ensure the contest belongs to this teacher
                $check = $db->get_data_by_table('contests', ['id' => $id, 'teacher_id' => $teacher_id]);
                if ($check) {
                    $image = $check['image'];
                    if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
                        $ext = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
                        $allowed_exts = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
                        if (!in_array($ext, $allowed_exts)) {
                            $_SESSION['flash_error'] = "Faqat rasm formatidagi fayllar (jpg, png, gif, webp) yuklash mumkin!";
                            header("Location: contests.php");
                            exit;
                        }
                        $new_image = uniqid('img_') . '.' . $ext;
                        move_uploaded_file($_FILES['image']['tmp_name'], '../uploads/' . $new_image);
                        $image = $new_image;
                    }
                    $update = $db->update('contests', [
                        'name' => $name,
                        'description' => $description,
                        'date' => $date,
                        'start_time' => $start_time,
                        'end_date' => $end_date,
                        'end_time' => $end_time,
                    'price' => $price,
                        'image' => $image
                    ], "id=$id");
                    if ($update) $_SESSION['flash_success'] = "Tanlov muvaffaqiyatli yangilandi!";
                    else $_SESSION['flash_error'] = "Xatolik yuz berdi!";
                }
            }
        } elseif ($_POST['action'] === 'delete') {
            $id = (int)$_POST['id'];
            $check = $db->get_data_by_table('contests', ['id' => $id, 'teacher_id' => $teacher_id]);
            if ($check) {
                // Should also delete associated tests later, but for now simple delete
                $delete = $db->delete('contests', "id=$id");
                if ($delete) $_SESSION['flash_success'] = "Tanlov o'chirildi!";
                else $_SESSION['flash_error'] = "Xatolik yuz berdi!";
            }
        }
    }
    header("Location: contests.php");
    exit;
}

$error = $_SESSION['flash_error'] ?? '';
$success = $_SESSION['flash_success'] ?? '';
unset($_SESSION['flash_error'], $_SESSION['flash_success']);

// Fetch contests
$query = "SELECT c.*, 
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

include '../includes/header.php';
include '../includes/sidebar.php';
?>

<!-- Add SweetAlert2 -->
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<div class="flex-1 flex flex-col min-w-0 bg-slate-50">
    <?php include '../includes/navbar.php'; ?>
    
    <main class="flex-1 overflow-y-auto p-4 sm:p-6 pb-24 md:pb-6">
        <div class="w-full">
            <div class="flex justify-between items-center mb-6">
                <div>
                    <h1 class="text-2xl font-bold text-slate-900">Tanlovlar</h1>
                    <p class="text-sm text-slate-500 mt-1">Yaratilgan tanlovlar ro'yxatini boshqarish</p>
                </div>
                <button onclick="openAddModal()" class="inline-flex items-center justify-center px-4 py-2 border border-transparent rounded-lg shadow-sm text-sm font-medium text-white bg-[#064e3b] hover:bg-green-900 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-green-900 transition-colors">
                    <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"></path></svg>
                    Yangi tanlov
                </button>
            </div>

            <?php if ($error): ?>
                <div class="mb-4 p-4 rounded-xl bg-red-50 text-red-600 text-sm"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>
            <?php if ($success): ?>
                <div class="mb-4 p-4 rounded-xl bg-green-50 text-green-600 text-sm"><?php echo htmlspecialchars($success); ?></div>
            <?php endif; ?>

            <div class="flex justify-between items-center mb-4">
                <input type="text" id="searchInput" placeholder="Jadvaldan qidirish..." class="block w-full max-w-sm px-4 py-2 border border-slate-300 rounded-xl text-slate-900 focus:outline-none focus:ring-2 focus:ring-green-900 focus:border-transparent transition-colors">
            </div>

            <div class="bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden">
                <div class="overflow-x-auto w-full">
                    <table class="min-w-full w-full divide-y divide-slate-200" id="contestsTable">
                        <thead class="bg-slate-50">
                            <tr>
                                <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-slate-500 uppercase tracking-wider cursor-pointer hover:bg-slate-100" onclick="sortTable(0)">№ <span class="text-[10px] ml-1">↕</span></th>
                                <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-slate-500 uppercase tracking-wider">Rasm</th>
                                <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-slate-500 uppercase tracking-wider cursor-pointer hover:bg-slate-100" onclick="sortTable(2)">Nomi <span class="text-[10px] ml-1">↕</span></th>
                                <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-slate-500 uppercase tracking-wider cursor-pointer hover:bg-slate-100" onclick="sortTable(3)">Tavsifi <span class="text-[10px] ml-1">↕</span></th>
                                <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-slate-500 uppercase tracking-wider cursor-pointer hover:bg-slate-100" onclick="sortTable(4)">Sanasi va Vaqti <span class="text-[10px] ml-1">↕</span></th>
                                <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-slate-500 uppercase tracking-wider">Narxi</th>
                                <th scope="col" class="px-6 py-3 text-center text-xs font-medium text-slate-500 uppercase tracking-wider">Qatnashuvchilar</th>
                                <th scope="col" class="px-6 py-3 text-right text-xs font-medium text-slate-500 uppercase tracking-wider">Amallar</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-slate-200">
                            <?php if (count($contests) > 0): ?>
                                <?php $i = 1; foreach ($contests as $row): ?>
                                    <tr class="hover:bg-slate-50 transition-colors">
                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-slate-500">
                                            <?php echo $i++; ?>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap">
                                            <?php if($row['image']): ?>
                                                <img src="../uploads/<?php echo htmlspecialchars($row['image']); ?>" alt="Img" class="w-12 h-12 rounded object-cover">
                                            <?php else: ?>
                                                <div class="w-12 h-12 rounded bg-slate-200 flex items-center justify-center text-slate-500">
                                                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"></path></svg>
                                                </div>
                                            <?php endif; ?>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap">
                                            <div class="text-sm font-semibold text-slate-900"><?php echo htmlspecialchars($row['name']); ?></div>
                                        </td>
                                        <td class="px-6 py-4">
                                            <div class="text-sm text-slate-500 line-clamp-1 max-w-xs"><?php echo htmlspecialchars($row['description']); ?></div>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap">
                                            <div class="text-sm font-medium text-slate-900">
                                                Bosh: <?php echo date('d.m.Y', strtotime($row['date'])) . ' ' . date('H:i', strtotime($row['start_time'])); ?><br>
                                                Tugash: <?php echo (!empty($row['end_date']) && !empty($row['end_time'])) ? date('d.m.Y', strtotime($row['end_date'])) . ' ' . date('H:i', strtotime($row['end_time'])) : 'Noma\'lum'; ?>
                                            </div>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap">
                                            <div class="text-sm font-bold <?php echo $row['price'] > 0 ? 'text-green-600' : 'text-slate-500'; ?>">
                                                <?php echo $row['price'] > 0 ? number_format($row['price'], 0, '', ' ') . " so'm" : "Bepul"; ?>
                                            </div>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap text-center">
                                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-blue-100 text-blue-800">
                                                <?php echo $row['participants_count']; ?> nafar
                                            </span>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                                            <button onclick="openEditModal(<?php echo htmlspecialchars(json_encode($row), ENT_QUOTES, 'UTF-8'); ?>)" class="text-indigo-600 hover:text-indigo-900 bg-indigo-50 hover:bg-indigo-100 p-2 rounded-lg transition-colors mr-2">
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path></svg>
                                            </button>
                                            <button onclick="deleteContest(<?php echo $row['id']; ?>)" class="text-red-600 hover:text-red-900 bg-red-50 hover:bg-red-100 p-2 rounded-lg transition-colors">
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                                            </button>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="7" class="px-6 py-10 text-center text-slate-500">
                                        Hali hech qanday tanlov yaratilmagan.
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

<!-- Modal (Add/Edit) -->
<div id="contestModal" class="fixed inset-0 z-50 hidden overflow-y-auto" aria-labelledby="modal-title" role="dialog" aria-modal="true">
    <div class="flex items-end justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
        <div class="fixed inset-0 bg-slate-900 bg-opacity-75 transition-opacity" aria-hidden="true" onclick="closeModal()"></div>
        <span class="hidden sm:inline-block sm:align-middle sm:h-screen" aria-hidden="true">&#8203;</span>
        <div class="inline-block align-bottom bg-white rounded-2xl text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-lg sm:w-full">
            <form method="POST" action="contests.php" enctype="multipart/form-data">
                <input type="hidden" name="action" id="modalAction" value="add">
                <input type="hidden" name="id" id="modalId" value="">
                
                <div class="bg-white px-4 pt-5 pb-4 sm:p-6 sm:pb-4">
                    <h3 class="text-lg leading-6 font-medium text-slate-900 mb-5" id="modalTitle">Yangi tanlov yaratish</h3>
                    
                    <div class="space-y-4">
                        <div>
                            <label for="image" class="block text-sm font-medium text-slate-700 mb-1">Rasm yuklash</label>
                            <input type="file" name="image" id="image" accept="image/*" class="block w-full px-3 py-2 border border-slate-300 rounded-xl text-slate-900 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                        </div>
                        <div>
                            <label for="name" class="block text-sm font-medium text-slate-700 mb-1">Tanlov nomi</label>
                            <input type="text" name="name" id="name" required class="block w-full px-3 py-2 border border-slate-300 rounded-xl text-slate-900 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                        </div>
                        <div>
                            <label for="description" class="block text-sm font-medium text-slate-700 mb-1">Tavsifi</label>
                            <textarea name="description" id="description" rows="3" class="block w-full px-3 py-2 border border-slate-300 rounded-xl text-slate-900 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent"></textarea>
                        </div>
                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <label for="date" class="block text-sm font-medium text-slate-700 mb-1">Boshlanish sanasi</label>
                                <input type="date" name="date" id="date" required class="block w-full px-3 py-2 border border-slate-300 rounded-xl text-slate-900 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                            </div>
                            <div>
                                <label for="start_time" class="block text-sm font-medium text-slate-700 mb-1">Boshlanish vaqti</label>
                                <input type="time" name="start_time" id="start_time" required class="block w-full px-3 py-2 border border-slate-300 rounded-xl text-slate-900 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                            </div>
                        </div>
                                                <div class="mb-4">
                            <label for="price" class="block text-sm font-medium text-slate-700 mb-1">Narxi (so'mda, bepul bo'lsa 0 qoldiring) *</label>
                            <input type="text" name="price" id="price" required class="block w-full px-3 py-2 border border-slate-300 rounded-xl text-slate-900 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent" oninput="formatPrice(this)">
                        </div>
                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <label for="end_date" class="block text-sm font-medium text-slate-700 mb-1">Tugash sanasi</label>
                                <input type="date" name="end_date" id="end_date" required class="block w-full px-3 py-2 border border-slate-300 rounded-xl text-slate-900 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                            </div>
                            <div>
                                <label for="end_time" class="block text-sm font-medium text-slate-700 mb-1">Tugash vaqti</label>
                                <input type="time" name="end_time" id="end_time" required class="block w-full px-3 py-2 border border-slate-300 rounded-xl text-slate-900 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                            </div>
                        </div>
                    </div>
                </div>
                <div class="bg-slate-50 px-4 py-3 sm:px-6 sm:flex sm:flex-row-reverse border-t border-slate-200">
                    <button type="submit" class="w-full inline-flex justify-center rounded-xl border border-transparent shadow-sm px-4 py-2 bg-[#064e3b] text-base font-medium text-white hover:bg-green-900 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-green-900 sm:ml-3 sm:w-auto sm:text-sm transition-colors">
                        Saqlash
                    </button>
                    <button type="button" onclick="closeModal()" class="mt-3 w-full inline-flex justify-center rounded-xl border border-slate-300 shadow-sm px-4 py-2 bg-white text-base font-medium text-slate-700 hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-green-900 sm:mt-0 sm:ml-3 sm:w-auto sm:text-sm transition-colors">
                        Bekor qilish
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Hidden Delete Form -->
<form id="deleteForm" method="POST" action="contests.php" class="hidden">
    <input type="hidden" name="action" value="delete">
    <input type="hidden" name="id" id="deleteId" value="">
</form>

<script>
    const modal = document.getElementById('contestModal');
    
    function formatPrice(input) {
            let val = input.value.replace(/[^0-9]/g, '');
            if(val === '') {
                input.value = '0';
                return;
            }
            input.value = parseInt(val).toLocaleString('ru-RU').replace(/,/g, ' ');
        }

        function openAddModal() {
        document.getElementById('modalTitle').textContent = "Yangi tanlov yaratish";
        document.getElementById('modalAction').value = "add";
        document.getElementById('modalId').value = "";
        document.getElementById('name').value = "";
        document.getElementById('description').value = "";
        document.getElementById('date').value = "";
        document.getElementById('start_time').value = "";
        document.getElementById('end_date').value = "";
        document.getElementById('end_time').value = "";
        document.getElementById('price').value = "0";
        modal.classList.remove('hidden');
    }
    
    function openEditModal(data) {
        document.getElementById('modalTitle').innerText = 'Tanlovni tahrirlash';
        document.getElementById('modalAction').value = 'edit';
        document.getElementById('modalId').value = data.id;
        document.getElementById('name').value = data.name;
        document.getElementById('description').value = data.description;
        document.getElementById('date').value = data.date;
        document.getElementById('start_time').value = data.start_time;
        document.getElementById('end_date').value = data.end_date;
        document.getElementById('end_time').value = data.end_time;
        modal.classList.remove('hidden');
    }
    
    function closeModal() {
        modal.classList.add('hidden');
    }

    function deleteContest(id) {
        Swal.fire({
            title: 'Haqiqatan ham o\'chirmoqchimisiz?',
            text: "Bu tanlovni va unga tegishli testlarni qaytarib bo'lmaydi!",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#ef4444',
            cancelButtonColor: '#94a3b8',
            confirmButtonText: 'Ha, o\'chirish!',
            cancelButtonText: 'Bekor qilish',
            scrollbarPadding: false,
            customClass: {
                popup: 'rounded-2xl'
            }
        }).then((result) => {
            if (result.isConfirmed) {
                document.getElementById('deleteId').value = id;
                document.getElementById('deleteForm').submit();
            }
        })
    }

    // Search filter logic
    const searchInput = document.getElementById('searchInput');
    searchInput.addEventListener('blur', function() {
        let filter = this.value.toLowerCase();
        let rows = document.querySelectorAll('#contestsTable tbody tr');
        rows.forEach(row => {
            if (row.children.length > 1) { // Skip empty placeholder row
                let text = row.innerText.toLowerCase();
                if (text.includes(filter)) {
                    row.style.display = '';
                } else {
                    row.style.display = 'none';
                }
            }
        });
    });
    // Trigger search when pressing Enter as well
    searchInput.addEventListener('keyup', function(e) {
        if (e.key === 'Enter') {
            this.blur();
        }
    });

    // Table Sorting Logic
    function sortTable(n) {
        let table = document.getElementById("contestsTable");
        let rows, switching, i, x, y, shouldSwitch, dir, switchcount = 0;
        switching = true;
        dir = "asc"; 
        while (switching) {
            switching = false;
            rows = table.rows;
            for (i = 1; i < (rows.length - 1); i++) {
                shouldSwitch = false;
                x = rows[i].getElementsByTagName("TD")[n];
                y = rows[i + 1].getElementsByTagName("TD")[n];
                
                // If checking the numbering column, parse as float
                let cmpX = x.innerText.toLowerCase();
                let cmpY = y.innerText.toLowerCase();
                if (n === 0) {
                    cmpX = parseFloat(cmpX) || 0;
                    cmpY = parseFloat(cmpY) || 0;
                }

                if (dir == "asc") {
                    if (cmpX > cmpY) {
                        shouldSwitch = true;
                        break;
                    }
                } else if (dir == "desc") {
                    if (cmpX < cmpY) {
                        shouldSwitch = true;
                        break;
                    }
                }
            }
            if (shouldSwitch) {
                rows[i].parentNode.insertBefore(rows[i + 1], rows[i]);
                switching = true;
                switchcount++;      
            } else {
                if (switchcount == 0 && dir == "asc") {
                    dir = "desc";
                    switching = true;
                }
            }
        }
    }
</script>

<?php include '../includes/footer.php'; ?>
