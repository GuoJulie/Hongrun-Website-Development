<?php
/**
 * 网站安全防护模块
 * 功能：输入过滤、SQL注入防护、XSS防护、恶意代码检测等
 * 作者：安全修复团队
 * 日期：2026-03-28
 */

// 防止直接访问
if (!defined('IN_HONGRUN')) {
    die('直接访问此文件不允许');
}

/**
 * 安全过滤输入数据
 * @param mixed $data 要过滤的数据
 * @param string $type 数据类型 (string, int, float, email, url)
 * @return mixed 过滤后的数据
 */
function safe_filter($data, $type = 'string') {
    if (is_array($data)) {
        foreach ($data as $key => $value) {
            $data[$key] = safe_filter($value, $type);
        }
        return $data;
    }
    
    $data = trim($data);
    
    switch ($type) {
        case 'int':
            return intval($data);
        case 'float':
            return floatval($data);
        case 'email':
            return filter_var($data, FILTER_SANITIZE_EMAIL);
        case 'url':
            return filter_var($data, FILTER_SANITIZE_URL);
        default:
            // 移除恶意HTML标签
            $data = strip_tags($data);
            // 转义特殊字符
            $data = htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
            return $data;
    }
}

/**
 * 防止SQL注入
 * @param string $data 要检查的SQL语句或参数
 * @return string 安全的SQL参数
 */
function sql_safe($data) {
    if (is_array($data)) {
        foreach ($data as $key => $value) {
            $data[$key] = sql_safe($value);
        }
        return $data;
    }
    
    // 移除SQL注释
    $data = preg_replace('/\/\*.*?\*\//', '', $data);
    $data = preg_replace('/--.*$/m', '', $data);
    
    // 转义特殊字符
    $data = str_replace(
        array('\\', "\0", "\n", "\r", "'", '"', "\x1a"),
        array('\\\\', '\\0', '\\n', '\\r', "\\'", '\\"', '\\Z'),
        $data
    );
    
    return $data;
}

/**
 * 防止XSS跨站脚本攻击
 * @param string $data 要检查的内容
 * @return string 安全的内容
 */
function xss_safe($data) {
    if (is_array($data)) {
        foreach ($data as $key => $value) {
            $data[$key] = xss_safe($value);
        }
        return $data;
    }
    
    // 过滤危险的HTML标签和属性
    $data = preg_replace('/<script\b[^>]*>(.*?)<\/script>/is', '', $data);
    $data = preg_replace('/<iframe\b[^>]*>(.*?)<\/iframe>/is', '', $data);
    $data = preg_replace('/<frame\b[^>]*>(.*?)<\/frame>/is', '', $data);
    $data = preg_replace('/<object\b[^>]*>(.*?)<\/object>/is', '', $data);
    $data = preg_replace('/<embed\b[^>]*>(.*?)<\/embed>/is', '', $data);
    $data = preg_replace('/on[a-z]+\s*=\s*["\'][^"\']*["\']/i', '', $data);
    $data = preg_replace('/javascript:[^\s]*/i', '', $data);
    $data = preg_replace('/vbscript:[^\s]*/i', '', $data);
    
    return $data;
}

/**
 * 检测恶意代码
 * @param string $data 要检测的内容
 * @return bool 是否包含恶意代码
 */
function detect_malicious_code($data) {
    if (is_array($data)) {
        foreach ($data as $value) {
            if (detect_malicious_code($value)) {
                return true;
            }
        }
        return false;
    }
    
    $malicious_patterns = array(
        '/<script\b[^>]*>.*?<\/script>/is',
        '/<iframe\b[^>]*>.*?<\/iframe>/is',
        '/eval\s*\(/i',
        '/exec\s*\(/i',
        '/system\s*\(/i',
        '/shell_exec\s*\(/i',
        '/passthru\s*\(/i',
        '/base64_decode\s*\(/i',
        '/gzinflate\s*\(/i',
        '/str_rot13\s*\(/i',
        '/<\?php/i',
        '/<\?=/i',
        '/<\%/i',
        '/document\.write\s*\(/i',
        '/window\.location\s*=/i',
        '/window\.open\s*\(/i',
        '/document\.cookie\s*=/i',
        '/localStorage\s*\./i',
        '/sessionStorage\s*\./i'
    );
    
    foreach ($malicious_patterns as $pattern) {
        if (preg_match($pattern, $data)) {
            return true;
        }
    }
    
    return false;
}

/**
 * 安全的重定向函数
 * @param string $url 重定向URL
 * @param bool $permanent 是否永久重定向
 */
function safe_redirect($url, $permanent = false) {
    // 只允许站内重定向
    if (strpos($url, 'http://') === 0 || strpos($url, 'https://') === 0) {
        $site_host = isset($_SERVER['HTTP_HOST']) ? $_SERVER['HTTP_HOST'] : '';
        $url_host = parse_url($url, PHP_URL_HOST);
        if ($url_host !== $site_host) {
            die('不安全的重定向请求');
        }
    }
    
    if ($permanent) {
        header('HTTP/1.1 301 Moved Permanently');
    }
    header('Location: ' . $url);
    exit();
}

/**
 * 生成CSRF令牌
 * @return string CSRF令牌
 */
function generate_csrf_token() {
    $token = bin2hex(random_bytes(32));
    $_SESSION['csrf_token'] = $token;
    $_SESSION['csrf_token_time'] = time();
    return $token;
}

/**
 * 验证CSRF令牌
 * @param string $token 提交的令牌
 * @param int $expiry 过期时间（秒），默认30分钟
 * @return bool 验证是否通过
 */
function verify_csrf_token($token, $expiry = 1800) {
    if (!isset($_SESSION['csrf_token']) || !isset($_SESSION['csrf_token_time'])) {
        return false;
    }
    
    if ($_SESSION['csrf_token'] !== $token) {
        return false;
    }
    
    if (time() - $_SESSION['csrf_token_time'] > $expiry) {
        return false;
    }
    
    return true;
}

/**
 * 记录安全日志
 * @param string $message 日志消息
 * @param string $level 日志级别 (warning, error, critical)
 */
function log_security_event($message, $level = 'warning') {
    $log_dir = dirname(__FILE__) . '/logs/';
    if (!is_dir($log_dir)) {
        mkdir($log_dir, 0755, true);
    }
    
    $log_file = $log_dir . 'security_' . date('Y-m-d') . '.log';
    $log_entry = '[' . date('Y-m-d H:i:s') . '] [' . strtoupper($level) . '] ' . $message . ' | IP: ' . (isset($_SERVER['REMOTE_ADDR']) ? $_SERVER['REMOTE_ADDR'] : 'unknown') . ' | UA: ' . (isset($_SERVER['HTTP_USER_AGENT']) ? $_SERVER['HTTP_USER_AGENT'] : 'unknown') . "\n";
    
    file_put_contents($log_file, $log_entry, FILE_APPEND | LOCK_EX);
}

/**
 * 检查请求频率，防止暴力攻击
 * @param string $action 操作名称
 * @param int $max_attempts 最大尝试次数
 * @param int $time_window 时间窗口（秒）
 * @return bool 是否超过频率限制
 */
function check_rate_limit($action, $max_attempts = 10, $time_window = 60) {
    $ip = isset($_SERVER['REMOTE_ADDR']) ? $_SERVER['REMOTE_ADDR'] : 'unknown';
    $key = 'rate_' . $action . '_' . $ip;
    
    if (!isset($_SESSION[$key])) {
        $_SESSION[$key] = array();
    }
    
    // 清理过期的记录
    $_SESSION[$key] = array_filter($_SESSION[$key], function($timestamp) use ($time_window) {
        return (time() - $timestamp) < $time_window;
    });
    
    if (count($_SESSION[$key]) >= $max_attempts) {
        log_security_event("Rate limit exceeded for action: $action", 'warning');
        return false;
    }
    
    $_SESSION[$key][] = time();
    return true;
}

/**
 * 全局安全检查函数
 * 在页面加载时调用
 */
function run_security_checks() {
    // 检查请求方法
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        // 检查POST请求大小
        $post_max_size = ini_get('post_max_size');
        $post_size = strlen(file_get_contents('php://input'));
        if ($post_size > return_bytes($post_max_size)) {
            log_security_event('POST data size exceeds limit', 'warning');
            die('请求数据过大');
        }
    }
    
    // 检查User-Agent是否为空
    if (empty($_SERVER['HTTP_USER_AGENT'])) {
        log_security_event('Empty User-Agent detected', 'warning');
    }
    
    // 检查是否有恶意参数
    foreach ($_REQUEST as $key => $value) {
        if (detect_malicious_code($value)) {
            log_security_event('Malicious code detected in parameter: ' . $key, 'critical');
            die('检测到恶意请求');
        }
    }
    
    // 检查是否有异常的HTTP头
    if (isset($_SERVER['HTTP_REFERER'])) {
        $site_host = isset($_SERVER['HTTP_HOST']) ? $_SERVER['HTTP_HOST'] : '';
        $referer_host = parse_url($_SERVER['HTTP_REFERER'], PHP_URL_HOST);
        if ($referer_host && $referer_host !== $site_host) {
            // 跨域请求，记录日志
            log_security_event('Cross-domain request from: ' . $referer_host, 'info');
        }
    }
}

/**
 * 辅助函数：转换PHP大小格式为字节
 * @param string $size PHP大小格式（如'10M'）
 * @return int 字节数
 */
function return_bytes($size) {
    $size = trim($size);
    $last = strtolower($size[strlen($size)-1]);
    $value = (int)$size;
    switch($last) {
        case 'g':
            $value *= 1024;
        case 'm':
            $value *= 1024;
        case 'k':
            $value *= 1024;
    }
    return $value;
}

/**
 * 清理恶意的HTML内容
 * @param string $html HTML内容
 * @return string 清理后的HTML
 */
function sanitize_html($html) {
    // 允许的标签和属性
    $allowed_tags = '<p><br><hr><h1><h2><h3><h4><h5><h6><ul><ol><li><span><div><strong><em><u><s><blockquote><pre><code><img><a><table><thead><tbody><tr><th><td>';
    $html = strip_tags($html, $allowed_tags);
    
    // 移除危险的属性
    $html = preg_replace('/\s+on[a-z]+\s*=\s*["\'][^"\']*["\']/i', '', $html);
    $html = preg_replace('/\s+style\s*=\s*["\'][^"\']*expression[^"\']*["\']/i', '', $html);
    $html = preg_replace('/\s+href\s*=\s*["\']javascript:[^"\']*["\']/i', '', $html);
    
    return $html;
}

// 启动session（如果还没启动）
if (session_status() == PHP_SESSION_NONE) {
    session_set_cookie_params([
        'lifetime' => 7200,
        'path' => '/',
        'domain' => isset($_SERVER['HTTP_HOST']) ? $_SERVER['HTTP_HOST'] : '',
        'secure' => isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on',
        'httponly' => true,
        'samesite' => 'Lax'
    ]);
    session_start();
}

// 运行全局安全检查
run_security_checks();
?>