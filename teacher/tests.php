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
            $contest_id = (int)$_POST['contest_id'];
            $questions_count = (int)$_POST['questions_count'];
            $time_per_question = (int)$_POST['time_per_question'];
            $attempts = (int)$_POST['attempts'];

            if (empty($name) || !$contest_id || !$time_per_question || !$attempts) {
                $_SESSION['flash_error'] = "Barcha majburiy maydonlarni to'ldiring!";
            } else {
                // Ensure contest belongs to this teacher
                $check_contest = $db->get_data_by_table('contests', ['id' => $contest_id, 'teacher_id' => $teacher_id]);
                if ($check_contest) {
                    $category_id = (int)($_POST['category_id'] ?? 0);
                    if (!$category_id) {
                        $_SESSION['flash_error'] = "Toifani tanlang!";
                    } else {
                        $insert_id = $db->insert('tests', [
                            'name' => $name,
                            'contest_id' => $contest_id,
                            'category_id' => $category_id,
                            'questions_count' => $questions_count,
                            'time_per_question' => $time_per_question,
                            'attempts' => $attempts,
                            'status' => 'active',
                            'teacher_id' => $teacher_id
                        ]);
                        if ($insert_id) {
                            // Generate random questions from bank
                            $limit = $questions_count;
                            $random_qs = $db->query("SELECT id FROM questions WHERE category_id = $category_id ORDER BY RAND() LIMIT $limit");
                            $added = 0;
                            if ($random_qs) {
                                while($rq = mysqli_fetch_assoc($random_qs)) {
                                    $db->insert('test_questions', ['test_id' => $insert_id, 'question_id' => $rq['id']]);
                                    $added++;
                                }
                            }
                            $_SESSION['flash_success'] = "Test muvaffaqiyatli qo'shildi va $added ta savol biriktirildi!";
                        } else {
                            $_SESSION['flash_error'] = "Xatolik yuz berdi!";
                        }
                    }
                } else {
                    $_SESSION['flash_error'] = "Noto'g'ri tanlov tanlandi!";
                }
            }
        } elseif ($_POST['action'] === 'edit') {
            $id = (int)$_POST['id'];
            $name = trim($_POST['name'] ?? '');
            $contest_id = (int)$_POST['contest_id'];
            $questions_count = (int)$_POST['questions_count'];
            $time_per_question = (int)$_POST['time_per_question'];
            $attempts = (int)$_POST['attempts'];

            if (empty($name) || !$contest_id || !$time_per_question || !$attempts) {
                $_SESSION['flash_error'] = "Barcha majburiy maydonlarni to'ldiring!";
            } else {
                $check = $db->get_data_by_table('tests', ['id' => $id, 'teacher_id' => $teacher_id]);
                $check_contest = $db->get_data_by_table('contests', ['id' => $contest_id, 'teacher_id' => $teacher_id]);
                if ($check && $check_contest) {
                    $category_id = (int)($_POST['category_id'] ?? 0);
                    $update = $db->update('tests', [
                        'name' => $name,
                        'contest_id' => $contest_id,
                        'category_id' => $category_id,
                        'questions_count' => $questions_count,
                        'time_per_question' => $time_per_question,
                        'attempts' => $attempts
                    ], "id=$id");
                    if ($update) {
                        // O'zgarishdan so'ng eski savollarni o'chirish va qayta generatsiya qilish
                        $db->delete('test_questions', "test_id=$id");
                        
                        $random_qs = $db->query("SELECT id FROM questions WHERE category_id = $category_id ORDER BY RAND() LIMIT $questions_count");
                        $added = 0;
                        if ($random_qs) {
                            while($rq = mysqli_fetch_assoc($random_qs)) {
                                $db->insert('test_questions', ['test_id' => $id, 'question_id' => $rq['id']]);
                                $added++;
                            }
                        }
                        $_SESSION['flash_success'] = "Test muvaffaqiyatli yangilandi va $added ta yangi tasodifiy savol biriktirildi!";
                    }
                    else $_SESSION['flash_error'] = "Xatolik yuz berdi!";
                }
            }
        } elseif ($_POST['action'] === 'toggle_status') {
            $id = (int)$_POST['id'];
            $check = $db->get_data_by_table('tests', ['id' => $id, 'teacher_id' => $teacher_id]);
            if ($check) {
                $new_status = $check['status'] === 'active' ? 'blocked' : 'active';
                $update = $db->update('tests', ['status' => $new_status], "id=$id");
                if ($update) $_SESSION['flash_success'] = "Test holati o'zgartirildi!";
            }
        } elseif ($_POST['action'] === 'delete') {
            $id = (int)$_POST['id'];
            $check = $db->get_data_by_table('tests', ['id' => $id, 'teacher_id' => $teacher_id]);
            if ($check) {
                $delete = $db->delete('tests', "id=$id");
                if ($delete) $_SESSION['flash_success'] = "Test o'chirildi!";
                else $_SESSION['flash_error'] = "Xatolik yuz berdi!";
            }
        }
    }
    header("Location: tests.php");
    exit;
}

$error = $_SESSION['flash_error'] ?? '';
$success = $_SESSION['flash_success'] ?? '';
unset($_SESSION['flash_error'], $_SESSION['flash_success']);

// Fetch tests with contest name using JOIN
$query = "SELECT t.*, c.name as contest_name FROM tests t LEFT JOIN contests c ON t.contest_id = c.id WHERE t.teacher_id = $teacher_id ORDER BY t.id DESC";
$result = $db->query($query);
$tests = [];
if($result) {
    while($row = mysqli_fetch_assoc($result)) {
        $tests[] = $row;
    }
}

// Fetch contests for the dropdown
$contests = $db->get_data_by_table_all('contests', "WHERE teacher_id=$teacher_id ORDER BY name ASC");

include '../includes/header.php';
include '../includes/sidebar.php';
?>

<!-- Add SweetAlert2, jQuery, and Select2 -->
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<style>
/* Select2 Tailwind styling fix */
.select2-container .select2-selection--single {
    height: 42px !important;
    border-radius: 0.75rem !important;
    border-color: #cbd5e1 !important;
    display: flex;
    align-items: center;
}
.select2-container--default .select2-selection--single .select2-selection__arrow {
    height: 40px !important;
}
</style>

<div class="flex-1 flex flex-col min-w-0 bg-slate-50">
    <?php include '../includes/navbar.php'; ?>
    
    <main class="flex-1 overflow-y-auto p-4 sm:p-6 pb-24 md:pb-6">
        <div class="w-full">
            <div class="flex justify-between items-center mb-6">
                <div>
                    <h1 class="text-2xl font-bold text-slate-900">Testlar</h1>
                    <p class="text-sm text-slate-500 mt-1">Tanlovlar uchun testlarni boshqarish</p>
                </div>
                <button onclick="openAddModal()" class="inline-flex items-center justify-center px-4 py-2 border border-transparent rounded-lg shadow-sm text-sm font-medium text-white bg-[#064e3b] hover:bg-green-900 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-green-900 transition-colors">
                    <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"></path></svg>
                    Yangi test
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
                    <table class="min-w-full w-full divide-y divide-slate-200" id="testsTable">
                        <thead class="bg-slate-50">
                            <tr>
                                <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-slate-500 uppercase tracking-wider cursor-pointer hover:bg-slate-100" onclick="sortTable(0)">№ <span class="text-[10px] ml-1">↕</span></th>
                                <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-slate-500 uppercase tracking-wider cursor-pointer hover:bg-slate-100" onclick="sortTable(1)">Test Nomi <span class="text-[10px] ml-1">↕</span></th>
                                <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-slate-500 uppercase tracking-wider cursor-pointer hover:bg-slate-100" onclick="sortTable(2)">Tanlov <span class="text-[10px] ml-1">↕</span></th>
                                <th scope="col" class="px-6 py-3 text-center text-xs font-medium text-slate-500 uppercase tracking-wider">Tafsilotlar</th>
                                <th scope="col" class="px-6 py-3 text-center text-xs font-medium text-slate-500 uppercase tracking-wider">Holati</th>
                                <th scope="col" class="px-6 py-3 text-right text-xs font-medium text-slate-500 uppercase tracking-wider">Amallar</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-slate-200">
                            <?php if (count($tests) > 0): ?>
                                <?php $i = 1; foreach ($tests as $row): ?>
                                    <tr class="hover:bg-slate-50 transition-colors">
                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-slate-500">
                                            <?php echo $i++; ?>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap">
                                            <div class="text-sm font-semibold text-slate-900"><?php echo htmlspecialchars($row['name']); ?></div>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap">
                                            <div class="text-sm text-slate-600"><?php echo htmlspecialchars($row['contest_name']); ?></div>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap text-center">
                                            <div class="text-xs text-slate-500 flex flex-row space-x-2 justify-center items-center">
                                                <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-slate-100 text-slate-800">
                                                    <?php echo $row['questions_count']; ?> ta savol
                                                </span>
                                                <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-slate-100 text-slate-800">
                                                    <?php echo $row['time_per_question']; ?> soniya
                                                </span>
                                                <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-slate-100 text-slate-800">
                                                    <?php echo $row['attempts']; ?> ta urinish
                                                </span>
                                            </div>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap text-center">
                                            <?php if ($row['status'] === 'active'): ?>
                                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-green-100 text-green-800">
                                                    Faol
                                                </span>
                                            <?php else: ?>
                                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-red-100 text-red-800">
                                                    Bloklangan
                                                </span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium flex items-center justify-end">
                                            
                                            <!-- Savollar -->
                                            <a href="test_questions.php?test_id=<?php echo $row['id']; ?>" class="inline-flex items-center gap-1.5 bg-purple-50 hover:bg-purple-100 text-purple-600 text-xs font-medium px-3 py-2 rounded-lg transition-colors mr-2">
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8.228 9c.549-1.165 2.03-2 3.772-2 2.21 0 4 1.343 4 3 0 1.4-1.278 2.575-3.006 2.907-.542.104-.994.54-.994 1.093m0 3h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                                                Savollar
                                            </a>

                                            <!-- Toggle Status -->
                                            <form method="POST" action="tests.php" class="inline-block mr-2">
                                                <input type="hidden" name="action" value="toggle_status">
                                                <input type="hidden" name="id" value="<?php echo $row['id']; ?>">
                                                <button type="submit" title="<?php echo $row['status'] === 'active' ? 'Bloklash' : 'Ochish'; ?>" class="<?php echo $row['status'] === 'active' ? 'text-orange-600 hover:text-orange-900 bg-orange-50 hover:bg-orange-100' : 'text-green-600 hover:text-green-900 bg-green-50 hover:bg-green-100'; ?> p-2 rounded-lg transition-colors">
                                                    <?php if ($row['status'] === 'active'): ?>
                                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"></path></svg>
                                                    <?php else: ?>
                                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 11V7a4 4 0 118 0m-4 8v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2z"></path></svg>
                                                    <?php endif; ?>
                                                </button>
                                            </form>

                                            <!-- Edit -->
                                            <button onclick="openEditModal(<?php echo htmlspecialchars(json_encode($row)); ?>)" class="text-indigo-600 hover:text-indigo-900 bg-indigo-50 hover:bg-indigo-100 p-2 rounded-lg transition-colors mr-2">
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path></svg>
                                            </button>

                                            <!-- Delete -->
                                            <button onclick="deleteTest(<?php echo $row['id']; ?>)" class="text-red-600 hover:text-red-900 bg-red-50 hover:bg-red-100 p-2 rounded-lg transition-colors">
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                                            </button>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="6" class="px-6 py-10 text-center text-slate-500">
                                        Hali hech qanday test yaratilmagan.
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
<div id="testModal" class="fixed inset-0 z-50 hidden overflow-y-auto" aria-labelledby="modal-title" role="dialog" aria-modal="true">
    <div class="flex items-end justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
        <div class="fixed inset-0 bg-slate-900 bg-opacity-75 transition-opacity" aria-hidden="true" onclick="closeModal()"></div>
        <span class="hidden sm:inline-block sm:align-middle sm:h-screen" aria-hidden="true">&#8203;</span>
        <div class="inline-block align-bottom bg-white rounded-2xl text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-lg sm:w-full">
            <form method="POST" action="tests.php">
                <input type="hidden" name="action" id="modalAction" value="add">
                <input type="hidden" name="id" id="modalId" value="">
                
                <div class="bg-white px-4 pt-5 pb-4 sm:p-6 sm:pb-4">
                    <h3 class="text-lg leading-6 font-medium text-slate-900 mb-5" id="modalTitle">Yangi test yaratish</h3>
                    
                    <div class="space-y-4">
                        <div>
                            <label for="category_id" class="block text-sm font-medium text-slate-700 mb-1">Test toifasi (Masalan: 1-2 sinflar)</label>
                            <select name="category_id" id="category_id" required class="block w-full px-3 py-2 border border-slate-300 rounded-xl text-slate-900 focus:outline-none focus:ring-2 focus:ring-green-900 transition-colors mb-4">
                                <option value="" disabled selected>Toifani tanlang...</option>
                                <?php
                                $cats = $db->get_data_by_table_all("question_categories", "ORDER BY id ASC");
                                foreach($cats as $c) {
                                    echo "<option value=\"".$c['id']."\">".htmlspecialchars($c['name'])."</option>";
                                }
                                ?>
                            </select>
                        </div>
                        <div>
                            <label for="contest_id" class="block text-sm font-medium text-slate-700 mb-1">Tanlovni tanlang</label>
                            <select name="contest_id" id="contest_id" required class="block w-full select2-dropdown">
                                <option value="" disabled selected>Tanlovni qidiring yoki tanlang...</option>
                                <?php foreach ($contests as $c): ?>
                                    <option value="<?php echo $c['id']; ?>"><?php echo htmlspecialchars($c['name']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div>
                            <label for="name" class="block text-sm font-medium text-slate-700 mb-1">Test nomi</label>
                            <input type="text" name="name" id="name" placeholder="Masalan: Yakuniy imtihon testi" required class="block w-full px-3 py-2 border border-slate-300 rounded-xl text-slate-900 focus:outline-none focus:ring-2 focus:ring-green-900 focus:border-transparent transition-colors">
                        </div>
                        <div>
                            <label for="questions_count" class="block text-sm font-medium text-slate-700 mb-1">Savollar soni</label>
                            <input type="number" name="questions_count" id="questions_count" min="1" placeholder="Savollar miqdorini kiriting" required class="block w-full px-3 py-2 border border-slate-300 rounded-xl text-slate-900 focus:outline-none focus:ring-2 focus:ring-green-900 focus:border-transparent transition-colors">
                        </div>
                        <div>
                            <label for="time_per_question" class="block text-sm font-medium text-slate-700 mb-1">Har bir savol uchun vaqt (soniya)</label>
                            <input type="number" name="time_per_question" id="time_per_question" min="1" placeholder="Test uchun ajratilgan vaqt" required class="block w-full px-3 py-2 border border-slate-300 rounded-xl text-slate-900 focus:outline-none focus:ring-2 focus:ring-green-900 focus:border-transparent transition-colors">
                        </div>
                        <div>
                            <label for="attempts" class="block text-sm font-medium text-slate-700 mb-1">Urinishlar soni</label>
                            <input type="number" name="attempts" id="attempts" min="1" placeholder="Ruxsat etilgan urinishlar soni" required class="block w-full px-3 py-2 border border-slate-300 rounded-xl text-slate-900 focus:outline-none focus:ring-2 focus:ring-green-900 focus:border-transparent transition-colors">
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
<form id="deleteForm" method="POST" action="tests.php" class="hidden">
    <input type="hidden" name="action" value="delete">
    <input type="hidden" name="id" id="deleteId" value="">
</form>

<script>
    $(document).ready(function() {
        $('#contest_id').select2({
            placeholder: "Tanlovni qidiring yoki tanlang...",
            allowClear: true,
            width: '100%',
            dropdownParent: $('#testModal') // Important for Select2 inside Modals
        });
    });

    const modal = document.getElementById('testModal');
    
    function openAddModal() {
        document.getElementById('modalTitle').textContent = "Yangi test yaratish";
        document.getElementById('modalAction').value = "add";
        document.getElementById('modalId').value = "";
        document.getElementById('category_id').value = "";
        $('#contest_id').val("").trigger('change');
        document.getElementById('name').value = "";
        document.getElementById('questions_count').value = "";
        document.getElementById('time_per_question').value = "";
        document.getElementById('attempts').value = "1";
        modal.classList.remove('hidden');
    }
    
    function openEditModal(data) {
        document.getElementById('modalTitle').textContent = "Testni tahrirlash";
        document.getElementById('modalAction').value = "edit";
        document.getElementById('modalId').value = data.id;
        document.getElementById('category_id').value = data.category_id || "";
        $('#contest_id').val(data.contest_id).trigger('change');
        document.getElementById('name').value = data.name;
        document.getElementById('questions_count').value = data.questions_count;
        document.getElementById('time_per_question').value = data.time_per_question;
        document.getElementById('attempts').value = data.attempts;
        modal.classList.remove('hidden');
    }
    
    function closeModal() {
        modal.classList.add('hidden');
    }

    function deleteTest(id) {
        Swal.fire({
            title: 'Haqiqatan ham o\'chirmoqchimisiz?',
            text: "Bu testni va undagi savollarni qaytarib bo'lmaydi!",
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
        let rows = document.querySelectorAll('#testsTable tbody tr');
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
        let table = document.getElementById("testsTable");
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
