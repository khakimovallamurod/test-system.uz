<?php
require_once '../config.php';
require_once '../includes/auth.php';
check_role_access('teacher');

$teacher_id = $_SESSION['user_id'];
$q_id = (int)($_GET['id'] ?? 0);
$category_id = (int)($_GET['category_id'] ?? 0);

// Validate test ownership
$test = $db->get_data_by_table('question_categories', ['id' => $category_id]);
if (!$test) {
    $_SESSION['flash_error'] = 'Ruxsat etilmagan harakat!';
    header("Location: question_categories.php");
    exit;
}

// Validate question
$question = $db->get_data_by_table('questions', ['id' => $q_id, 'category_id' => $category_id]);
if (!$question) {
    $_SESSION['flash_error'] = 'Savol topilmadi!';
    header("Location: questions.php?category_id=$category_id");
    exit;
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $question_text = trim($_POST['question_text'] ?? '');
    $options = $_POST['options'] ?? [];
    $correct_option = (int)($_POST['correct_option'] ?? -1);

    if (empty($question_text)) {
        $errors[] = "Savol matni kiritilishi shart!";
    }
    
    $filtered_options = [];
    $new_correct_index = -1;
    $opt_idx = 0;
    foreach ($options as $oi => $opt) {
        if (trim($opt) !== '') {
            $filtered_options[] = trim($opt);
            if ((int)$oi === $correct_option) {
                $new_correct_index = $opt_idx;
            }
            $opt_idx++;
        }
    }

    if (count($filtered_options) < 2) {
        $errors[] = "Savol uchun kamida 2 ta javob varianti kiriting!";
    }
    if ($new_correct_index < 0 || $new_correct_index >= count($filtered_options)) {
        $errors[] = "To'g'ri javobni belgilang!";
    }

    if (empty($errors)) {
        // Update question
        $db->update('questions', ['question_text' => $question_text], "id=$q_id");
        
        // Update options: delete old ones and insert new ones
        $db->delete('options', "question_id=$q_id");
        
        foreach ($filtered_options as $i => $opt) {
            $db->insert('options', [
                'question_id' => $q_id,
                'option_text' => $opt,
                'is_correct'  => ($i === $new_correct_index) ? 1 : 0
            ]);
        }
        
        $_SESSION['flash_success'] = "Savol muvaffaqiyatli yangilandi!";
        header("Location: questions.php?category_id=$category_id");
        exit;
    }
}

// If not POST, load existing data
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    $existing_opts = $db->get_data_by_table_all('options', "WHERE question_id=$q_id ORDER BY id ASC");
    $opts_array = [];
    $correct_idx = 0;
    foreach ($existing_opts as $idx => $eo) {
        $opts_array[] = $eo['option_text'];
        if ($eo['is_correct']) {
            $correct_idx = $idx;
        }
    }
    // Pad to at least 4 options if it has less
    while (count($opts_array) < 4) {
        $opts_array[] = '';
    }
    $sq = [
        'question_text' => $question['question_text'],
        'options' => $opts_array,
        'correct_option' => $correct_idx
    ];
} else {
    $sq = [
        'question_text' => $_POST['question_text'] ?? '',
        'options' => $_POST['options'] ?? ['', '', '', ''],
        'correct_option' => (int)($_POST['correct_option'] ?? 0)
    ];
}

include '../includes/header.php';
include '../includes/sidebar.php';
?>

<div class="flex-1 flex flex-col h-screen overflow-hidden bg-slate-50">
    <header class="h-16 bg-white border-b border-slate-200 flex items-center px-6 z-10 flex-shrink-0">
        <h2 class="text-xl font-bold text-slate-800">Savolni tahrirlash</h2>
    </header>

    <main class="flex-1 overflow-y-auto p-6">
        <div class="max-w-3xl mx-auto pb-10">
            <div class="flex items-center gap-4 mb-6">
                <a href="questions.php?category_id=<?php echo $category_id; ?>" class="w-10 h-10 bg-white border border-slate-200 rounded-xl flex items-center justify-center hover:bg-slate-50 transition shadow-sm text-slate-600">
                    <i class="fas fa-arrow-left"></i>
                </a>
                <div>
                    <h2 class="text-xl font-bold text-slate-800">Savolni tahrirlash</h2>
                    <p class="text-sm text-slate-500 mt-1"><?php echo htmlspecialchars($test['name']); ?></p>
                </div>
            </div>

            <?php if (!empty($errors)): ?>
            <div class="mb-6 bg-red-50 border border-red-200 rounded-xl p-5">
                <h4 class="text-red-800 font-semibold mb-2">Quyidagi xatoliklarni to'g'rilang:</h4>
                <ul class="list-disc list-inside space-y-1">
                    <?php foreach ($errors as $e): ?>
                    <li class="text-red-600 text-sm"><?php echo htmlspecialchars($e); ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
            <?php endif; ?>

            <form method="POST">
                <div class="question-block bg-white rounded-2xl shadow-sm border border-slate-200 p-6 relative">
                    <div class="space-y-6">
                        <div>
                            <label class="block text-sm font-semibold text-slate-700 mb-2">
                                Savol matni <span class="text-red-500">*</span>
                            </label>
                            <textarea name="question_text" rows="3"
                                class="w-full px-4 py-3 border border-slate-300 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent resize-none bg-slate-50 focus:bg-white transition-colors"
                                placeholder="Savol matnini bu yerga kiriting..." required><?php echo htmlspecialchars($sq['question_text'] ?? ''); ?></textarea>
                        </div>

                        <div class="bg-slate-50 p-5 rounded-xl border border-slate-100">
                            <label class="block text-sm font-semibold text-slate-700 mb-4 flex items-center justify-between">
                                <span>Javob variantlari <span class="text-red-500">*</span></span>
                                <span class="text-blue-600 text-xs bg-blue-100 px-2 py-1 rounded-md font-medium">To'g'ri javobni belgilang</span>
                            </label>
                            <div class="options-container space-y-3">
                                <?php 
                                $correct_opt = (int)($sq['correct_option'] ?? 0);
                                $opts = $sq['options'] ?? ['', '', '', ''];
                                foreach ($opts as $oIndex => $opt): 
                                ?>
                                <div class="option-item flex items-center gap-3 bg-white p-2 rounded-xl border border-slate-200 focus-within:border-blue-500 transition-colors">
                                    <label class="flex items-center justify-center w-10 h-10 cursor-pointer">
                                        <input type="radio" name="correct_option" value="<?php echo $oIndex; ?>"
                                            <?php echo $correct_opt === $oIndex ? 'checked' : ''; ?>
                                            class="w-5 h-5 accent-blue-600">
                                    </label>
                                    <span class="option-label w-8 h-8 bg-slate-100 rounded-lg flex items-center justify-center text-sm font-bold text-slate-600 flex-shrink-0">
                                        <?php echo chr(65 + $oIndex); ?>
                                    </span>
                                    <input type="text" name="options[]" value="<?php echo htmlspecialchars($opt); ?>"
                                        class="flex-1 px-3 py-2 border-0 bg-transparent text-sm focus:ring-0 text-slate-800"
                                        placeholder="<?php echo chr(65 + $oIndex); ?> variantini kiriting">
                                    <button type="button" onclick="removeOption(this)" class="w-8 h-8 rounded-lg text-slate-400 hover:text-red-500 hover:bg-red-50 flex items-center justify-center transition" title="Variantni o'chirish">
                                        <i class="fas fa-trash-alt text-sm"></i>
                                    </button>
                                </div>
                                <?php endforeach; ?>
                            </div>
                            <button type="button" onclick="addOption(this)"
                                class="mt-4 inline-flex items-center gap-2 text-sm text-blue-600 hover:text-blue-800 font-medium px-3 py-1.5 rounded-lg hover:bg-blue-100 transition-colors">
                                <i class="fas fa-plus-circle"></i> Yana variant qo'shish
                            </button>
                        </div>
                    </div>
                </div>

                <div class="mt-8 bg-white p-6 rounded-2xl shadow-sm border border-slate-200 flex flex-col sm:flex-row items-center gap-4">
                    <div class="flex-1 hidden sm:block"></div>
                    <a href="questions.php?category_id=<?php echo $category_id; ?>"
                       class="w-full sm:w-auto px-6 py-3 border border-slate-300 text-slate-700 hover:bg-slate-50 rounded-xl transition text-sm font-semibold text-center">
                        Bekor qilish
                    </a>
                    <button type="submit"
                        class="w-full sm:w-auto bg-blue-600 hover:bg-blue-700 text-white font-semibold px-8 py-3 rounded-xl transition flex items-center justify-center gap-2 shadow-sm">
                        <i class="fas fa-save"></i> O'zgarishlarni saqlash
                    </button>
                </div>
            </form>
        </div>
    </main>
</div>

<script>
function updateLabelsAndValues() {
    const optionsContainer = document.querySelector('.options-container');
    const optionItems = optionsContainer.querySelectorAll('.option-item');
    
    optionItems.forEach((item, index) => {
        const label = String.fromCharCode(65 + index);
        item.querySelector('.option-label').innerText = label;
        item.querySelector('input[type="text"]').placeholder = label + " variantini kiriting";
        item.querySelector('input[type="radio"]').value = index;
    });
}

function addOption(btn) {
    const optionsContainer = document.querySelector('.options-container');
    const optionCount = optionsContainer.querySelectorAll('.option-item').length;
    const label = String.fromCharCode(65 + optionCount);
    
    const div = document.createElement('div');
    div.className = 'option-item flex items-center gap-3 bg-white p-2 rounded-xl border border-slate-200 focus-within:border-blue-500 transition-colors';
    div.innerHTML = `
        <label class="flex items-center justify-center w-10 h-10 cursor-pointer">
            <input type="radio" name="correct_option" value="${optionCount}" class="w-5 h-5 accent-blue-600">
        </label>
        <span class="option-label w-8 h-8 bg-slate-100 rounded-lg flex items-center justify-center text-sm font-bold text-slate-600 flex-shrink-0">
            ${label}
        </span>
        <input type="text" name="options[]" 
            class="flex-1 px-3 py-2 border-0 bg-transparent text-sm focus:ring-0 text-slate-800"
            placeholder="${label} variantini kiriting">
        <button type="button" onclick="removeOption(this)" class="w-8 h-8 rounded-lg text-slate-400 hover:text-red-500 hover:bg-red-50 flex items-center justify-center transition" title="Variantni o'chirish">
            <i class="fas fa-trash-alt text-sm"></i>
        </button>
    `;
    optionsContainer.appendChild(div);
}

function removeOption(btn) {
    const optionsContainer = document.querySelector('.options-container');
    
    if (optionsContainer.querySelectorAll('.option-item').length <= 2) {
        alert("Kamida 2 ta variant qolishi kerak!");
        return;
    }
    
    btn.closest('.option-item').remove();
    updateLabelsAndValues();
}
</script>

<?php include '../includes/footer.php'; ?>
