<?php require 'header.php'; ?>
    <h2 class="text-lg font-bold mb-4"><i class="fas fa-tachometer-alt mr-2"></i>控制台概况</h2>
    <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
        <?php
        $user_count = $conn->query("SELECT COUNT(*) as num FROM user")->fetch_assoc()['num'];
        $card_count = $conn->query("SELECT COUNT(*) as num FROM card")->fetch_assoc()['num'];
        $card_use = $conn->query("SELECT COUNT(*) as num FROM card WHERE is_use=1")->fetch_assoc()['num'];
        $analysis_count = $conn->query("SELECT COUNT(*) as num FROM analysis")->fetch_assoc()['num'];
        ?>
        <div class="p-4 bg-blue-50 border border-blue-100 rounded"><p class="text-sm text-gray-500">总用户数</p><p class="text-2xl font-bold text-blue-600"><?=$user_count?></p></div>
        <div class="p-4 bg-green-50 border border-green-100 rounded"><p class="text-sm text-gray-500">总卡密数</p><p class="text-2xl font-bold text-green-600"><?=$card_count?></p></div>
        <div class="p-4 bg-yellow-50 border border-yellow-100 rounded"><p class="text-sm text-gray-500">已使用卡密</p><p class="text-2xl font-bold text-yellow-600"><?=$card_use?></p></div>
        <div class="p-4 bg-purple-50 border border-purple-100 rounded"><p class="text-sm text-gray-500">分析记录</p><p class="text-2xl font-bold text-purple-600"><?=$analysis_count?></p></div>
    </div>
    <div class="mt-6 p-4 bg-gray-50 rounded">
        <h3 class="font-bold mb-3">快捷操作</h3>
        <a href="config.php" class="inline-block bg-blue-600 text-white px-4 py-2 rounded mr-2"><i class="fas fa-cog mr-1"></i>配置阿里云密钥</a>
        <a href="card.php" class="inline-block bg-green-600 text-white px-4 py-2 rounded"><i class="fas fa-key mr-1"></i>生成激活卡密</a>
    </div>
</div>
</body>
</html>