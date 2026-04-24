<?php
session_start();
require './config.php';
if(isset($_SESSION['user_id'])) header('Location:index.php');
if($_POST){
    $username = $_POST['username'];
    $password = pwd($_POST['password']);
    $res = $conn->query("SELECT * FROM user WHERE username='$username' AND password='$password'");
    if($res->num_rows>0){
        $row = $res->fetch_assoc();
        $_SESSION['user_id'] = $row['id'];
        $_SESSION['username'] = $row['username'];
        alert('登录成功','index.php');
    }else{
        alert('账号或密码错误');
    }
}
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <title>用户登录</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100 flex items-center justify-center min-h-screen">
<div class="bg-white p-8 rounded-lg shadow w-96">
    <h2 class="text-xl font-bold text-center mb-6">用户登录</h2>
    <form method="post">
        <div class="mb-4">
            <label>账号</label>
            <input type="text" name="username" class="w-full border p-2 rounded mt-1" required>
        </div>
        <div class="mb-4">
            <label>密码</label>
            <input type="password" name="password" class="w-full border p-2 rounded mt-1" required>
        </div>
        <button type="submit" class="w-full bg-blue-600 text-white py-2 rounded">登录</button>
        <div class="text-center mt-4">
            <a href="register.php" class="text-blue-500">没有账号？注册（需卡密）</a>
        </div>
    </form>
</div>
</body>
</html>