<?php
require_once 'config.php';
require_once 'includes/auth.php';

// Must be logged in as user
if (!is_logged_in() || !has_role('user')) {
    header("Location: login.php");
    exit;
}

$contest_id = isset($_GET['contest_id']) ? (int)$_GET['contest_id'] : 0;
$user_id = $_SESSION['user_id'];

if ($contest_id > 0) {
    // Check if contest exists and is active
    $contest = $db->get_data_by_table('contests', ['id' => $contest_id, 'status' => 'active']);
    if ($contest) {
        // Register participant
        $check = $db->get_data_by_table('contest_participants', ['user_id' => $user_id, 'contest_id' => $contest_id]);
        if (!$check) {
            $db->insert('contest_participants', [
                'user_id' => $user_id,
                'contest_id' => $contest_id
            ]);
        }
        
        $_SESSION['flash_success'] = "Tanlovda ishtirok etuvchilar ro'yxatiga muvaffaqiyatli qo'shildingiz!";
    }
}

// Redirect back to landing page
header("Location: index.php#contests");
exit;
?>
