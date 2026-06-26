<?php
// config.php
session_start();
date_default_timezone_set('Asia/Tashkent');

class Database {
    private $host = 'localhost';
    private $db_name = 'test_systemdb';
    private $username = 'root';
    private $password = '';
    private $link;

    function __construct() {
        $this->link = mysqli_connect($this->host, $this->username, $this->password, $this->db_name);
        if (!$this->link) {
            exit("Bazaga ulanmadi!");
        }
        mysqli_set_charset($this->link, 'utf8mb4');
    }

        public function query($query) {
        return mysqli_query($this->link, $query);
    }

    public function get_data_by_table($table, $arr, $con = 'no') {
        $table = mysqli_real_escape_string($this->link, $table);
        $sql = "SELECT * FROM `" . $table . "` WHERE ";
        $t = '';
        $i = 0;
        $n = count($arr);
        foreach ($arr as $key => $val) {
            $key = mysqli_real_escape_string($this->link, $key);
            $val = mysqli_real_escape_string($this->link, $val);
            $i++;
            if ($i == $n) {
                $t .= "`$key` = '$val'";
            } else {
                $t .= "`$key` = '$val' AND ";
            }
        }
        $sql .= $t;
        if ($con != 'no') {
            $sql .= " " . $con;
        }
        $res = $this->query($sql);
        return $res ? mysqli_fetch_assoc($res) : null;
    }

    public function get_data_by_table_all($table, $con = 'no') {
        $table = mysqli_real_escape_string($this->link, $table);
        $sql = "SELECT * FROM `" . $table . "`";
        if ($con != 'no') {
            $sql .= " " . $con;
        }
        $result = $this->query($sql);
        $data = [];
        if ($result) {
            while ($row = mysqli_fetch_assoc($result)) {
                $data[] = $row;
            }
        }
        return $data;
    }

    public function insert($table, $arr) {
        $table = mysqli_real_escape_string($this->link, $table);
        $sql = "INSERT INTO `" . $table . "` ";
        $t1 = '';
        $t2 = '';
        $i = 0;
        $n = count($arr);

        foreach ($arr as $key => $val) {
            $key = mysqli_real_escape_string($this->link, $key);
            $val = $val !== null ? mysqli_real_escape_string($this->link, $val) : null;
            $i++;
            if ($i == $n) {
                $t1 .= "`$key`";
                $t2 .= $val !== null ? "'" . $val . "'" : "NULL";
            } else {
                $t1 .= "`$key`, ";
                $t2 .= $val !== null ? "'" . $val . "', " : "NULL, ";
            }
        }

        $sql .= "($t1) VALUES ($t2)";

        if ($this->query($sql)) {
            return mysqli_insert_id($this->link);
        }

        return false;
    }

    public function update($table, $arr, $con = 'no') {
        $table = mysqli_real_escape_string($this->link, $table);
        $sql = "UPDATE `" . $table . "` SET ";
        $t = '';
        $i = 0;
        $n = count($arr);

        foreach ($arr as $key => $val) {
            $key = mysqli_real_escape_string($this->link, $key);
            $val = $val !== null ? mysqli_real_escape_string($this->link, $val) : null;
            $i++;
            
            $val_str = $val !== null ? "'" . $val . "'" : "NULL";
            if ($i == $n) {
                $t .= "`$key` = " . $val_str;
            } else {
                $t .= "`$key` = " . $val_str . ", ";
            }
        }

        $sql .= $t;

        if ($con != 'no') {
            $sql .= " WHERE " . $con;
        }

        return $this->query($sql);
    }

    public function delete($table, $con = 'no') {
        $table = mysqli_real_escape_string($this->link, $table);
        $sql = "DELETE FROM `" . $table . "`";
        if ($con != 'no') {
            $sql .= " WHERE " . $con;
        }
        return $this->query($sql);
    }
    public function escape($val) {
        return mysqli_real_escape_string($this->link, $val);
    }

    public function get_link() {
        return $this->link;
    }
}

// Initialize Database Connection
$db = new Database();

// Define Base URL
define('BASE_URL', 'http://' . $_SERVER['HTTP_HOST'] . '/test-system.uz/');
?>
