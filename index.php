<?php
/**
 * HongRun网站主入口文件
 * 安全修复版 - 移除DedeCMS依赖
 */

// 定义安全常量
define('IN_HONGRUN', true);

// 引入安全防护模块
require_once dirname(__FILE__) . '/security.php';

// 检查是否有upcache参数
if (isset($_GET['upcache'])) {
    // 安全过滤参数
    $upcache = safe_filter($_GET['upcache'], 'string');
    log_security_event('Cache update requested', 'info');
}

// 直接重定向到静态HTML页面
if (file_exists('index.html')) {
    // 读取并显示静态HTML文件，同时进行安全检查
    $html_content = file_get_contents('index.html');
    
    // 检测恶意代码
    if (detect_malicious_code($html_content)) {
        log_security_event('Malicious code detected in index.html', 'critical');
        // 注意：不自动清理，避免破坏正常HTML结构
        // 建议人工检查和清理
    }
    
    // 设置安全的HTTP头
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('X-XSS-Protection: 1; mode=block');
    header('Content-Security-Policy: default-src \'self\'; script-src \'self\' \'unsafe-inline\'; style-src \'self\' \'unsafe-inline\'; img-src \'self\' data:;');
    
    echo $html_content;
} else {
    // 如果index.html不存在，显示安全的默认页面
    header('HTTP/1.1 200 OK');
    header('Content-Type: text/html; charset=utf-8');
    echo '<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>HongRun网站</title>
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <style>
        body { font-family: Arial, sans-serif; text-align: center; padding: 50px; background: #f5f5f5; }
        .container { max-width: 600px; margin: 0 auto; background: white; padding: 30px; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        h1 { color: #333; }
        p { color: #666; line-height: 1.6; }
    </style>
</head>
<body>
    <div class="container">
        <h1>欢迎访问HongRun网站</h1>
        <p>网站正在维护中，请稍后访问。</p>
        <p>联系电话：0523-87488388</p>
    </div>
</body>
</html>';
}
?>