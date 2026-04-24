<?php
// 仅依赖后台原生登录验证，永不退出
require 'header.php';

// 删除任务（防注入）
if (isset($_GET['del']) && is_numeric($_GET['del'])) {
    $id = (int)$_GET['del'];
    $conn->query("DELETE FROM analysis WHERE id = $id");
    header("Location: analysis.php");
    exit;
}

// 查询所有任务（最新的在最上面）
$list = $conn->query("SELECT * FROM analysis ORDER BY id DESC");
?>

<h2 class="text-lg font-bold mb-4"><i class="fas fa-chart-bar mr-2"></i>分析任务记录管理</h2>

<div class="overflow-x-auto bg-white rounded shadow p-6">
    <table class="w-full border-collapse text-sm">
        <tr class="bg-gray-100">
            <th class="border p-2">ID</th>
            <th class="border p-2">用户ID</th>
            <th class="border p-2">屏蔽关键词</th>
            <th class="border p-2">提交时间</th>
            <th class="border p-2">任务状态</th>
            <th class="border p-2">当前执行步骤</th>
            <th class="border p-2">错误详情</th>
            <th class="border p-2">操作</th>
        </tr>
        <?php if($list->num_rows == 0): ?>
        <tr>
            <td class="border p-2 text-center" colspan="8">暂无分析任务记录</td>
        </tr>
        <?php else: ?>
        <?php while ($row = $list->fetch_assoc()) {
            $created = $row['created_at'] ?? '未记录';
            $step = $row['step'] ?? '等待开始';
            $error = $row['error'] ?? '无';

            // 状态样式（直观区分）
            if($row['result_status'] == 1){
                $status = '<span class="text-green-600 font-bold">✅ 分析成功</span>';
            }elseif($row['result_status'] == 2){
                $status = '<span class="text-red-600 font-bold">❌ 分析失败</span>';
            }else{
                $status = '<span class="text-blue-600 font-bold">🔄 分析中</span>';
            }
        ?>
        <tr>
            <td class="border p-2 text-center"><?= $row['id'] ?></td>
            <td class="border p-2 text-center"><?= $row['user_id'] ?></td>
            <td class="border p-2"><?= nl2br(str_replace(',', "\n", $row['keywords'])) ?></td>
            <td class="border p-2 text-center"><?= $created ?></td>
            <td class="border p-2 text-center"><?= $status ?></td>
            <td class="border p-2 text-center"><?= $step ?></td>
            <td class="border p-2 text-red-500 text-sm"><?= $error ?></td>
            <td class="border p-2 text-center">
                <?php if ($row['result_status'] == 1 && $row['result_file']) { ?>
                    <a href="../exports/<?= $row['result_file'] ?>" class="text-blue-600 mr-2" target="_blank">
                        <i class="fas fa-download"></i> 下载结果
                    </a>
                <?php } ?>
                <a href="?del=<?= $row['id'] ?>" class="text-red-600" onclick="return confirm('确定删除该记录？删除后无法恢复！')">
                    <i class="fas fa-trash"></i> 删除
                </a>
            </td>
        </tr>
        <?php } ?>
        <?php endif; ?>
    </table>
</div>

</div>
</body>
</html>