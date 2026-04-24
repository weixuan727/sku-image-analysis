<?php require 'header.php';
// 生成卡密
if($_GET['act']=='create'){
    $num = min((int)$_GET['num'], 100); // 限制最多生成100个
    for($i=0;$i<$num;$i++){
        $code = strtoupper(substr(md5(uniqid().mt_rand()),0,16));
        $conn->query("INSERT INTO card (code) VALUES ('$code')");
    }
    alert('生成成功！','card.php');
}
?>
    <h2 class="text-xl font-bold mb-4">卡密管理</h2>
    <div class="mb-4">
        <a href="?act=create&num=10" class="bg-green-600 text-white px-4 py-2 rounded mr-2">生成10个卡密</a>
        <a href="?act=create&num=50" class="bg-green-600 text-white px-4 py-2 rounded">生成50个卡密</a>
    </div>
    <table class="w-full border-collapse">
        <tr class="bg-gray-100"><th class="border p-2">卡密</th><th class="border p-2">状态</th><th class="border p-2">创建时间</th></tr>
        <?php $res = $conn->query("SELECT * FROM card ORDER BY id DESC LIMIT 200"); while($row=$res->fetch_assoc()){ ?>
        <tr>
            <td class="border p-2"><?=$row['code']?></td>
            <td class="border p-2"><?=$row['is_use']?'<span class="text-red-500">已使用</span>':'<span class="text-green-500">未使用</span>'?></td>
            <td class="border p-2"><?=$row['create_time']?></td>
        </tr>
        <?php } ?>
    </table>
</div>
</body>
</html>