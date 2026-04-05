<?php
/**
 * 安全防护函数库
 * 包含输入验证、XSS防护等安全函数
 */

/**
 * 过滤输入参数，防止XSS攻击
 * @param string $input 输入字符串
 * @return string 过滤后的字符串
 */
function filter_input_xss($input) {
    if (is_array($input)) {
        foreach ($input as $key => $value) {
            $input[$key] = filter_input_xss($value);
        }
        return $input;
    } else {
        return htmlspecialchars(trim($input), ENT_QUOTES, 'UTF-8');
    }
}

/**
 * 过滤SQL注入
 * @param string $input 输入字符串
 * @return string 过滤后的字符串
 */
function filter_sql_injection($input) {
    if (is_array($input)) {
        foreach ($input as $key => $value) {
            $input[$key] = filter_sql_injection($value);
        }
        return $input;
    } else {
        return addslashes(trim($input));
    }
}

/**
 * 验证URL是否合法
 * @param string $url URL地址
 * @return bool 是否合法
 */
function validate_url($url) {
    return filter_var($url, FILTER_VALIDATE_URL) !== false;
}

/**
 * 验证搜索关键词是否安全
 * @param string $keyword 搜索关键词
 * @return string 安全的搜索关键词
 */
function validate_search_keyword($keyword) {
    // 过滤特殊字符
    $keyword = preg_replace('/[<>"&]/', '', $keyword);
    // 移除可能的恶意脚本
    $keyword = preg_replace('/javascript:/i', '', $keyword);
    $keyword = preg_replace('/on\w+\s*=/i', '', $keyword);
    return trim($keyword);
}

/**
 * 检查是否包含恶意代码
 * @param string $content 内容
 * @return bool 是否包含恶意代码
 */
function check_malicious_code($content) {
    // 检查常见的恶意代码模式
    $patterns = array(
        '/javascript:/i',
        '/on\w+\s*=/i',
        '/<script[^>]*>.*?<\/script>/is',
        '/<iframe[^>]*>.*?<\/iframe>/is'
    );
    
    foreach ($patterns as $pattern) {
        if (preg_match($pattern, $content)) {
            return true;
        }
    }
    return false;
}

/**
 * 清理数组中的恶意代码
 * @param array $array 数组
 * @return array 清理后的数组
 */
function clean_array($array) {
    foreach ($array as $key => $value) {
        if (is_array($value)) {
            $array[$key] = clean_array($value);
        } else if (is_string($value)) {
            $array[$key] = filter_input_xss($value);
        }
    }
    return $array;
}
?>