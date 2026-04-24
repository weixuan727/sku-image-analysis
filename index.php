<?php
session_start();
// 未登录则跳转到登录页
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SKU图片分析 - 首页</title>
    <!-- 引入TailwindCSS -->
    <script src="https://cdn.tailwindcss.com"></script>
    <!-- 引入FontAwesome -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <!-- 引入jQuery -->
    <script src="https://cdn.jsdelivr.net/npm/jquery@3.7.1/dist/jquery.min.js"></script>
</head>
<body class="bg-gray-100 min-h-screen">
    <!-- 导航栏 -->
    <nav class="bg-white shadow-md sticky top-0 z-10">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between h-16">
                <div class="flex items-center">
                    <h1 class="text-xl font-bold text-blue-600 flex items-center">
                        <i class="fas fa-image mr-2"></i>SKU图片分析系统
                    </h1>
                </div>
                <div class="flex items-center space-x-4">
                    <a href="index.php" class="text-blue-600 font-medium flex items-center">
                        <i class="fas fa-home mr-1"></i>首页
                    </a>
                    <a href="user.php" class="text-gray-600 hover:text-blue-600 flex items-center">
                        <i class="fas fa-history mr-1"></i>分析记录
                    </a>
                    <a href="logout.php" class="text-red-600 hover:text-red-800 flex items-center">
                        <i class="fas fa-sign-out-alt mr-1"></i>退出登录
                    </a>
                </div>
            </div>
        </div>
    </nav>

    <!-- 公告栏 -->
    <div class="bg-amber-50 border border-amber-200 w-full py-3 px-4">
        <div class="max-w-7xl mx-auto flex items-center">
            <i class="fas fa-bullhorn text-amber-600 mr-2"></i>
            <p class="text-amber-800 text-sm">
                <strong>系统公告：</strong> 1. 提交任务后请在「分析记录」查看实时进度；2. CSV文件最大支持20MB；3. 分析结果仅保留7天，请及时下载。
            </p>
        </div>
    </div>

    <!-- 主内容区 -->
    <main class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <div class="bg-white rounded-lg shadow-md p-6">
            <h2 class="text-lg font-semibold mb-6 flex items-center text-gray-800">
                <i class="fas fa-cogs mr-2 text-blue-600"></i>上传CSV文件并设置屏蔽关键词
            </h2>
            
            <!-- 表单区域 -->
            <form id="analysisForm" enctype="multipart/form-data" method="POST">
                <!-- 关键词输入框 -->
                <div class="mb-4">
                    <label for="keywords" class="block text-sm font-medium text-gray-700 mb-1">
                        屏蔽关键词（每行一个）
                    </label>
                    <textarea 
                        id="keywords" 
                        name="keywords" 
                        rows="5" 
                        class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                        placeholder="示例：
旗舰
旗舰店
正品
官方"
                        required></textarea>
                    <p class="mt-1 text-xs text-gray-500">提示：每行输入一个需要屏蔽的关键词，系统会识别图片中包含这些关键词的SKU</p>
                </div>

                <!-- CSV文件上传 -->
                <div class="mb-4">
                    <label for="file" class="block text-sm font-medium text-gray-700 mb-1">
                        上传SKU CSV文件
                    </label>
                    <input 
                        type="file" 
                        id="file" 
                        name="file" 
                        accept=".csv"
                        class="w-full text-sm text-gray-500
                            file:mr-4 file:py-2 file:px-4
                            file:rounded-md file:border-0
                            file:text-sm file:font-medium
                            file:bg-blue-50 file:text-blue-700
                            hover:file:bg-blue-100"
                        required>
                    <p class="mt-1 text-xs text-gray-500">提示：仅支持.csv格式文件，文件大小不超过20MB</p>
                </div>

                <!-- 提交按钮 + 加载状态 -->
                <div class="pt-4">
                    <button 
                        type="submit" 
                        id="submitBtn"
                        class="w-full bg-blue-600 hover:bg-blue-700 text-white font-medium py-2 px-4 rounded-md flex items-center justify-center transition-colors duration-200"
                    >
                        <i class="fas fa-play mr-2"></i>开始分析
                    </button>
                </div>
            </form>
        </div>

        <!-- 提示卡片 -->
        <div class="mt-6 bg-blue-50 border border-blue-200 rounded-lg p-4">
            <div class="flex items-start">
                <i class="fas fa-info-circle text-blue-600 mt-0.5 mr-3"></i>
                <div class="text-sm text-blue-800">
                    <p class="font-medium">使用说明</p>
                    <p class="mt-1">1. CSV文件需包含SKU基本信息和图片链接列（第5-14列）</p>
                    <p>2. 提交后系统将在后台异步分析，不会影响网站使用</p>
                    <p>3. 分析完成后可在「分析记录」页面下载结果文件</p>
                    <p>4. 分析耗时取决于文件大小和图片数量，请耐心等待</p>
                </div>
            </div>
        </div>
    </main>

    <!-- 页脚 -->
    <footer class="mt-12 bg-white border-t border-gray-200 py-4">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 text-center text-sm text-gray-500">
            © 2026 SKU图片分析系统 - 异步处理版
        </div>
    </footer>

    <!-- 表单提交逻辑 -->
    <script>
        $(function() {
            // 防止重复提交的标记
            let isSubmitting = false;

            // 表单提交事件
            $("#analysisForm").submit(function(e) {
                e.preventDefault();
                const form = $(this);
                
                // 1. 基础校验
                const keywords = $.trim($("textarea[name='keywords']").val());
                const fileInput = $("input[name='file']")[0];
                const file = fileInput.files.length > 0 ? fileInput.files[0] : null;

                if (!keywords) {
                    alert("请填写至少一个屏蔽关键词！");
                    return;
                }
                if (!file) {
                    alert("请选择需要分析的CSV文件！");
                    return;
                }
                if (file.type !== 'text/csv' && !file.name.endsWith('.csv')) {
                    alert("仅支持.csv格式文件，请重新选择！");
                    return;
                }
                // 校验文件大小（20MB）
                const maxSize = 20 * 1024 * 1024;
                if (file.size > maxSize) {
                    alert(`文件大小超过20MB限制（当前：${(file.size/1024/1024).toFixed(2)}MB），请压缩文件后重试！`);
                    return;
                }

                // 2. 防止重复提交
                if (isSubmitting) {
                    alert("任务正在提交中，请不要重复点击！");
                    return;
                }
                isSubmitting = true;
                $("#submitBtn")
                    .attr("disabled", true)
                    .html('<i class="fas fa-spinner fa-spin mr-2"></i>提交中...');

                // 3. 构建FormData
                const formData = new FormData(form[0]);
                formData.append('user_id', <?php echo $_SESSION['user_id']; ?>);

                // 4. 提交请求
                $.ajax({
                    url: "api/create_task.php",
                    type: "POST",
                    data: formData,
                    processData: false,
                    contentType: false,
                    timeout: 30000,
                    retryCount: 0,
                    maxRetries: 2,
                    success: function(res) {
                        // 解析返回结果
                        let result = res;
                        if (typeof res === 'string') {
                            try {
                                result = JSON.parse(res);
                            } catch (e) {
                                if (res.includes('成功') || res.includes('ok')) {
                                    result = {code: 200, msg: "任务提交成功"};
                                } else {
                                    result = {code: 500, msg: res};
                                }
                            }
                        }

                        if (result.code === 200 || result.code === 0) {
                            alert("任务提交成功！\n系统将在后台自动分析，您可在「分析记录」页面查看进度和结果。");
                            window.location.href = "user.php";
                        } else {
                            throw new Error(result.msg || "任务提交失败");
                        }
                    },
                    error: function(xhr, status, error) {
                        // 重试逻辑
                        if (this.retryCount < this.maxRetries) {
                            this.retryCount++;
                            $.ajax(this);
                            return;
                        }

                        // 最终失败提示
                        let errorMsg = "提交失败：";
                        if (status === 'timeout') {
                            errorMsg += "网络超时（文件可能过大），请检查网络或减小文件大小后重试";
                        } else if (xhr.status === 404) {
                            errorMsg += "接口文件不存在，请联系管理员";
                        } else if (xhr.status === 500) {
                            errorMsg += "服务器内部错误，请稍后重试";
                        } else {
                            errorMsg += "未知错误，请联系管理员";
                        }
                        alert(errorMsg);
                        
                        // 恢复按钮状态
                        isSubmitting = false;
                        $("#submitBtn")
                            .attr("disabled", false)
                            .html('<i class="fas fa-play mr-2"></i>开始分析');
                    }
                });
            });
        });
    </script>
</body>
</html>