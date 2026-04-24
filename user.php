<?php
session_start();
require './config.php';
// 未登录则跳转登录页
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}
$user_id = (int)$_SESSION['user_id'];
// 查询当前用户的分析记录（预处理防注入）
$stmt = $conn->prepare("SELECT * FROM analysis WHERE user_id=? ORDER BY id DESC");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$list = $stmt->get_result();

// 关键词格式化函数（带数量统计）
function format_keywords($keywords_str) {
    // 将数据库里的逗号分隔转为数组（过滤空值）
    $keywords = array_filter(explode(',', $keywords_str));
    $count = count($keywords);
    if (empty($keywords)) return '<span class="text-gray-500">无</span>';
    
    // 转义关键词防XSS
    $keywords = array_map('htmlspecialchars', $keywords);
    
    // 拼接关键词HTML（带折叠逻辑）
    $keywords_html = implode('<br>', $keywords);
    $toggle_id = 'keywords_' . md5($keywords_str); // 唯一ID
    
    // 超过3个关键词则折叠
    if ($count > 3) {
        return <<<HTML
        <div class="keywords-wrap max-h-12 overflow-hidden relative" id="{$toggle_id}_wrap">
            {$keywords_html}
            <button onclick="toggleKeywords('{$toggle_id}')" class="absolute bottom-0 right-0 bg-white/80 text-xs text-blue-600 px-1 py-0.5 rounded-sm hover:text-blue-800">
                查看全部({$count})
            </button>
        </div>
        <style>
            .keywords-wrap.expanded { max-height: none !important; }
            .keywords-wrap.expanded button { display: none; }
        </style>
        HTML;
    } else {
        return $keywords_html;
    }
}
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <title>分析记录 - SKU图片分析系统</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        /* 表格单元格统一样式，防止行高异常 */
        .table-cell {
            vertical-align: top;
            padding: 8px !important;
            line-height: 1.4;
        }
        /* 关键词容器样式 */
        .keywords-wrap {
            max-height: 40px; /* 默认只显示3行左右 */
            overflow: hidden;
            position: relative;
            transition: max-height 0.3s ease;
        }
    </style>
</head>
<body class="bg-gray-100">
<nav class="bg-white shadow p-4">
    <div class="max-w-6xl mx-auto flex justify-between items-center">
        <h1 class="text-xl font-bold text-blue-600">SKU图片分析系统</h1>
        <div>
            <a href="index.php" class="mr-4">图片分析</a>
            <a href="user.php" class="mr-4 font-bold text-blue-600">分析记录</a>
            <a href="logout.php" class="text-red-600">退出登录</a>
        </div>
    </div>
</nav>

<!-- 公告栏 -->
<div class="bg-amber-50 border border-amber-200 w-full py-3 px-4">
    <div class="max-w-7xl mx-auto flex items-center">
        <i class="fas fa-bullhorn text-amber-600 mr-2"></i>
        <p class="text-amber-800 text-sm">
            <strong>系统公告：</strong> 1. 任务进度每5秒自动刷新；2. 分析结果文件仅保留7天；3. 若任务失败请检查CSV格式或图片链接有效性。
        </p>
    </div>
</div>

<div class="max-w-7xl mx-auto mt-6 p-6 bg-white rounded shadow">
    <h2 class="mb-6 font-bold text-lg flex items-center">
        <i class="fas fa-history mr-2 text-blue-600"></i>我的分析记录
        <span class="ml-3 text-sm text-gray-500">共 <?= $list->num_rows ?> 条记录</span>
    </h2>

    <div class="overflow-x-auto">
        <table class="w-full border-collapse">
            <thead>
                <tr class="bg-gray-100 text-left">
                    <th class="border p-3 w-16">任务ID</th>
                    <th class="border p-3 w-40">屏蔽关键词</th> <!-- 合理宽度，适配多关键词 -->
                    <th class="border p-3 w-32">提交时间</th>
                    <th class="border p-3 w-32">完成时间</th>
                    <th class="border p-3 w-24">实际用时</th>
                    <th class="border p-3 w-24">执行状态</th>
                    <th class="border p-3 w-48">执行进度</th>
                    <th class="border p-3 w-20">操作</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($list->num_rows == 0): ?>
                <tr>
                    <td class="border p-3 text-center table-cell" colspan="8">暂无分析记录，请先提交分析任务</td>
                </tr>
                <?php else: ?>
                <?php while ($row = $list->fetch_assoc()): ?>
                <tr class="hover:bg-gray-50">
                    <td class="border table-cell"><?= $row['id'] ?></td>
                    <!-- 优化后的关键词列（折叠+自适应） -->
                    <td class="border table-cell text-sm text-gray-700">
                        <?= format_keywords($row['keywords']) ?>
                    </td>
                    <td class="border table-cell text-sm"><?= $row['created_at'] ?? '未记录' ?></td>
                    <td class="border table-cell text-sm">
                        <?= $row['finish_at'] ?: ($row['result_status'] == 2 ? '执行失败' : '处理中') ?>
                    </td>
                    <td class="border table-cell text-sm">
                        <?php if ($row['used_time'] > 0): ?>
                            <?= $row['used_time'] ?> 秒
                            <?php if ($row['used_time'] >= 60): ?>
                                (≈ <?= round($row['used_time']/60, 1) ?> 分钟)
                            <?php endif; ?>
                        <?php else: ?>
                            <?= $row['result_status'] == 0 ? '处理中' : '无' ?>
                        <?php endif; ?>
                    </td>
                    <td class="border table-cell">
                        <?php if ($row['result_status'] == 1): ?>
                        <span class="text-green-600 flex items-center">
                            <i class="fas fa-check-circle mr-1"></i>分析完成
                        </span>
                        <?php elseif ($row['result_status'] == 2): ?>
                        <span class="text-red-600 flex items-center">
                            <i class="fas fa-times-circle mr-1"></i>分析失败
                        </span>
                        <?php else: ?>
                        <span class="text-blue-600 flex items-center">
                            <i class="fas fa-spinner fa-spin mr-1"></i>分析中
                        </span>
                        <?php endif; ?>
                    </td>
                    <!-- 进度条区域 -->
                    <td class="border table-cell">
                        <div class="w-full bg-gray-200 rounded-full h-2.5 mb-1">
                            <div class="bg-blue-600 h-2.5 rounded-full" style="width: <?= $row['progress'] ?? 0 ?>%"></div>
                        </div>
                        <div class="text-xs"><?= htmlspecialchars($row['step'] ?? '未开始') ?>（<?= $row['progress'] ?? 0 ?>%）</div>
                    </td>
                    <!-- 下载链接 -->
                    <td class="border table-cell">
                        <?php if ($row['result_status'] == 1 && $row['result_file']): ?>
                        <a href="download.php?file=<?= htmlspecialchars($row['result_file']) ?>" 
                           class="text-blue-600 hover:text-blue-800 flex items-center text-sm" target="_blank">
                            <i class="fas fa-download mr-1"></i>下载
                        </a>
                        <?php else: ?>
                        <span class="text-gray-400 text-sm">无文件</span>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endwhile; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- 折叠/展开关键词的脚本 -->
<script>
// 切换关键词折叠状态
function toggleKeywords(toggleId) {
    const wrap = document.getElementById(`${toggleId}_wrap`);
    wrap.classList.toggle('expanded');
    const btn = wrap.querySelector('button');
    if (wrap.classList.contains('expanded')) {
        btn.textContent = '收起';
    } else {
        const count = btn.textContent.match(/\((\d+)\)/)[1];
        btn.textContent = `查看全部(${count})`;
    }
}

// 每5秒自动刷新进度
setInterval(function() {
    window.location.reload();
}, 5000);
</script>
</body>
</html>