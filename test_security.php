<?php
/**
 * 安全功能测试脚本
 * 用于验证security.php中的安全函数是否正常工作
 */

// 定义安全常量
define('IN_HONGRUN', true);

// 引入安全防护模块
require_once dirname(__FILE__) . '/security.php';

echo "<h1>安全功能测试报告</h1>";
echo "<hr>";

// 测试1: safe_filter函数
echo "<h2>1. safe_filter() 函数测试</h2>";
$test_input = "<script>alert('XSS')</script>";
$filtered = safe_filter($test_input);
echo "输入: " . htmlspecialchars($test_input) . "<br>";
echo "输出: " . htmlspecialchars($filtered) . "<br>";
echo "结果: " . (strpos($filtered, '<script>') === false ? '<span style="color:green;">通过</span>' : '<span style="color:red;">失败</span>') . "<br>";

// 测试2: xss_safe函数
echo "<h2>2. xss_safe() 函数测试</h2>";
$test_html = "<div><script>malicious code</script><p>正常内容</p><iframe src='bad.com'></iframe></div>";
$clean_html = xss_safe($test_html);
echo "输入包含恶意标签: script, iframe<br>";
echo "清理后: " . htmlspecialchars($clean_html) . "<br>";
echo "结果: " . (strpos($clean_html, '<script>') === false && strpos($clean_html, '<iframe>') === false ? '<span style="color:green;">通过</span>' : '<span style="color:red;">失败</span>') . "<br>";

// 测试3: detect_malicious_code函数
echo "<h2>3. detect_malicious_code() 函数测试</h2>";
$malicious_code = "<script>window.location='http://bad.com';</script>";
$is_malicious = detect_malicious_code($malicious_code);
echo "测试恶意代码检测: <br>";
echo "结果: " . ($is_malicious ? '<span style="color:green;">通过 - 检测到恶意代码</span>' : '<span style="color:red;">失败 - 未检测到恶意代码</span>') . "<br>";

// 测试4: sql_safe函数
echo "<h2>4. sql_safe() 函数测试</h2>";
$unsafe_sql = "admin' OR '1'='1";
$safe_sql = sql_safe($unsafe_sql);
echo "输入: " . htmlspecialchars($unsafe_sql) . "<br>";
echo "输出: " . htmlspecialchars($safe_sql) . "<br>";
echo "结果: " . (strpos($safe_sql, "'") === false ? '<span style="color:green;">通过</span>' : '<span style="color:orange;">警告 - 检查转义是否正确</span>') . "<br>";

// 测试5: CSRF令牌生成
echo "<h2>5. CSRF令牌测试</h2>";
$token = generate_csrf_token();
echo "生成的令牌: " . substr($token, 0, 20) . "...<br>";
echo "Session中令牌: " . (isset($_SESSION['csrf_token']) ? '已设置' : '未设置') . "<br>";
$is_valid = verify_csrf_token($token);
echo "验证结果: " . ($is_valid ? '<span style="color:green;">通过</span>' : '<span style="color:red;">失败</span>') . "<br>";

// 测试6: 频率限制
echo "<h2>6. 频率限制测试</h2>";
$action = 'test_action';
$can_access = check_rate_limit($action, 5, 60);
echo "第一次访问: " . ($can_access ? '<span style="color:green;">允许</span>' : '<span style="color:red;">拒绝</span>') . "<br>";

// 测试7: Session安全配置
echo "<h2>7. Session安全配置</h2>";
$session_params = session_get_cookie_params();
echo "Session Cookie参数: <br>";
echo "- Lifetime: " . $session_params['lifetime'] . " 秒<br>";
echo "- HttpOnly: " . ($session_params['httponly'] ? '是' : '否') . "<br>";
echo "- Secure: " . ($session_params['secure'] ? '是' : '否') . "<br>";
echo "- SameSite: " . $session_params['samesite'] . "<br>";

echo "<hr>";
echo "<h2>测试完成</h2>";
echo "<p>请检查上述测试结果，确保所有安全功能正常工作。</p>";
?>
