<?php
require_once '../config.php';
require_once '../includes/auth.php';
check_role_access('teacher');

$teacher_id = $_SESSION['user_id'];
$category_id = (int)($_GET['category_id'] ?? 0);

$test = $db->get_data_by_table('question_categories', ['id' => $category_id]);
if (!$test) {
    $_SESSION['flash_error'] = 'Toifa topilmadi!';
    header("Location: question_categories.php");
    exit;
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $questions = $_POST['questions'] ?? [];
    
    if (empty($questions) || !is_array($questions)) {
        $errors[] = 'Kamida bitta savol kiritishingiz kerak!';
    } else {
        $valid_questions = [];
        foreach ($questions as $index => $q) {
            $question_text = trim($q['question_text'] ?? '');
            $options = $q['options'] ?? [];
            $correct_option = (int)($q['correct_option'] ?? -1);

            if (empty($question_text)) {
                $errors[] = ($index + 1) . "-savol matni kiritilishi shart!";
                continue;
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
                $errors[] = ($index + 1) . "-savol uchun kamida 2 ta javob varianti kiriting!";
                continue;
            }
            if ($new_correct_index < 0 || $new_correct_index >= count($filtered_options)) {
                $errors[] = ($index + 1) . "-savolda to'g'ri javobni belgilang!";
                continue;
            }
            
            $valid_questions[] = [
                'text' => $question_text,
                'options' => $filtered_options,
                'correct' => $new_correct_index
            ];
        }

        if (empty($errors)) {
            $success_count = 0;
            foreach ($valid_questions as $vq) {
                $q_id = $db->insert('questions', ['category_id' => $category_id, 'question_text' => $vq['text']]);
                if ($q_id) {
                    foreach ($vq['options'] as $i => $opt) {
                        $db->insert('options', [
                            'question_id' => $q_id,
                            'option_text' => $opt,
                            'is_correct'  => ($i == $vq['correct']) ? '1' : '0'
                        ]);
                    }
                    $success_count++;
                }
            }
            
            if ($success_count > 0) {
                $_SESSION['flash_success'] = "$success_count ta savol muvaffaqiyatli qo'shildi!";
                header("Location: questions.php?category_id=$category_id");
                exit;
            } else {
                $errors[] = 'Saqlashda xatolik yuz berdi!';
            }
        }
    }
}

$saved_questions = $_POST['questions'] ?? [
    ['question_text' => '', 'options' => ['', '', '', ''], 'correct_option' => 0]
];

include '../includes/header.php';
include '../includes/sidebar.php';
?>

<div class="flex-1 flex flex-col h-screen overflow-hidden bg-slate-50">
    <header class="h-16 bg-white border-b border-slate-200 flex items-center px-6 z-10 flex-shrink-0">
        <h2 class="text-xl font-bold text-slate-800">Yangi savollar qo'shish</h2>
    </header>

    <main class="flex-1 overflow-y-auto p-6">
        <div class="max-w-4xl mx-auto pb-10">
            <div class="flex items-center gap-4 mb-6">
                <a href="questions.php?category_id=<?php echo $category_id; ?>" class="w-10 h-10 bg-white border border-slate-200 rounded-xl flex items-center justify-center hover:bg-slate-50 transition shadow-sm text-slate-600">
                    <i class="fas fa-arrow-left"></i>
                </a>
                <div>
                    <h2 class="text-xl font-bold text-slate-800">Yangi savollar qo'shish</h2>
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

            <form method="POST" id="questions-form">
                <div id="questions-container" class="space-y-6">
                    <?php foreach ($saved_questions as $qIndex => $sq): ?>
                    <div class="question-block bg-white rounded-2xl shadow-sm border border-slate-200 p-6 relative" data-index="<?php echo $qIndex; ?>">
                        <?php if ($qIndex > 0): ?>
                        <button type="button" onclick="removeQuestionBlock(this)" class="absolute top-4 right-4 w-8 h-8 rounded-lg bg-red-50 text-red-500 flex items-center justify-center hover:bg-red-100 transition" title="Savolni o'chirish">
                            <i class="fas fa-times"></i>
                        </button>
                        <?php endif; ?>
                        
                        <h3 class="font-bold text-slate-800 mb-5 pb-3 border-b border-slate-100 question-number flex items-center gap-2">
                            <span class="w-6 h-6 bg-[#064e3b] text-white rounded-md flex items-center justify-center text-xs"><?php echo $qIndex + 1; ?></span> 
                            savol
                        </h3>
                        
                        <div class="space-y-6">
                            <div>
                                <label class="block text-sm font-semibold text-slate-700 mb-2">
                                    Savol matni <span class="text-red-500">*</span>
                                </label>
                                <textarea name="questions[<?php echo $qIndex; ?>][question_text]" rows="2"
                                    class="w-full px-4 py-3 border border-slate-300 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-green-900 focus:border-transparent resize-none bg-slate-50 focus:bg-white transition-colors"
                                    placeholder="Savol matnini bu yerga kiriting..." required><?php echo htmlspecialchars($sq['question_text'] ?? ''); ?></textarea>
                            </div>

                            <div class="bg-slate-50 p-5 rounded-xl border border-slate-100">
                                <label class="block text-sm font-semibold text-slate-700 mb-4 flex items-center justify-between">
                                    <span>Javob variantlari <span class="text-red-500">*</span></span>
                                    <span class="text-[#064e3b] text-xs bg-green-100 px-2 py-1 rounded-md font-medium">To'g'ri javobni belgilang</span>
                                </label>
                                <div class="options-container space-y-3">
                                    <?php 
                                    $correct_opt = (int)($sq['correct_option'] ?? 0);
                                    $opts = $sq['options'] ?? ['', '', '', ''];
                                    foreach ($opts as $oIndex => $opt): 
                                    ?>
                                    <div class="option-item flex items-center gap-3 bg-white p-2 rounded-xl border border-slate-200 focus-within:border-[#064e3b] transition-colors">
                                        <label class="flex items-center justify-center w-10 h-10 cursor-pointer">
                                            <input type="radio" name="questions[<?php echo $qIndex; ?>][correct_option]" value="<?php echo $oIndex; ?>"
                                                <?php echo $correct_opt === $oIndex ? 'checked' : ''; ?>
                                                class="w-5 h-5 accent-[#064e3b]">
                                        </label>
                                        <span class="option-label w-8 h-8 bg-slate-100 rounded-lg flex items-center justify-center text-sm font-bold text-slate-600 flex-shrink-0">
                                            <?php echo chr(65 + $oIndex); ?>
                                        </span>
                                        <input type="text" name="questions[<?php echo $qIndex; ?>][options][]" value="<?php echo htmlspecialchars($opt); ?>"
                                            class="flex-1 px-3 py-2 border-0 bg-transparent text-sm focus:ring-0 text-slate-800"
                                            placeholder="<?php echo chr(65 + $oIndex); ?> variantini kiriting">
                                        <button type="button" onclick="removeOption(this)" class="w-8 h-8 rounded-lg text-slate-400 hover:text-red-500 hover:bg-red-50 flex items-center justify-center transition" title="Variantni o'chirish">
                                            <i class="fas fa-trash-alt text-sm"></i>
                                        </button>
                                    </div>
                                    <?php endforeach; ?>
                                </div>
                                <button type="button" onclick="addOption(this)"
                                    class="mt-4 inline-flex items-center gap-2 text-sm text-[#064e3b] hover:text-green-800 font-medium px-3 py-1.5 rounded-lg hover:bg-green-100 transition-colors">
                                    <i class="fas fa-plus-circle"></i> Yana variant qo'shish
                                </button>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>

                <div class="mt-8 bg-white p-6 rounded-2xl shadow-sm border border-slate-200 flex flex-col sm:flex-row items-center gap-4">
                    <button type="button" onclick="addQuestionBlock()"
                        class="w-full sm:w-auto px-6 py-3 border-2 border-dashed border-[#064e3b] text-[#064e3b] hover:bg-green-50 rounded-xl font-semibold transition flex items-center justify-center gap-2">
                        <i class="fas fa-plus"></i> Yangi savol qutisi
                    </button>
                    <div class="flex-1 hidden sm:block"></div>
                    <a href="questions.php?category_id=<?php echo $category_id; ?>"
                       class="w-full sm:w-auto px-6 py-3 border border-slate-300 text-slate-700 hover:bg-slate-50 rounded-xl transition text-sm font-semibold text-center">
                        Bekor qilish
                    </a>
                    <button type="submit" name="save"
                        class="w-full sm:w-auto bg-[#064e3b] hover:bg-green-900 text-white font-semibold px-8 py-3 rounded-xl transition flex items-center justify-center gap-2 shadow-sm">
                        <i class="fas fa-save"></i> Barchasini saqlash
                    </button>
                </div>
            </form>
        </div>
    </main>
</div>

<script>
function updateLabelsAndValues(block) {
    const qIndex = block.dataset.index;
    const optionsContainer = block.querySelector('.options-container');
    const optionItems = optionsContainer.querySelectorAll('.option-item');
    
    optionItems.forEach((item, index) => {
        const label = String.fromCharCode(65 + index);
        item.querySelector('.option-label').innerText = label;
        item.querySelector('input[type="text"]').placeholder = label + " variantini kiriting";
        item.querySelector('input[type="radio"]').value = index;
    });
}

function updateQuestionNumbers() {
    const blocks = document.querySelectorAll('.question-block');
    blocks.forEach((block, index) => {
        block.dataset.index = index;
        block.querySelector('.question-number').innerHTML = `<span class="w-6 h-6 bg-[#064e3b] text-white rounded-md flex items-center justify-center text-xs">${index + 1}</span> savol`;
        
        block.querySelector('textarea').name = `questions[${index}][question_text]`;
        
        const optionItems = block.querySelectorAll('.option-item');
        optionItems.forEach(item => {
            item.querySelector('input[type="radio"]').name = `questions[${index}][correct_option]`;
            item.querySelector('input[type="text"]').name = `questions[${index}][options][]`;
        });
        
        updateLabelsAndValues(block);
    });
}

function addOption(btn) {
    const block = btn.closest('.question-block');
    const optionsContainer = block.querySelector('.options-container');
    const qIndex = block.dataset.index;
    const optionCount = optionsContainer.querySelectorAll('.option-item').length;
    const label = String.fromCharCode(65 + optionCount);
    
    const div = document.createElement('div');
    div.className = 'option-item flex items-center gap-3 bg-white p-2 rounded-xl border border-slate-200 focus-within:border-[#064e3b] transition-colors';
    div.innerHTML = `
        <label class="flex items-center justify-center w-10 h-10 cursor-pointer">
            <input type="radio" name="questions[${qIndex}][correct_option]" value="${optionCount}" class="w-5 h-5 accent-[#064e3b]">
        </label>
        <span class="option-label w-8 h-8 bg-slate-100 rounded-lg flex items-center justify-center text-sm font-bold text-slate-600 flex-shrink-0">
            ${label}
        </span>
        <input type="text" name="questions[${qIndex}][options][]" 
            class="flex-1 px-3 py-2 border-0 bg-transparent text-sm focus:ring-0 text-slate-800"
            placeholder="${label} variantini kiriting">
        <button type="button" onclick="removeOption(this)" class="w-8 h-8 rounded-lg text-slate-400 hover:text-red-500 hover:bg-red-50 flex items-center justify-center transition" title="Variantni o'chirish">
            <i class="fas fa-trash-alt text-sm"></i>
        </button>
    `;
    optionsContainer.appendChild(div);
}

function removeOption(btn) {
    const block = btn.closest('.question-block');
    const optionsContainer = block.querySelector('.options-container');
    
    if (optionsContainer.querySelectorAll('.option-item').length <= 2) {
        alert("Kamida 2 ta variant qolishi kerak!");
        return;
    }
    
    btn.closest('.option-item').remove();
    updateLabelsAndValues(block);
}

function addQuestionBlock() {
    const container = document.getElementById('questions-container');
    const blocks = container.querySelectorAll('.question-block');
    const newIndex = blocks.length;
    
    const div = document.createElement('div');
    div.className = 'question-block bg-white rounded-2xl shadow-sm border border-slate-200 p-6 relative';
    div.dataset.index = newIndex;
    
    let optionsHtml = '';
    for(let i=0; i<4; i++) {
        let label = String.fromCharCode(65 + i);
        optionsHtml += `
        <div class="option-item flex items-center gap-3 bg-white p-2 rounded-xl border border-slate-200 focus-within:border-[#064e3b] transition-colors">
            <label class="flex items-center justify-center w-10 h-10 cursor-pointer">
                <input type="radio" name="questions[${newIndex}][correct_option]" value="${i}" ${i===0 ? 'checked' : ''} class="w-5 h-5 accent-[#064e3b]">
            </label>
            <span class="option-label w-8 h-8 bg-slate-100 rounded-lg flex items-center justify-center text-sm font-bold text-slate-600 flex-shrink-0">
                ${label}
            </span>
            <input type="text" name="questions[${newIndex}][options][]" 
                class="flex-1 px-3 py-2 border-0 bg-transparent text-sm focus:ring-0 text-slate-800"
                placeholder="${label} variantini kiriting">
            <button type="button" onclick="removeOption(this)" class="w-8 h-8 rounded-lg text-slate-400 hover:text-red-500 hover:bg-red-50 flex items-center justify-center transition" title="Variantni o'chirish">
                <i class="fas fa-trash-alt text-sm"></i>
            </button>
        </div>`;
    }

    div.innerHTML = `
        <button type="button" onclick="removeQuestionBlock(this)" class="absolute top-4 right-4 w-8 h-8 rounded-lg bg-red-50 text-red-500 flex items-center justify-center hover:bg-red-100 transition" title="Savolni o'chirish">
            <i class="fas fa-times"></i>
        </button>
        <h3 class="font-bold text-slate-800 mb-5 pb-3 border-b border-slate-100 question-number flex items-center gap-2">
            <span class="w-6 h-6 bg-[#064e3b] text-white rounded-md flex items-center justify-center text-xs">${newIndex + 1}</span> 
            savol
        </h3>
        <div class="space-y-6">
            <div>
                <label class="block text-sm font-semibold text-slate-700 mb-2">
                    Savol matni <span class="text-red-500">*</span>
                </label>
                <textarea name="questions[${newIndex}][question_text]" rows="2"
                    class="w-full px-4 py-3 border border-slate-300 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-green-900 focus:border-transparent resize-none bg-slate-50 focus:bg-white transition-colors"
                    placeholder="Savol matnini bu yerga kiriting..." required></textarea>
            </div>
            <div class="bg-slate-50 p-5 rounded-xl border border-slate-100">
                <label class="block text-sm font-semibold text-slate-700 mb-4 flex items-center justify-between">
                    <span>Javob variantlari <span class="text-red-500">*</span></span>
                    <span class="text-[#064e3b] text-xs bg-green-100 px-2 py-1 rounded-md font-medium">To'g'ri javobni belgilang</span>
                </label>
                <div class="options-container space-y-3">
                    ${optionsHtml}
                </div>
                <button type="button" onclick="addOption(this)"
                    class="mt-4 inline-flex items-center gap-2 text-sm text-[#064e3b] hover:text-green-800 font-medium px-3 py-1.5 rounded-lg hover:bg-green-100 transition-colors">
                    <i class="fas fa-plus-circle"></i> Yana variant qo'shish
                </button>
            </div>
        </div>
    `;
    
    container.appendChild(div);
    updateQuestionNumbers();
}

function removeQuestionBlock(btn) {
    const block = btn.closest('.question-block');
    const container = document.getElementById('questions-container');
    
    if (container.querySelectorAll('.question-block').length <= 1) {
        alert("Kamida 1 ta savol qolishi kerak!");
        return;
    }
    
    block.remove();
    updateQuestionNumbers();
}
</script>

<?php include '../includes/footer.php'; ?>
