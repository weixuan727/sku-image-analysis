<?php
session_start();
require '../config.php';
// 强制管理员登录验证
if(!isset($_SESSION['admin_id'])){
    header('Location:login.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <title>SKU分析系统 - 管理后台</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
</head>
<body class="bg-gray-100 min-h-screen">
<!-- 统一后台导航栏 -->
<nav class="bg-white shadow-lg p-4">
    <div class="max-w-6xl mx-auto flex justify-between items-center">
        <h1 class="text-xl font-bold text-blue-600">SKU数据分析系统</h1>
        <div class="flex space-x-4">
            <a href="index.php" class="text-gray-600 hover:text-blue-600">控制台</a>
            <a href="config.php" class="text-gray-600 hover:text-blue-600">系统配置</a>
            <a href="card.php" class="text-gray-600 hover:text-blue-600">卡密管理</a>
            <a href="user.php" class="text-gray-600 hover:text-blue-600">用户管理</a>
            <a href="analysis.php" class="text-gray-600 hover:text-blue-600">分析记录</a>
            <a href="logout.php" class="text-red-500">退出登录</a>
        </div>
    </div>
</nav>
<!-- 导航结束 -->
<div class="max-w-6xl mx-auto mt-8 p-6 bg-white rounded-lg shadow">