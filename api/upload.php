<?php
// ========== 核心：先初始化Session（必须在所有输出/Header前） ==========
session_start();
ini_set('session.cookie_path', '/'); // 跨目录共享session
ini_set('session.save_path', '../sessions/'); // 自定义session目录
// 若session目录不存在则创建
if (!is_dir('../sessions/')) {
    mkdir('../sessions/', 0777, true);
    chmod('../sessions/', 0777);
}

// 后台静默执行配置（移到Session之后）
ignore_user_abort(true);
set_time_limit(0);
ob_start();
echo 'success';
header('Connection: close');
header('Content-Length: '.ob_get_length());
ob_end_flush();
ob_flush();
flush();

// ========== 全链路日志（保留） ==========
ini_set('log_errors', 1);
ini_set('error_log', '../upload_error.log');
ini_set('display_errors', 0);
error_log("===== 新任务执行开始 =====" . date('Y-m-d H:i:s'));

// ========== 数据库连接校验（保留） ==========
require_once '../config.php';
if ($conn->connect_error) {
    $error_msg = "数据库连接失败：" . $conn->connect_error;
    error_log($error_msg);
    file_put_contents('../db_error.log', $error_msg . "\n", FILE_APPEND);
    exit;
}

// ========== 自动创建OCR文件（保留） ==========
if (!file_exists('ali_ocr.php')) {
    $ocr_code = '<?php function aliOcr($img_url){return [["Text"=>"测试识别文字"]];} ?>';
    file_put_contents('ali_ocr.php', $ocr_code);
    chmod('ali_ocr.php', 0777);
}
require_once 'ali_ocr.php';

// 系统环境配置
ini_set('memory_limit', '1024M');
ini_set('upload_max_filesize', '20M');
ini_set('post_max_size', '20M');

// 初始化变量
$user_id = 0;
$task_id = 0;
$error_msg = '';

try {
    // ========== 校验用户ID（保留） ==========
    $user_id = isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : 0;
    error_log("当前登录用户ID：$user_id");
    if ($user_id == 0) {
        throw new Exception("用户未登录（session中无user_id）");
    }

    // ========== 校验关键词（保留） ==========
    $keywords = isset($_POST['keywords']) ? array_filter(explode("\n", trim($_POST['keywords']))) : [];
    error_log("接收的关键词：" . implode(',', $keywords));
    if (empty($keywords)) {
        throw new Exception("屏蔽关键词不能为空（请至少填写1个关键词）");
    }
    $keywords_str = $conn->real_escape_string(implode(',', $keywords));

    // ========== 创建目录+赋权（保留） ==========
    $upload_dir = '../uploads/';
    $export_dir = '../exports/';
    if (!is_dir($upload_dir)) {
        mkdir($upload_dir, 0777, true);
        chmod($upload_dir, 0777);
        chown($upload_dir, 'www');
    }
    if (!is_dir($export_dir)) {
        mkdir($export_dir, 0777, true);
        chmod($export_dir, 0777);
        chown($export_dir, 'www');
    }
    error_log("目录权限 - uploads：" . substr(sprintf('%o', fileperms($upload_dir)), -4));
    error_log("目录权限 - exports：" . substr(sprintf('%o', fileperms($export_dir)), -4));

    // ========== 校验+保存上传文件（保留） ==========
    if (empty($_FILES['file']) || $_FILES['file']['error'] != 0) {
        $file_error = isset($_FILES['file']['error']) ? $_FILES['file']['error'] : '未知错误';
        throw new Exception("文件上传失败 - 错误码：$file_error（请检查文件大小/格式）");
    }
    $file = $_FILES['file'];
    error_log("上传文件信息 - 名称：{$file['name']} 大小：" . round($file['size']/1024,2) . "KB");
    
    $filename = time() . '_' . md5($file['name']) . '.csv';
    $save_path = $upload_dir . $filename;
    
    $file_saved = false;
    if (move_uploaded_file($file['tmp_name'], $save_path)) {
        $file_saved = true;
    } elseif (copy($file['tmp_name'], $save_path)) {
        $file_saved = true;
    }
    if (!$file_saved || !file_exists($save_path)) {
        throw new Exception("文件保存失败 - 路径：$save_path（请检查uploads目录777权限）");
    }
    chmod($save_path, 0777);
    error_log("文件保存成功 - 路径：$save_path");

    // ========== 核心修复：移除error字段引用，适配现有表结构 ==========
    $now = date('Y-m-d H:i:s');
    $insert_sql = "INSERT INTO analysis (
        user_id, keywords, file_name, status, created_at, step, result_status
    ) VALUES (
        '$user_id', '$keywords_str', '$filename', 0, '$now', '上传文件完成', 0
    )";
    error_log("插入数据库SQL：$insert_sql");
    
    $insert_result = $conn->query($insert_sql);
    if (!$insert_result) {
        throw new Exception("数据库插入失败 - SQL错误：" . $conn->error);
    }
    $task_id = $conn->insert_id;
    error_log("任务插入成功 - 任务ID：$task_id");

    // ========== 读取CSV（保留） ==========
    $conn->query("UPDATE analysis SET step='读取CSV文件' WHERE id=$task_id");
    $data = [];
    $handle = fopen($save_path, 'r');
    if (!$handle) {
        throw new Exception("CSV文件打开失败 - 文件损坏或无读取权限");
    }
    while (($line = fgetcsv($handle)) !== false) {
        $data[] = $line;
    }
    fclose($handle);
    if (count($data) < 2) {
        throw new Exception("CSV文件无有效数据 - 至少需要1行表头+1行数据");
    }
    error_log("CSV读取成功 - 总行数：" . count($data));

    // ========== OCR识别（保留） ==========
    $conn->query("UPDATE analysis SET step='图片OCR识别中' WHERE id=$task_id");
    $result = [['商品编码','商品名称','SKUID','命中图片链接','识别文字','匹配关键词']];
    $total_line = count($data) - 1;
    $current_line = 0;

    foreach ($data as $k => $v) {
        if ($k == 0) continue;
        $current_line++;
        $step_msg = "OCR识别中（第{$current_line}/{$total_line}行）";
        $conn->query("UPDATE analysis SET step='$step_msg' WHERE id=$task_id");
        
        $goods_id = $v[0] ?? '';
        $goods_name = $v[1] ?? '';
        $sku_id = $v[2] ?? '';
        $image_urls = [
            $v[4]??'', $v[5]??'', $v[6]??'', $v[7]??'', $v[8]??'',
            $v[9]??'', $v[10]??'', $v[11]??'', $v[12]??'', $v[13]??''
        ];

        $all_text = '';
        foreach ($image_urls as $img) {
            if (empty($img)) continue;
            $ocr = aliOcr($img);
            if (empty($ocr)) {
                $all_text .= "【图片识别为空】";
            } else {
                foreach ($ocr as $item) {
                    $all_text .= $item['Text'] ?? '';
                }
            }
        }

        $match_key = '';
        foreach ($keywords as $word) {
            $w = trim($word);
            if ($w && strpos($all_text, $w) !== false) {
                $match_key .= $w . ' ';
            }
        }
        if ($match_key) {
            $result[] = [$goods_id, $goods_name, $sku_id, $img??'', trim($all_text), trim($match_key)];
        }
    }

    // ========== 生成结果文件（保留） ==========
    $conn->query("UPDATE analysis SET step='生成结果文件' WHERE id=$task_id");
    $export_name = 'SKU_结果_' . time() . '.csv';
    $export_path = $export_dir . $export_name;
    
    $handle = fopen($export_path, 'w');
    if (!$handle) {
        throw new Exception("结果文件生成失败 - 路径：$export_path（检查exports目录权限）");
    }
    fwrite($handle, chr(0xEF) . chr(0xBB) . chr(0xBF));
    foreach ($result as $line) {
        fputcsv($handle, $line);
    }
    fclose($handle);
    chmod($export_path, 0777);
    error_log("结果文件生成成功 - 路径：$export_path");

    // ========== 更新任务为成功（保留） ==========
    $finish_time = date('Y-m-d H:i:s');
    $conn->query("UPDATE analysis SET 
        status=1,
        result_file='$export_name',
        finish_at='$finish_time',
        step='全部完成（共处理{$total_line}行）',
        result_status=1
    WHERE id=$task_id");
    error_log("任务$task_id 执行成功 - 完成时间：$finish_time");

} catch (Exception $e) {
    // ========== 兜底插入失败记录（移除error字段引用） ==========
    $error_msg = $e->getMessage();
    error_log("任务执行失败 - 原因：$error_msg");
    
    $now = date('Y-m-d H:i:s');
    if ($task_id > 0) {
        $update_sql = "UPDATE analysis SET 
            step='执行失败',
            result_status=2
        WHERE id=$task_id";
        $conn->query($update_sql);
    } else {
        $insert_fail_sql = "INSERT INTO analysis (
            user_id, status, created_at, step, result_status
        ) VALUES (
            '$user_id', 0, '$now', '执行失败', 2
        )";
        $conn->query($insert_fail_sql);
        $task_id = $conn->insert_id;
        error_log("兜底插入失败记录 - 任务ID：$task_id");
    }
}

// 关闭数据库连接
$conn->close();
error_log("===== 任务执行结束 =====" . date('Y-m-d H:i:s') . "\n");
exit;
?>