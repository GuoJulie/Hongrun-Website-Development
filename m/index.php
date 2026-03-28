<?php
/**
 * HongRun网站移动版首页
 * 安全修复版 - 移除DedeCMS依赖
 */

// 定义安全常量
define('IN_HONGRUN', true);

// 引入安全防护模块
require_once dirname(__FILE__) . '/../security.php';

// 安全重定向到PC版首页
log_security_event('Mobile homepage accessed, redirecting to main homepage', 'info');
safe_redirect('/index.html');
?>