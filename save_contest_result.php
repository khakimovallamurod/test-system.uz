<?php
require_once 'config.php';
require_once 'includes/auth.php';

header('Content-Type: application/json');

if (!is_logged_in() || !has_role('user')) {
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['status' => 'error', 'message' => 'Invalid request']);
    exit;
}

if (!isset($_POST['csrf_token']) || !verify_csrf_token($_POST['csrf_token'])) {
    echo json_encode(['status' => 'error', 'message' => 'Security Error: Invalid CSRF Token']);
    exit;
}

$test_id = isset($_POST['test_id']) ? (int)$_POST['test_id'] : 0;
$answers_json = isset($_POST['answers_json']) ? $_POST['answers_json'] : '{}';
$user_id = $_SESSION['user_id'];

// Decode answers
$user_answers = json_decode($answers_json, true);
if (!is_array($user_answers)) {
    $user_answers = [];
}

// Get test info for attempts limit
$test_info = $db->get_data_by_table('tests', ['id' => $test_id]);
if (!$test_info) {
    echo json_encode(['status' => 'error', 'message' => 'Test topilmadi']);
    exit;
}

// Check if test is already taken up to limit
$taken_results = $db->get_data_by_table_all('test_results', "WHERE user_id = $user_id AND test_id = $test_id");
if (count($taken_results) >= $test_info['attempts']) {
    echo json_encode(['status' => 'error', 'message' => 'Sizdagi barcha urinishlar tugadi']);
    exit;
}

// Fetch presented questions for this test to grade
$presented_questions = isset($_POST['presented_questions']) ? $_POST['presented_questions'] : '';
$presented_ids = [];
if (!empty($presented_questions)) {
    $ids = explode(',', $presented_questions);
    foreach ($ids as $id) {
        $id = (int)trim($id);
        if ($id > 0) {
            $presented_ids[] = $id;
        }
    }
}

if (empty($presented_ids)) {
    echo json_encode(['status' => 'error', 'message' => 'Savollar topilmadi']);
    exit;
}

$ids_str = implode(',', $presented_ids);
$questions_query = "SELECT q.id FROM questions q JOIN test_questions tq ON q.id = tq.question_id WHERE q.id IN ($ids_str) AND tq.test_id = $test_id";
$q_result = $db->query($questions_query);
$correct_count = 0;
$total_questions = 0;

$question_answers = [];

if ($q_result) {
    while ($row = mysqli_fetch_assoc($q_result)) {
        $total_questions++;
        $q_id = $row['id'];
        
        // Get correct option id
        $correct_opt_row = $db->get_data_by_table('options', ['question_id' => $q_id, 'is_correct' => 1]);
        $correct_opt_id = $correct_opt_row ? $correct_opt_row['id'] : 0;
        
        $user_opt_id = isset($user_answers[$q_id]) ? (int)$user_answers[$q_id] : 0;

        // Yuborilgan variant aynan joriy savolga tegishli bo'lishi shart.
        // Tekshiruv A/B/C/D harfiga emas, bazadagi o'zgarmas option ID ga bog'langan.
        if ($user_opt_id > 0) {
            $selected_option = $db->get_data_by_table('options', [
                'id' => $user_opt_id,
                'question_id' => $q_id
            ]);
            if (!$selected_option) {
                $user_opt_id = 0;
            }
        }

        $is_correct = ($user_opt_id === (int)$correct_opt_id) ? 1 : 0;
        
        if ($is_correct) {
            $correct_count++;
        }
        
        $question_answers[] = [
            'question_id' => $q_id,
            'selected_option' => $user_opt_id,
            'is_correct' => $is_correct
        ];
    }
}

if ($total_questions > 0) {
    $percentage = round(($correct_count / $total_questions) * 100);
} else {
    $percentage = 0;
}

// Save to test_results
$result_id = $db->insert('test_results', [
    'user_id' => $user_id,
    'test_id' => $test_id,
    'score' => $correct_count,
    'total' => $total_questions
]);

// Save detailed answers
foreach ($question_answers as $qa) {
    $insert_data = [
        'result_id' => $result_id,
        'question_id' => $qa['question_id']
    ];
    if ($qa['selected_option']) {
        $insert_data['selected_option_id'] = $qa['selected_option'];
    }
    $db->insert('test_answers', $insert_data);
}

$contest_id_for_response = (int)($test_info['contest_id'] ?? 0);

echo json_encode([
    'status' => 'success',
    'correct_count' => $correct_count,
    'total_questions' => $total_questions,
    'percentage' => $percentage,
    'contest_id' => $contest_id_for_response,
    'test_id' => $test_id
]);
exit;
?>
