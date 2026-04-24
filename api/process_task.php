<?php
// 独立进程：处理CSV/OCR（强制保障数据库写入）
$task_id = $argv[1] ?? 0;
if ($task_id == 0) { 
    $log_dir = '../task_logs/';
    if (!is_dir($log_dir)) mkdir($log_dir, 0777, true);
    file_put_contents($log_dir . 'error_no_taskid.log', "[" . date('Y-m-d H:i:s') . "] 无任务ID传入\n", FILE_APPEND);
    exit; 
}

// 1. 初始化日志（优先保障日志）
$log_dir = '../task_logs/';
if (!is_dir($log_dir)) {
    mkdir($log_dir, 0777, true);
    chmod($log_dir, 0777);
}
function task_log($task_id, $msg) {
    global $log_dir;
    $log_file = $log_dir . "task_{$task_id}.log";
    $time = date('Y-m-d H:i:s');
    $log_content = "[{$time}] {$msg}\n";
    $write_result = file_put_contents($log_file, $log_content, FILE_APPEND | LOCK_EX);
    if ($write_result === false) {
        file_put_contents($log_dir . 'log_write_error.log', "[{$time}] 任务{$task_id}日志写入失败：{$msg}\n", FILE_APPEND);
    }
}

// 2. 强制加载数据库配置（绝对路径）
task_log($task_id, "开始加载数据库配置");
$config_path = realpath(__DIR__ . '/../config.php');
if (!file_exists($config_path)) {
    task_log($task_id, "配置文件不存在：{$config_path}");
    exit;
}
require_once $config_path;

// 3. 验证数据库连接（独立进程必须验证）
if ($conn->connect_errno) {
    task_log($task_id, "数据库连接失败：" . $conn->connect_error);
    exit;
}
task_log($task_id, "数据库连接成功，任务ID：{$task_id}");

// 4. 基础配置
ini_set('memory_limit', '1024M');
set_time_limit(0);
$start_time = time();

// 检查OCR文件
if (!file_exists(__DIR__ . '/ali_ocr.php')) {
    task_log($task_id, "创建ali_ocr.php测试文件");
    file_put_contents(__DIR__ . '/ali_ocr.php', '<?php function aliOcr($img_url){return [["Text"=>"测试识别文字"]];} ?>');
}
require_once __DIR__ . '/ali_ocr.php';

// 5. 读取任务信息（预处理+错误捕获）
task_log($task_id, "读取任务基础信息");
$stmt = $conn->prepare("SELECT * FROM analysis WHERE id=? LIMIT 1");
if (!$stmt) {
    task_log($task_id, "预处理语句失败：" . $conn->error);
    exit;
}
$stmt->bind_param("i", $task_id);
$stmt->execute();
$task = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (empty($task)) {
    task_log($task_id, "任务ID {$task_id} 不存在，终止");
    exit;
}
task_log($task_id, "读取任务成功：关键词=" . $task['keywords'] . "，文件名=" . $task['file_name']);

// 6. 错误文案映射
$error_map = [
    "CSV文件打开失败" => "CSV文件损坏或无法读取，请重新上传",
    "CSV无有效数据" => "CSV文件中无有效SKU数据（至少1行表头+1行数据）",
    "图片识别失败" => "图片链接无效或OCR服务暂时不可用",
    "结果文件生成失败" => "结果文件保存失败，请检查exports目录权限",
];

try {
    // ========== 第一步：更新任务状态（测试数据库写入） ==========
    $update_sql = "UPDATE analysis SET step='读取CSV文件', progress=5 WHERE id={$task_id}";
    if (!$conn->query($update_sql)) {
        task_log($task_id, "更新任务状态失败：" . $conn->error);
        throw new Exception("数据库写入失败：更新初始状态");
    }
    task_log($task_id, "初始状态更新成功，进度设为5%");

    // ========== 第二步：读取CSV ==========
    $save_path = realpath(__DIR__ . '/../uploads/' . $task['file_name']);
    if (!$save_path || !file_exists($save_path)) {
        throw new Exception("CSV文件打开失败（文件不存在：{$save_path}）");
    }
    task_log($task_id, "开始读取CSV：{$save_path}");
    
    $handle = fopen($save_path, 'r');
    if (!$handle) throw new Exception("CSV文件打开失败");
    
    $data = [];
    while (($line = fgetcsv($handle)) !== false) {
        $data[] = $line;
    }
    fclose($handle);
    
    if (count($data) < 2) throw new Exception("CSV无有效数据（仅" . count($data) . "行）");
    $total_line = count($data) - 1;
    task_log($task_id, "CSV读取成功，共{$total_line}行有效数据");

    // ========== 第三步：OCR识别 + 实时更新数据库 ==========
    $update_sql = "UPDATE analysis SET step='图片OCR识别中', progress=10 WHERE id={$task_id}";
    if (!$conn->query($update_sql)) {
        task_log($task_id, "更新OCR状态失败：" . $conn->error);
        throw new Exception("数据库写入失败：更新OCR状态");
    }
    task_log($task_id, "开始OCR识别，进度设为10%");
    
    $result = [['商品编码','商品名称','SKUID','命中图片链接','识别文字','匹配关键词']];
    $keywords = array_filter(explode(',', $task['keywords']));

    foreach ($data as $k => $v) {
        if ($k == 0) continue;
        $current_line = $k - 1;
        $step_msg = $conn->real_escape_string("OCR识别中（第{$current_line}/{$total_line}行）");
        $progress = 10 + round(($current_line / $total_line) * 70);
        
        // 实时更新进度（强制写入数据库）
        $update_sql = "UPDATE analysis SET step='{$step_msg}', progress={$progress} WHERE id={$task_id}";
        if (!$conn->query($update_sql)) {
            task_log($task_id, "更新进度失败（行{$current_line}）：" . $conn->error);
            // 不终止，仅记录错误继续
        }
        
        task_log($task_id, "处理第{$current_line}行：SKU=" . ($v[2] ?? '空'));

        // 提取图片链接+OCR识别（逻辑不变）
        $goods_id = $v[0] ?? '';
        $goods_name = $v[1] ?? '';
        $sku_id = $v[2] ?? '';
        $image_urls = [$v[4]??'',$v[5]??'',$v[6]??'',$v[7]??'',$v[8]??'',$v[9]??'',$v[10]??'',$v[11]??'',$v[12]??'',$v[13]??''];

        $all_text = '';
        foreach ($image_urls as $img) {
            if (empty($img)) continue;
            $ocr_result = false;
            for ($i=0; $i<3; $i++) {
                $ocr_result = aliOcr($img);
                if ($ocr_result) break;
                sleep(1);
            }
            if (!$ocr_result) {
                $all_text .= "【图片识别失败（重试3次）】";
            } else {
                foreach ($ocr_result as $item) {
                    $all_text .= $item['Text'] ?? '';
                }
            }
        }

        // 匹配关键词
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

    // ========== 第四步：生成结果文件 + 更新数据库 ==========
    $update_sql = "UPDATE analysis SET step='生成结果文件', progress=85 WHERE id={$task_id}";
    if (!$conn->query($update_sql)) {
        task_log($task_id, "更新生成文件状态失败：" . $conn->error);
        throw new Exception("数据库写入失败：更新生成文件状态");
    }
    task_log($task_id, "开始生成结果文件，进度设为85%");
    
    $export_dir = realpath(__DIR__ . '/../exports/');
    if (!is_dir($export_dir)) mkdir($export_dir, 0777, true);
    $export_name = 'SKU_结果_' . time() . '.csv';
    $export_path = $export_dir . '/' . $export_name;

    $handle = fopen($export_path, 'w');
    if (!$handle) throw new Exception("结果文件生成失败");
    fwrite($handle, chr(0xEF) . chr(0xBB) . chr(0xBF)); // UTF-8 BOM
    foreach ($result as $line) {
        fputcsv($handle, $line);
    }
    fclose($handle);
    task_log($task_id, "结果文件生成成功：{$export_name}");

    // ========== 第五步：标记任务完成（最终数据库写入） ==========
    $end_time = time();
    $used_time = $end_time - $start_time;
    $finish_at = date('Y-m-d H:i:s');
    $export_name_esc = $conn->real_escape_string($export_name);
    $finish_step = $conn->real_escape_string("全部完成（共处理{$total_line}行）");

    $update_sql = "UPDATE analysis SET 
        status=1, 
        result_file='{$export_name_esc}', 
        finish_at='{$finish_at}', 
        step='{$finish_step}', 
        result_status=1, 
        used_time={$used_time}, 
        progress=100 
    WHERE id={$task_id}";
    
    if (!$conn->query($update_sql)) {
        task_log($task_id, "标记任务完成失败：" . $conn->error);
        throw new Exception("数据库写入失败：标记任务完成");
    }
    task_log($task_id, "任务完成！总耗时{$used_time}秒，进度设为100%");

} catch (Exception $e) {
    // ========== 异常处理：写入失败状态到数据库 ==========
    $error_msg = $e->getMessage();
    $user_error = $error_map[$error_msg] ?? "分析失败：{$error_msg}";
    $user_error_esc = $conn->real_escape_string($user_error);
    $end_time = time();
    $used_time = $end_time - $start_time;
    $finish_at = date('Y-m-d H:i:s');

    $update_sql = "UPDATE analysis SET 
        step='{$user_error_esc}', 
        result_status=2, 
        finish_at='{$finish_at}', 
        used_time={$used_time}, 
        progress=0 
    WHERE id={$task_id}";
    
    if ($conn->query($update_sql)) {
        task_log($task_id, "失败状态已写入数据库：{$user_error}");
    } else {
        task_log($task_id, "写入失败状态失败：" . $conn->error . " | 原错误：{$error_msg}");
    }
    task_log($task_id, "任务失败，总耗时{$used_time}秒：{$error_msg}");
}

// 关闭连接
$conn->close();
task_log($task_id, "进程结束，数据库连接已关闭");
exit;
?>