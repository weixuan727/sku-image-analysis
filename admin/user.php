<?php require 'header.php';
// 删除用户
if($_GET['act']=='del' && $_GET['id']){
    $id = (int)$_GET['id'];
    $conn->query("DELETE FROM user WHERE id=$id");
    alert('删除成功','user.php');
} ?>
    <h2 class="text-xl font-bold mb-4">用户管理</h2>
    <table class="w-full border-collapse">
        <tr class="bg-gray-100"><th class="border p-2">ID</th><th class="border p-2">用户名</th><th class="border p-2">激活卡密</th><th class="border p-2">注册时间</th><th class="border p-2">操作</th></tr>
        <?php $res = $conn->query("SELECT * FROM user ORDER BY id DESC"); while($row=$res->fetch_assoc()){ ?>
        <tr>
            <td class="border p-2"><?=$row['id']?></td>
            <td class="border p-2"><?=$row['username']?></td>
            <td class="border p-2"><?=$row['card']?></td>
            <td class="border p-2"><?=$row['create_time']?></td>
            <td class="border p-2"><a href="?act=del&id=<?=$row['id']?>" class="text-red-500" onclick="return confirm('确定删除？')">删除</a></td>
        </tr>
        <?php } ?>
    </table>
</div>
</body>
</html>