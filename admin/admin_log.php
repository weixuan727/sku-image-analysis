<?php
session_start();
require '../config.php';
// 简单管理员鉴权，按你后台逻辑自行替换
if(!isset($_SESSION['admin'])){
    header('Location: login.php');
    exit;
}

// 删除记录
if(isset($_GET['del'])){
    $id = (int)$_GET['del'];
    $conn->query("DELETE FROM analysis WHERE id = $id");
    header('Location: admin_log.php');
    exit;
}

// 列表倒序 最新在上
$list = $conn->query("
    SELECT * FROM analysis 
    ORDER BY id DESC
");
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
<meta charset="utf-8">
<title>后台-分析任务记录</title>
<style>
body{font-size:14px;background:#f5f5f5;}
.box{width:95%;margin:20px auto;background:#fff;padding:20px;}
table{width:100%;border-collapse:collapse;}
th,td{border:#eee 1px solid;padding:8px 10px;text-align:center;}
th{background:#f8f8f8;}
.red{color:red;}
.green{color:green;}
.blue{color:#0066cc;}
.gray{color:#999;}
a{text-decoration:none;}
</style>
</head>
<body>
<div class="box">
    <h3>分析任务全局记录</h3>
    <table>
        <tr>
            <th>ID</th>
            <th>用户ID</th>
            <th>拦截关键词</th>
            <th>提交时间</th>
            <th>完成时间</th>
            <th>耗时</th>
            <th>任务状态</th>
            <th>源文件</th>
            <th>结果文件</th>
            <th>操作</th>
        </tr>
        <?php while($row = $list->fetch_assoc()):
            $ctime = $row['created_at'] ?? '';
            $ftime = $row['finish_at'] ?? '';
            // 计算耗时
            $useTime = '-';
            if(!empty($ctime) && !empty($ftime)){
                $s1 = strtotime($ctime);
                $s2 = strtotime($ftime);
                $useTime = round(($s2 - $s1)).' 秒';
            }
        ?>
        <tr>
            <td><?= $row['id'] ?></td>
            <td><?= $row['user_id'] ?></td>
            <td><?= $row['keywords'] ?></td>
            <td><?= $ctime ?></td>
            <td><?= $ftime ?: '<span class="gray">—</span>' ?></td>
            <td><?= $useTime ?></td>
            <td>
                <?php if($row['status'] == 0): ?>
                    <span class="blue">🔄 正在分析</span>
                <?php else: ?>
                    <span class="green">✅ 分析完成</span>
                <?php endif; ?>
            </td>
            <td class="gray"><?= $row['file_name'] ?></td>
            <td>
                <?php if($row['status'] == 1 && !empty($row['result_file'])): ?>
                    <a href="../exports/<?= $row['result_file'] ?>" target="_blank" class="blue">下载</a>
                <?php else: ?>
                    <span class="gray">无</span>
                <?php endif; ?>
            </td>
            <td>
                <a href="?del=<?= $row['id'] ?>" onclick="return confirm('确定删除该记录？')" class="red">删除</a>
            </td>
        </tr>
        <?php endwhile; ?>
    </table>
</div>
</body>
</html>