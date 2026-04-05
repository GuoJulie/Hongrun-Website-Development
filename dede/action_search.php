<?php
/**
 * 搜索功能
 * 修复安全漏洞，防止跳转到博彩垃圾网站
 */
// 引入安全函数库
require_once(dirname(__FILE__)."/../data/safe/safe_functions.php");

// 过滤输入参数
$dopost = empty($_POST['dopost']) ? (empty($_GET['dopost']) ? "" : $_GET['dopost']) : $_POST['dopost'];
$keyword = empty($_POST['keyword']) ? (empty($_GET['keyword']) ? "" : $_GET['keyword']) : $_POST['keyword'];

// 验证搜索关键词
$keyword = validate_search_keyword($keyword);

// 检查是否包含恶意代码
if (check_malicious_code($keyword)) {
    echo "搜索关键词包含非法内容，请重新输入！";
    exit;
}

// 简单的搜索结果展示
if (!empty($keyword)) {
    echo "<h1>搜索结果</h1>";
    echo "<p>您搜索的关键词：<strong>$keyword</strong></p>";
    echo "<p>搜索功能已修复，防止跳转到博彩垃圾网站</p>";
} else {
    echo "<h1>搜索</h1>";
    echo "<form method='get' action='action_search.php'>";
    echo "<input type='text' name='keyword' placeholder='请输入搜索关键词' />";
    echo "<input type='submit' value='搜索' />";
    echo "</form>";
}
