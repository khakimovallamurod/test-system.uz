<?php
require_once '../config.php';
require_once '../includes/auth.php';
check_role_access('teacher');

$teacher_id = $_SESSION['user_id'];
$test_id = (int)($_GET['test_id'] ?? 0);

// Check if test exists and belongs to this teacher
$test = $db->get_data_by_table('tests', ['id' => $test_id, 'teacher_id' => $teacher_id]);
if (!$test) {
    $_SESSION['flash_error'] = 'Test topilmadi yoki sizga tegishli emas!';
    header("Location: tests.php");
    exit;
}

// Fetch questions mapped to this test
$query = "SELECT q.* FROM questions q JOIN test_questions tq ON q.id = tq.question_id WHERE tq.test_id = $test_id ORDER BY tq.id ASC";
$result = $db->query($query);
$questions = [];
if ($result) {
    while($row = mysqli_fetch_assoc($result)) {
        $questions[] = $row;
    }
}

include '../includes/header.php';
include '../includes/sidebar.php';
?>

<div class="flex-1 flex flex-col h-screen overflow-hidden bg-slate-50">
    <header class="h-16 bg-white border-b border-slate-200 flex items-center justify-between px-6 z-10 flex-shrink-0">
        <h2 class="text-xl font-bold text-slate-800 flex items-center gap-2">
            <i class="fas fa-list-check text-[#064e3b]"></i> 
            Test savollari: <?php echo htmlspecialchars($test['name']); ?>
        </h2>
    </header>

    <main class="flex-1 overflow-y-auto p-4 sm:p-6 pb-24 md:pb-6">
        <div class="w-full">
            <div class="flex items-center gap-3 mb-6 flex-wrap">
                <a href="tests.php" class="w-10 h-10 bg-white border border-slate-200 rounded-xl flex items-center justify-center hover:bg-slate-50 transition shadow-sm text-slate-600">
                    <i class="fas fa-arrow-left"></i>
                </a>
                <div class="flex-1 min-w-0">
                    <h2 class="text-xl font-bold text-slate-800 truncate"><?php echo htmlspecialchars($test['name']); ?></h2>
                    <p class="text-sm text-slate-500 mt-1"><i class="fas fa-check-circle"></i> Ushbu testga <?php echo count($questions); ?> ta savol tasodifiy tanlangan</p>
                </div>
            </div>

            <?php if (empty($questions)): ?>
            <div class="bg-white rounded-3xl shadow-sm border border-slate-200 text-center py-20 px-4">
                <div class="w-20 h-20 bg-slate-50 rounded-full flex items-center justify-center mx-auto mb-5">
                    <i class="fas fa-question text-slate-400 text-3xl"></i>
                </div>
                <h3 class="text-lg font-bold text-slate-800 mb-2">Savollar biriktirilmagan</h3>
                <p class="text-slate-500 mb-6 max-w-md mx-auto">Ushbu testga hali savollar generatsiya qilinmagan. Testni o'chirib, qayta yarating yoki bazani tekshiring.</p>
            </div>
            <?php else: ?>
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-4 sm:gap-6">
                <?php foreach ($questions as $qi => $q):
                    $options = $db->get_data_by_table_all('options', "WHERE question_id = {$q['id']} ORDER BY id ASC");
                ?>
                <div class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden flex flex-col">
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
                                    <span class="flex-1 truncate text-xs"><?php echo htmlspecialchars($o['option_text']); ?></span>
                                    <?php if ($o['is_correct']): ?>
                                    <i class="fas fa-check-circle text-green-500 text-sm flex-shrink-0"></i>
                                    <?php endif; ?>
                                </div>
                                <?php endforeach; ?>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </div>
    </main>
</div>

<?php include '../includes/footer.php'; ?>
