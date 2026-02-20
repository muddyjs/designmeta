<?php
/*
Plugin Name: DesignMeta Intelligent Engine V4.5
Description: 影子索引版：原生 Postmeta 打包存储 + 极速跳转索引。支持百万流量。
Version: 4.5
Author: sap
*/

if (!defined('ABSPATH')) exit;

define('DMIE_PATH', plugin_dir_path(__FILE__));

// 加载工具类和核心逻辑
require_once DMIE_PATH . 'includes/class-dmie-helper.php';
require_once DMIE_PATH . 'includes/core-logic.php';

// 物理隔离：仅在文章编辑页加载 UI
add_action('current_screen', function($screen) {
    if (isset($screen->base) && $screen->base === 'post' && $screen->post_type === 'post') {
        require_once DMIE_PATH . 'admin/admin-panel.php';
    }
});
