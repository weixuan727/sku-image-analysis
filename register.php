<?php
session_start();
require './config.php';
if($_POST){
    $username = $_POST['username'];
    $password = pwd($_POST['password']);
    $card = trim($_POST['card']);
    
    // 验证卡密
    $card_res = $conn->query("SELECT * FROM card WHERE code='$card' AND is_use=0");
    if($card_res->num_rows==0) alert('卡密无效或已使用');
    
    // 验证账号
    $user_res = $conn->query("SELECT * FROM user WHERE username='$username'");
    if($user_res->num_rows>0) alert('账号已存在');
    
    // 注册用户
    $conn->query("INSERT INTO user (username,password,card) VALUES ('$username','$password','$card')");
    // 标记卡密已使用
    $user_id = $conn->insert_id;
    $conn->query("UPDATE card SET is_use=1,user_id=$user_id,use_time=NOW() WHERE code='$card'");
    
    alert('注册成功，请登录','login.php');
}
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <title>用户注册</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100 flex items-center justify-center min-h-screen">
<div class="bg-white p-8 rounded-lg shadow w-96">
    <h2 class="text-xl font-bold text-center mb-6">用户注册（需卡密）</h2>
    <form method="post">
        <div class="mb-4">
            <label>账号</label>
            <input type="text" name="username" class="w-full border p-2 rounded mt-1" required>
        </div>
        <div class="mb-4">
            <label>密码</label>
            <input type="password" name="password" class="w-full border p-2 rounded mt-1" required>
        </div>
        <div class="mb-4">
            <label>激活卡密</label>
            <input type="text" name="card" class="w-full border p-2 rounded mt-1" required>
        </div>
        <button type="submit" class="w-full bg-green-600 text-white py-2 rounded">注册</button>
        <div class="text-center mt-4">
            <a href="login.php" class="text-blue-500">已有账号？去登录</a>
        </div>
    </form>
</div>
</body>
</html>