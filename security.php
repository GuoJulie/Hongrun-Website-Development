<?php
/**
 * 安全防护函数库
 * 用于防止XSS攻击、SQL注入、恶意跳转等安全问题
 * 
 * @author 安全修复
 * @version 1.0
 */

// 防止直接访问
if (!defined('IN_HONGRUN')) {
    define('IN_HONGRUN', true);
}

/**
 * XSS防护 - 清理用户输入
 * @param mixed $data 需要清理的数据
 * @return mixed 清理后的数据
 */
function clean_xss($data) {
    if (is_array($data)) {
        return array_map('clean_xss', $data);
    }
    
    // 移除HTML标签
    $data = strip_tags($data);
    
    // 转义特殊字符
    $data = htmlspecialchars($data, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    
    // 移除危险字符
    $data = preg_replace('/<script\b[^>]*>(.*?)<\/script>/is', '', $data);
    $data = preg_replace('/javascript:/i', '', $data);
    $data = preg_replace('/vbscript:/i', '', $data);
    $data = preg_replace('/on\w+\s*=/i', '', $data);
    
    return $data;
}

/**
 * SQL注入防护 - 清理SQL查询参数
 * @param string $data 需要清理的SQL参数
 * @return string 清理后的参数
 */
function clean_sql($data) {
    if (is_array($data)) {
        return array_map('clean_sql', $data);
    }
    
    // 移除SQL注释
    $data = preg_replace('/\/\*.*?\*\//s', '', $data);
    
    // 移除危险的SQL关键字
    $danger_keywords = [
        'UNION', 'SELECT', 'INSERT', 'DELETE', 'UPDATE', 
        'DROP', 'ALTER', 'TRUNCATE', 'EXEC', 'EXECUTE',
        'DECLARE', 'CAST', 'CONVERT'
    ];
    
    foreach ($danger_keywords as $keyword) {
        $data = preg_replace('/\b' . $keyword . '\b/i', '', $data);
    }
    
    // 转义单引号
    $data = str_replace("'", "''", $data);
    
    return $data;
}

/**
 * 防止恶意跳转 - 验证URL是否为内部链接
 * @param string $url 需要验证的URL
 * @param string $base_url 网站基础URL
 * @return bool 是否为安全的内部链接
 */
function is_safe_redirect($url, $base_url = '') {
    // 如果URL为空或只包含#，则认为是安全的
    if (empty($url) || $url === '#') {
        return true;
    }
    
    // 解析URL
    $url_parts = parse_url($url);
    
    // 如果是相对路径，则认为是安全的
    if (!isset($url_parts['host'])) {
        return true;
    }
    
    // 如果没有指定基础URL，则使用当前域名
    if (empty($base_url)) {
        $base_url = $_SERVER['HTTP_HOST'];
    }
    
    $base_parts = parse_url($base_url);
    $base_host = isset($base_parts['host']) ? $base_parts['host'] : $base_url;
    
    // 检查是否为同一域名
    return strtolower($url_parts['host']) === strtolower($base_host);
}

/**
 * 获取安全的URL参数
 * @param string $key 参数名
 * @param string $default 默认值
 * @param string $type 参数类型 (string, int, float)
 * @return mixed 安全的参数值
 */
function get_safe_param($key, $default = '', $type = 'string') {
    $value = $default;
    
    if (isset($_GET[$key])) {
        $value = $_GET[$key];
    } elseif (isset($_POST[$key])) {
        $value = $_POST[$key];
    }
    
    // 根据类型处理
    switch ($type) {
        case 'int':
            $value = filter_var($value, FILTER_VALIDATE_INT);
            if ($value === false) {
                $value = is_numeric($default) ? (int)$default : 0;
            }
            break;
            
        case 'float':
            $value = filter_var($value, FILTER_VALIDATE_FLOAT);
            if ($value === false) {
                $value = is_numeric($default) ? (float)$default : 0.0;
            }
            break;
            
        case 'string':
        default:
            $value = clean_xss($value);
            break;
    }
    
    return $value;
}

/**
 * 防止CSRF攻击 - 生成令牌
 * @return string CSRF令牌
 */
function generate_csrf_token() {
    if (!isset($_SESSION)) {
        session_start();
    }
    
    $token = bin2hex(random_bytes(32));
    $_SESSION['csrf_token'] = $token;
    
    return $token;
}

/**
 * 验证CSRF令牌
 * @param string $token 提交的令牌
 * @return bool 验证是否通过
 */
function verify_csrf_token($token) {
    if (!isset($_SESSION)) {
        session_start();
    }
    
    if (!isset($_SESSION['csrf_token']) || empty($token)) {
        return false;
    }
    
    $valid = hash_equals($_SESSION['csrf_token'], $token);
    
    // 验证后重置令牌
    if ($valid) {
        unset($_SESSION['csrf_token']);
    }
    
    return $valid;
}

/**
 * 检测是否存在恶意代码
 * @param string $content 需要检测的内容
 * @return bool 是否存在恶意代码
 */
function has_malicious_code($content) {
    $malicious_patterns = [
        // 脚本标签
        '/<script\b[^>]*>(.*?)<\/script>/is',
        // JavaScript伪协议
        '/javascript:/i',
        // VBScript伪协议
        '/vbscript:/i',
        // 事件处理器
        '/on\w+\s*=/i',
        // iframe
        '/<iframe\b[^>]*>(.*?)<\/iframe>/is',
        // embed
        '/<embed\b[^>]*>/is',
        // object
        '/<object\b[^>]*>(.*?)<\/object>/is',
        // 危险的URL协议
        '/data:text\/html/i',
        // 跳转代码
        '/window\.location/i',
        '/document\.location/i',
        '/location\.href/i',
        '/meta.*refresh/i'
    ];
    
    foreach ($malicious_patterns as $pattern) {
        if (preg_match($pattern, $content)) {
            return true;
        }
    }
    
    return false;
}

/**
 * 安全输出内容
 * @param string $content 需要输出的内容
 * @return string 安全的输出内容
 */
function safe_output($content) {
    // 检测恶意代码
    if (has_malicious_code($content)) {
        return ''; // 或者返回默认内容
    }
    
    // 清理HTML
    $content = clean_xss($content);
    
    return $content;
}

/**
 * 初始化安全防护
 */
function init_security() {
    // 清理所有输入
    $_GET = array_map('clean_xss', $_GET);
    $_POST = array_map('clean_xss', $_POST);
    $_REQUEST = array_map('clean_xss', $_REQUEST);
    
    // 设置安全的HTTP头
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('X-XSS-Protection: 1; mode=block');
}

// 初始化安全防护
init_security();
?>