<?php
session_start();
require '../config.php';
if($_POST){
    $username = $_POST['username'];
    $password = pwd($_POST['password']);
    $res = $conn->query("SELECT * FROM admin WHERE username='$username' AND password='$password'");
    if($res->num_rows>0){
        $_SESSION['admin_id'] = 1;
        header('Location:index.php');
    }else{
        alert('账号密码错误');
    }
}
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <title>后台登录</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100 flex items-center justify-center min-h-screen">
<div class="bg-white p-8 rounded-lg shadow w-96">
    <h2 class="text-xl font-bold text-center mb-6">后台登录</h2>
    <form method="post">
        <div class="mb-4">
            <label>管理员账号</label>
            <input type="text" name="username" class="w-full border p-2 rounded mt-1" required>
        </div>
        <div class="mb-4">
            <label>密码</label>
            <input type="password" name="password" class="w-full border p-2 rounded mt-1" required>
        </div>
        <button type="submit" class="w-full bg-blue-600 text-white py-2 rounded">登录</button>
    </form>
</div>
</body>
</html>