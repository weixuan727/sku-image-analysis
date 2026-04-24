<?php
session_start();
require './config.php';

// 1. 登录校验
if (!isset($_SESSION['user_id'])) {
    exit('<h1>无权限访问</h1><p>请先登录系统</p>');
}
$user_id = (int)$_SESSION['user_id'];

// 2. 获取文件名+校验权限
$file = $_GET['file'] ?? '';
if (empty($file) || !strpos($file, '.csv')) {
    exit('<h1>无效文件</h1><p>仅支持CSV文件下载</p>');
}

// 校验文件是否属于当前用户
$stmt = $conn->prepare("SELECT id FROM analysis WHERE user_id=? AND result_file=?");
$stmt->bind_param("is", $user_id, $file);
$stmt->execute();
$stmt->store_result();
if ($stmt->num_rows == 0) {
    exit('<h1>无权下载</h1><p>该文件不属于当前用户</p>');
}
$stmt->close();

// 3. 安全下载文件
$file_path = './exports/' . $file;
if (!file_exists($file_path)) {
    exit('<h1>文件不存在</h1><p>该文件已被清理或删除</p>');
}

// 设置下载响应头
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="' . basename($file_path) . '"');
header('Content-Length: ' . filesize($file_path));
header('Cache-Control: no-cache');

// 输出文件内容
readfile($file_path);
$conn->close();
exit;
?>