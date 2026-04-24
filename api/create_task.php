<?php
session_start();
ini_set('session.cookie_path', '/');
require_once '../config.php';

// 1. 登录校验
$user_id = isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : 0;
if ($user_id == 0) { 
    die(json_encode(['code'=>-1, 'msg'=>'未登录，请先登录'])); 
}

// 2. 关键词校验
$keywords = isset($_POST['keywords']) ? array_filter(explode("\n", trim($_POST['keywords']))) : [];
if (empty($keywords)) { 
    die(json_encode(['code'=>-1, 'msg'=>'关键词不能为空'])); 
}
$keywords_str = $conn->real_escape_string(implode(',', $keywords));

// 3. 文件上传+格式校验
$upload_dir = '../uploads/';
if (!is_dir($upload_dir)) { mkdir($upload_dir, 0777, true); }

$file = $_FILES['file'] ?? [];
if (empty($file) || $file['error'] != 0) {
    die(json_encode(['code'=>-1, 'msg'=>'文件上传失败']));
}
// 校验文件格式（后缀+MIME类型）
$filename = $file['name'];
$ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
if ($ext != 'csv' || $file['type'] != 'text/csv') {
    die(json_encode(['code'=>-1, 'msg'=>'仅支持CSV格式文件']));
}
// 校验文件大小（20MB）
$max_size = 20 * 1024 * 1024;
if ($file['size'] > $max_size) {
    die(json_encode(['code'=>-1, 'msg'=>'文件大小超过20MB限制']));
}

// 保存文件
$save_filename = time() . '_' . md5($filename) . '.csv';
$save_path = $upload_dir . $save_filename;
if (!move_uploaded_file($file['tmp_name'], $save_path)) {
    die(json_encode(['code'=>-1, 'msg'=>'文件保存失败']));
}

// 4. CSV内容校验（核心：验证表头是否有效）
$handle = fopen($save_path, 'r');
if (!$handle) {
    unlink($save_path); // 删除无效文件
    die(json_encode(['code'=>-1, 'msg'=>'CSV文件损坏，无法读取']));
}
$header = fgetcsv($handle); // 读取第一行表头
fclose($handle);
// 校验表头是否包含核心列（根据你的CSV格式调整，示例：至少有4列）
if (!isset($header[0], $header[1], $header[2], $header[4])) {
    unlink($save_path); // 删除无效文件
    die(json_encode(['code'=>-1, 'msg'=>'CSV格式错误：缺少核心列（商品编码/名称/SKU/图片链接）']));
}

// 5. SQL预处理（防注入）插入任务
$now = date('Y-m-d H:i:s');
$stmt = $conn->prepare("INSERT INTO analysis (
    user_id, keywords, file_name, status, created_at, step, result_status, finish_at
) VALUES (?, ?, ?, 0, ?, '等待后台处理', 0, '')");
// 绑定参数：i=整数，s=字符串（顺序：user_id, keywords_str, save_filename, now）
$stmt->bind_param("isss", $user_id, $keywords_str, $save_filename, $now);
$stmt->execute();
$task_id = $stmt->insert_id;
$stmt->close();

// 6. 异步执行处理脚本
$php_path = '/usr/bin/php'; // 宝塔默认PHP路径，若不对可在phpinfo()中查
$script_path = __DIR__ . '/process_task.php';
$cmd = "$php_path $script_path $task_id > /dev/null 2>&1 &";
exec($cmd);

$conn->close();
die(json_encode(['code'=>0, 'msg'=>'任务提交成功', 'task_id'=>$task_id]));
?>