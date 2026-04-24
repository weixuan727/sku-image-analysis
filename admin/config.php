<?php require 'header.php'; if($_POST){
    $ali_key = safe_str($_POST['ali_key']);
    $ali_secret = safe_str($_POST['ali_secret']);
    $notice = safe_str($_POST['notice']);
    $conn->query("UPDATE config SET ali_key='$ali_key',ali_secret='$ali_secret',notice='$notice' WHERE id=1");
    alert('保存成功','config.php');
} ?>
    <h2 class="text-xl font-bold mb-4">系统配置</h2>
    <form method="post">
        <div class="mb-4"><label>阿里云AccessKey ID</label><input type="text" name="ali_key" value="<?=$config['ali_key']?>" class="w-full border p-2 rounded mt-1"></div>
        <div class="mb-4"><label>阿里云AccessKey Secret</label><input type="text" name="ali_secret" value="<?=$config['ali_secret']?>" class="w-full border p-2 rounded mt-1"></div>
        <div class="mb-4"><label>系统公告</label><textarea name="notice" rows="4" class="w-full border p-2 rounded mt-1"><?=$config['notice']?></textarea></div>
        <button type="submit" class="bg-blue-600 text-white px-6 py-2 rounded">保存配置</button>
    </form>
</div>
</body>
</html>