<?php

// 数据库配置（仅修改这里）
define('DB_HOST', 'localhost');
define('DB_USER', '你的数据库用户名（替换为实际值）');
define('DB_PWD', '你的数据库用户名（替换为实际值）');
define('DB_NAME', '你的数据库用户名（替换为实际值）');
define('DB_PORT', '3306');

// 系统配置
define('BASE_URL', 'http://xxxxxx.xxxx/sku_analysis');
define('UPLOAD_PATH', './uploads/');
define('EXPORT_PATH', './exports/');

// 数据库连接
$conn = new mysqli(DB_HOST, DB_USER, DB_PWD, DB_NAME, DB_PORT);
if ($conn->connect_error) die("数据库连接失败：" . $conn->connect_error);
$conn->set_charset('utf8mb4');

// 创建目录
if (!is_dir(UPLOAD_PATH)) mkdir(UPLOAD_PATH, 0777, true);
if (!is_dir(EXPORT_PATH)) mkdir(EXPORT_PATH, 0777, true);

// 通用函数（只声明一次）
if (!function_exists('alert')) {
    function alert($msg, $url = ''){
        echo "<script>alert('$msg');";
        if($url) echo "location.href='$url'";
        echo "</script>";
        exit;
    }
}

// 密码加密
if (!function_exists('pwd')) {
    function pwd($str){
        return md5($str);
    }
}

// 获取系统配置
$config = $conn->query("SELECT * FROM config WHERE id=1")->fetch_assoc();

// 安全过滤函数
if (!function_exists('safe_str')) {
    function safe_str($str){
        global $conn;
        $str = trim($str);
        $str = htmlspecialchars($str);
        $str = mysqli_real_escape_string($conn, $str);
        return $str;
    }
}

// 自动过滤POST/GET数据
foreach($_POST as $k=>$v) $_POST[$k] = safe_str($v);
foreach($_GET as $k=>$v) $_GET[$k] = safe_str($v);
?>