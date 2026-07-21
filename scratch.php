<?php
require_once 'config.php';
$res = $db->query("SHOW TABLES LIKE 'video_lessons'");
if (mysqli_num_rows($res) > 0) {
    echo "Table exists\n";
} else {
    echo "Table does not exist\n";
}
