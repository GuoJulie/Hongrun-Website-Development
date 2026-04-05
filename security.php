<?php
/**
 * 安全防护核心类
 * 提供输入验证、XSS防护、SQL注入防护等安全功能
 */
class Security {
    
    /**
     * 验证并清理用户输入
     * @param string $input 用户输入
     * @param string $type 输入类型：text|int|email|url|alphanumeric
     * @param int $maxLength 最大长度限制
     * @return string|bool 清理后的输入或false（验证失败）
     */
    public static function sanitizeInput($input, $type = 'text', $maxLength = 255) {
        $input = trim($input);
        
        // 长度验证
        if (strlen($input) > $maxLength) {
            return false;
        }
        
        // 根据类型进行验证
        switch ($type) {
            case 'int':
                if (!is_numeric($input) || $input != (int)$input) {
                    return false;
                }
                return (int)$input;
                
            case 'email':
                if (!filter_var($input, FILTER_VALIDATE_EMAIL)) {
                    return false;
                }
                return self::escapeHtml($input);
                
            case 'url':
                if (!filter_var($input, FILTER_VALIDATE_URL)) {
                    return false;
                }
                return self::escapeHtml($input);
                
            case 'alphanumeric':
                if (!preg_match('/^[a-zA-Z0-9]+$/', $input)) {
                    return false;
                }
                return self::escapeHtml($input);
                
            case 'text':
            default:
                return self::escapeHtml($input);
        }
    }
    
    /**
     * HTML转义，防止XSS攻击
     * @param string $text 待转义文本
     * @return string 转义后的文本
     */
    public static function escapeHtml($text) {
        return htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
    }
    
    /**
     * 移除潜在的恶意脚本
     * @param string $text 待清理文本
     * @return string 清理后的文本
     */
    public static function removeMaliciousScripts($text) {
        $patterns = [
            '/<script\b[^>]*>([\s\S]*?)<\/script>/i',
            '/javascript:/i',
            '/on\w+\s*=/i',
            '/eval\s*\(/i',
            '/base64_decode\s*\(/i',
            '/exec\s*\(/i',
            '/system\s*\(/i',
            '/shell_exec\s*\(/i',
            '/passthru\s*\(/i',
            '/popen\s*\(/i',
            '/proc_open\s*\(/i',
        ];
        
        return preg_replace($patterns, '', $text);
    }
    
    /**
     * SQL注入防护 - 简单的关键字过滤
     * @param string $input 用户输入
     * @return bool 是否安全
     */
    public static function checkSqlInjection($input) {
        $keywords = [
            'union', 'select', 'insert', 'delete', 'update', 'drop',
            'truncate', 'alter', 'create', 'rename', 'replace',
            'exec', 'execute', 'sp_', 'xp_', 'or 1=1', 'and 1=1',
            '--', ';', '/*', '*/', 'union all', 'having', 'group by'
        ];
        
        $inputLower = strtolower($input);
        
        foreach ($keywords as $keyword) {
            if (strpos($inputLower, $keyword) !== false) {
                return false;
            }
        }
        
        return true;
    }
    
    /**
     * 验证搜索关键词
     * @param string $keyword 搜索关键词
     * @return string|bool 清理后的关键词或false
     */
    public static function validateSearchKeyword($keyword) {
        // 基本清理
        $keyword = self::sanitizeInput($keyword, 'text', 100);
        
        if (!$keyword) {
            return false;
        }
        
        // SQL注入检查
        if (!self::checkSqlInjection($keyword)) {
            return false;
        }
        
        // 移除恶意脚本
        $keyword = self::removeMaliciousScripts($keyword);
        
        // 至少需要2个字符
        if (strlen(trim($keyword)) < 2) {
            return false;
        }
        
        return $keyword;
    }
    
    /**
     * 生成安全的CSRF令牌
     * @return string CSRF令牌
     */
    public static function generateCsrfToken() {
        if (session_status() == PHP_SESSION_NONE) {
            session_start();
        }
        
        $token = bin2hex(random_bytes(32));
        $_SESSION['csrf_token'] = $token;
        
        return $token;
    }
    
    /**
     * 验证CSRF令牌
     * @param string $token 待验证的令牌
     * @return bool 是否有效
     */
    public static function verifyCsrfToken($token) {
        if (session_status() == PHP_SESSION_NONE) {
            session_start();
        }
        
        if (!isset($_SESSION['csrf_token']) || $token !== $_SESSION['csrf_token']) {
            return false;
        }
        
        // 使用后清除令牌
        unset($_SESSION['csrf_token']);
        
        return true;
    }
    
    /**
     * 设置安全的HTTP头
     */
    public static function setSecurityHeaders() {
        // 防止XSS
        header('X-XSS-Protection: 1; mode=block');
        
        // 防止MIME类型嗅探
        header('X-Content-Type-Options: nosniff');
        
        // 防止点击劫持
        header('X-Frame-Options: SAMEORIGIN');
        
        // 内容安全策略
        header("Content-Security-Policy: default-src 'self'; script-src 'self' 'unsafe-inline' 'unsafe-eval'; style-src 'self' 'unsafe-inline'; img-src 'self' data:; font-src 'self';");
    }
}
