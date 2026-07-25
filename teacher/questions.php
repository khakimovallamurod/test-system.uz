<?php
require_once '../config.php';
require_once '../includes/auth.php';
check_role_access('teacher');

$teacher_id = $_SESSION['user_id'];
$category_id = (int)($_GET['category_id'] ?? 0);

// Check if category exists
$test = $db->get_data_by_table('question_categories', ['id' => $category_id]);
if (!$test) {
    $_SESSION['flash_error'] = 'Toifa topilmadi yoki sizga tegishli emas!';
    header("Location: question_categories.php");
    exit;
}

$questions = $db->get_data_by_table_all('questions', "WHERE category_id = $category_id ORDER BY id ASC");

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'import_csv') {
    if (isset($_FILES['csv_file']) && $_FILES['csv_file']['error'] === UPLOAD_ERR_OK) {
        $file_tmp = $_FILES['csv_file']['tmp_name'];
        $file_name = $_FILES['csv_file']['name'];
        $ext = pathinfo($file_name, PATHINFO_EXTENSION);
        
        if (strtolower($ext) !== 'csv') {
            $_SESSION['flash_error'] = "Faqat .csv formatidagi fayllarni yuklang!";
        } else {
            $handle = fopen($file_tmp, "r");
            if ($handle !== FALSE) {
                // Read header row
                fgetcsv($handle, 1000, ",");
                
                $imported = 0;
                while (($data = fgetcsv($handle, 1000, ",")) !== FALSE) {
                    if (count($data) >= 6) {
                        $q_text = trim($data[0]);
                        $optA = trim($data[1]);
                        $optB = trim($data[2]);
                        $optC = trim($data[3]);
                        $optD = trim($data[4]);
                        $correct_letter = strtoupper(trim($data[5])); // A, B, C, D
                        
                        if ($q_text !== "" && $optA !== "" && $optB !== "") {
                            // Insert Question
                            $q_id = $db->insert('questions', [
                                'category_id' => $category_id,
                                'question_text' => $q_text
                            ]);
                            if ($q_id) {
                                
                                // Insert Options
                                $options_to_insert = [];
                                if($optA !== '') $options_to_insert[] = ['text' => $optA, 'is_correct' => ($correct_letter === 'A' ? 1 : 0)];
                                if($optB !== '') $options_to_insert[] = ['text' => $optB, 'is_correct' => ($correct_letter === 'B' ? 1 : 0)];
                                if($optC !== '') $options_to_insert[] = ['text' => $optC, 'is_correct' => ($correct_letter === 'C' ? 1 : 0)];
                                if($optD !== '') $options_to_insert[] = ['text' => $optD, 'is_correct' => ($correct_letter === 'D' ? 1 : 0)];
                                
                                foreach ($options_to_insert as $opt) {
                                    $db->insert('options', [
                                        'question_id' => $q_id,
                                        'option_text' => $opt['text'],
                                        'is_correct' => $opt['is_correct']
                                    ]);
                                }
                                $imported++;
                            }
                        }
                    }
                }
                fclose($handle);
                if ($imported > 0) {
                    $_SESSION['flash_success'] = "$imported ta savol muvaffaqiyatli import qilindi!";
                } else {
                    $_SESSION['flash_error'] = "Fayldan birorta ham savol o'qilmadi. Namunani tekshiring.";
                }
            } else {
                $_SESSION['flash_error'] = "Faylni o'qishda xatolik yuz berdi.";
            }
        }
    } else {
        $_SESSION['flash_error'] = "Fayl yuklashda xatolik!";
    }
    header("Location: questions.php?category_id=$category_id");
    exit;
}

// Handle delete POST
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete') {
    $q_id = (int)$_POST['id'];
    // Verify question belongs to this test
    $check_q = $db->get_data_by_table('questions', ['id' => $q_id, 'category_id' => $category_id]);
    if ($check_q) {
        if ($db->delete('questions', "id=$q_id")) {
            $_SESSION['flash_success'] = "Savol muvaffaqiyatli o'chirildi!";
        } else {
            $_SESSION['flash_error'] = "O'chirishda xatolik yuz berdi!";
        }
    }
    header("Location: questions.php?category_id=$category_id");
    exit;
}

$error = $_SESSION['flash_error'] ?? '';
$success = $_SESSION['flash_success'] ?? '';
unset($_SESSION['flash_error'], $_SESSION['flash_success']);

include '../includes/header.php';
include '../includes/sidebar.php';
?>

<div class="flex-1 flex flex-col h-screen overflow-hidden bg-slate-50">
    <!-- Navbar -->
    <header class="h-16 bg-white border-b border-slate-200 flex items-center justify-between px-6 z-10 flex-shrink-0">
        <h2 class="text-xl font-bold text-slate-800 flex items-center gap-2">
            <i class="fas fa-question-circle text-[#064e3b]"></i> 
            Savollar: <?php echo htmlspecialchars($test['name']); ?>
        </h2>
        <div class="flex items-center gap-4">
            <span class="text-sm font-medium text-slate-600 bg-slate-100 px-3 py-1 rounded-full">
                Toifa ID: <?php echo $category_id; ?>
            </span>
        </div>
    </header>

    <!-- Main Content -->
    <main class="flex-1 overflow-y-auto p-4 sm:p-6 pb-24 md:pb-6">
        <div class="w-full">
            <?php if ($error): ?>
                <div class="mb-4 p-4 rounded-xl bg-red-50 border border-red-100 text-red-600 text-sm flex items-center gap-2">
                    <i class="fas fa-exclamation-circle"></i> <?php echo htmlspecialchars($error); ?>
                </div>
            <?php endif; ?>
            <?php if ($success): ?>
                <div class="mb-4 p-4 rounded-xl bg-green-50 border border-green-100 text-green-600 text-sm flex items-center gap-2">
                    <i class="fas fa-check-circle"></i> <?php echo htmlspecialchars($success); ?>
                </div>
            <?php endif; ?>

            <div class="flex items-center gap-3 mb-6 flex-wrap">
                <a href="question_categories.php" class="w-10 h-10 bg-white border border-slate-200 rounded-xl flex items-center justify-center hover:bg-slate-50 transition shadow-sm text-slate-600">
                    <i class="fas fa-arrow-left"></i>
                </a>
                <div class="flex-1 min-w-0">
                    <h2 class="text-xl font-bold text-slate-800 truncate"><?php echo htmlspecialchars($test['name']); ?></h2>
                    <p class="text-sm text-slate-500 mt-1"><i class="fas fa-layer-group"></i> <?php echo count($questions); ?> ta savol kiritilgan</p>
                </div>
                <div class="flex gap-2">
                                        <button onclick="openImportModal()" class="inline-flex items-center gap-2 bg-blue-600 hover:bg-blue-700 text-white text-sm font-medium px-4 py-2.5 rounded-xl transition shadow-sm">
                        <i class="fas fa-file-excel"></i> Exceldan yuklash
                    </button>
                    <a href="question_create.php?category_id=<?php echo $category_id; ?>" class="inline-flex items-center gap-2 bg-[#064e3b] hover:bg-green-900 text-white text-sm font-medium px-4 py-2.5 rounded-xl transition shadow-sm">
                        <i class="fas fa-plus"></i> Yangi savol qo'shish
                    </a>
                </div>
            </div>

            <?php if (empty($questions)): ?>
            <div class="bg-white rounded-3xl shadow-sm border border-slate-200 text-center py-20 px-4">
                <div class="w-20 h-20 bg-slate-50 rounded-full flex items-center justify-center mx-auto mb-5">
                    <i class="fas fa-question text-slate-400 text-3xl"></i>
                </div>
                <h3 class="text-lg font-bold text-slate-800 mb-2">Savollar mavjud emas</h3>
                <p class="text-slate-500 mb-6 max-w-md mx-auto">Ushbu test uchun hali hech qanday savol kiritilmagan. Dastlabki savolni qo'shish uchun quyidagi tugmani bosing.</p>
                <a href="question_create.php?category_id=<?php echo $category_id; ?>" class="inline-flex items-center gap-2 bg-[#064e3b] text-white text-sm font-medium px-6 py-3 rounded-xl hover:bg-green-900 transition shadow-sm">
                    <i class="fas fa-plus"></i> Birinchi savolni qo'shing
                </a>
            </div>
            <?php else: ?>
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-4 sm:gap-6">
                <?php foreach ($questions as $qi => $q):
                    $options = $db->get_data_by_table_all('options', "WHERE question_id = {$q['id']} ORDER BY id ASC");
                ?>
                <div class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden hover:border-green-300 transition-colors flex flex-col">
                    <div class="p-3 sm:p-4 flex items-start gap-2 sm:gap-3 flex-1">
                        <div class="w-7 h-7 bg-green-100 rounded-lg flex items-center justify-center flex-shrink-0 text-[#064e3b] text-xs font-bold mt-0.5">
                            <?php echo $qi + 1; ?>
                        </div>
                        <div class="flex-1 min-w-0">
                            <p class="font-medium text-slate-800 text-base leading-relaxed break-words"><?php echo nl2br(htmlspecialchars($q['question_text'])); ?></p>

                            <?php if (!empty($options)): ?>
                            <div class="mt-2.5 grid sm:grid-cols-2 gap-2">
                                <?php foreach ($options as $oi => $o): ?>
                                <div class="flex items-center gap-2 text-sm <?php echo $o['is_correct'] ? 'text-green-800 bg-green-50 border-green-200' : 'text-slate-600 bg-slate-50 border-slate-100' ?> px-3 py-1.5 sm:py-2 rounded-lg border">
                                    <span class="w-5 h-5 rounded-md flex items-center justify-center flex-shrink-0 text-[10px] font-bold <?php echo $o['is_correct'] ? 'bg-green-500 text-white' : 'bg-slate-200 text-slate-600' ?>">
                                        <?php echo chr(65 + $oi); ?>
                                    </span>
                                    <span class="flex-1 truncate text-xs" title="<?php echo htmlspecialchars($o['option_text']); ?>"><?php echo htmlspecialchars($o['option_text']); ?></span>
                                    <?php if ($o['is_correct']): ?>
                                    <i class="fas fa-check-circle text-green-500 text-sm flex-shrink-0"></i>
                                    <?php endif; ?>
                                </div>
                                <?php endforeach; ?>
                            </div>
                            <?php else: ?>
                            <p class="mt-3 text-sm text-amber-600 flex items-center gap-2 bg-amber-50 px-4 py-2 rounded-lg inline-flex border border-amber-100">
                                <i class="fas fa-exclamation-triangle"></i> Javob variantlari qo'shilmagan
                            </p>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div class="px-3 py-2 sm:px-4 sm:py-2.5 bg-slate-50 border-t border-slate-100 flex items-center justify-end gap-2 flex-shrink-0">
                        <a href="question_edit.php?id=<?php echo $q['id']; ?>&category_id=<?php echo $category_id; ?>" class="w-8 h-8 sm:w-9 sm:h-9 bg-blue-50 hover:bg-blue-100 text-blue-600 rounded-lg flex items-center justify-center transition border border-blue-100" title="Tahrirlash">
                            <i class="fas fa-pen text-xs"></i>
                        </a>
                        <button type="button" onclick="confirmDelete(<?php echo $q['id']; ?>)" class="w-8 h-8 sm:w-9 sm:h-9 bg-red-50 hover:bg-red-100 text-red-600 rounded-lg flex items-center justify-center transition border border-red-100" title="O'chirish">
                            <i class="fas fa-trash-alt text-xs"></i>
                        </button>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </div>
    </main>
</div>

<!-- Delete Form -->
<form id="deleteForm" method="POST" class="hidden">
    <input type="hidden" name="action" value="delete">
    <input type="hidden" name="id" id="deleteId" value="">
</form>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
function confirmDelete(id) {
    Swal.fire({
        title: 'Ishonchingiz komilmi?',
        text: "Bu savol va uning variantlari butunlay o'chiriladi!",
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#ef4444',
        cancelButtonColor: '#94a3b8',
        confirmButtonText: 'Ha, o\'chirish!',
        cancelButtonText: 'Bekor qilish',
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
</script>

<!-- Import Modal -->
<div id="importModal" class="fixed inset-0 z-[100] hidden overflow-y-auto" aria-labelledby="modal-title" role="dialog" aria-modal="true">
    <div class="flex items-end justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
        <div class="fixed inset-0 bg-slate-900 bg-opacity-75 transition-opacity" aria-hidden="true" onclick="closeImportModal()"></div>
        <span class="hidden sm:inline-block sm:align-middle sm:h-screen" aria-hidden="true">&#8203;</span>
        <div class="inline-block align-bottom bg-white rounded-2xl text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-lg sm:w-full relative z-[101]">
            <form method="POST" action="questions.php?category_id=<?php echo $category_id; ?>" enctype="multipart/form-data">
                <input type="hidden" name="action" value="import_csv">
                
                <div class="bg-white px-4 pt-5 pb-4 sm:p-6 sm:pb-4">
                    <div class="flex items-center gap-3 mb-5">
                        <div class="w-10 h-10 rounded-full bg-blue-100 flex items-center justify-center text-blue-600 text-xl">
                            <i class="fas fa-file-csv"></i>
                        </div>
                        <h3 class="text-lg leading-6 font-bold text-slate-900" id="modal-title">Exceldan (CSV) savollar yuklash</h3>
                    </div>
                    
                    <div class="bg-slate-50 border border-slate-200 rounded-xl p-4 mb-5">
                        <p class="text-sm text-slate-600 mb-3">Tizimga faqat tasdiqlangan qolipdagi <b>.csv</b> fayllarni yuklash mumkin. Agar namunangiz yo'q bo'lsa, avval uni yuklab oling va to'ldiring:</p>
                        <a href="../assets/savollar_namuna.csv" download class="inline-flex items-center gap-2 text-sm font-medium text-blue-600 hover:text-blue-800 transition">
                            <i class="fas fa-download"></i> Namuna faylini yuklab olish
                        </a>
                    </div>
                    
                    <div>
                        <label for="csv_file" class="block text-sm font-medium text-slate-700 mb-2">To'ldirilgan faylni yuklang (.csv)</label>
                        <input type="file" name="csv_file" id="csv_file" accept=".csv" required class="block w-full text-sm text-slate-500 file:mr-4 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-sm file:font-semibold file:bg-blue-50 file:text-blue-700 hover:file:bg-blue-100 cursor-pointer border border-slate-200 rounded-xl p-1">
                    </div>
                </div>
                
                <div class="bg-slate-50 px-4 py-3 sm:px-6 sm:flex sm:flex-row-reverse border-t border-slate-200">
                    <button type="submit" class="w-full inline-flex justify-center rounded-xl border border-transparent shadow-sm px-4 py-2 bg-blue-600 text-base font-medium text-white hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500 sm:ml-3 sm:w-auto sm:text-sm transition-colors">
                        <i class="fas fa-upload mr-2 mt-1"></i> Yuklash
                    </button>
                    <button type="button" onclick="closeImportModal()" class="mt-3 w-full inline-flex justify-center rounded-xl border border-slate-300 shadow-sm px-4 py-2 bg-white text-base font-medium text-slate-700 hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-slate-500 sm:mt-0 sm:ml-3 sm:w-auto sm:text-sm transition-colors">
                        Bekor qilish
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
    function openImportModal() {
        document.getElementById('importModal').classList.remove('hidden');
    }
    
    function closeImportModal() {
        document.getElementById('importModal').classList.add('hidden');
    }
</script>

<?php include '../includes/footer.php'; ?>
