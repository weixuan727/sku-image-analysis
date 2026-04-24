<?php
// 清理7天前的文件
$expire_time = time() - 7 * 24 * 3600; // 7天前的时间戳

// 定义要清理的目录
$dirs = [
    './uploads/',
    './exports/',
    './task_logs/'
];

// 清理函数
function clean_dir($dir, $expire_time) {
    if (!is_dir($dir)) return;
    $files = glob($dir . '*');
    foreach ($files as $file) {
        if (is_file($file) && filemtime($file) < $expire_time) {
            unlink($file);
            echo "已删除：{$file}\n";
        }
    }
}

// 执行清理
foreach ($dirs as $dir) {
    clean_dir($dir, $expire_time);
}

echo "清理完成！";
?>