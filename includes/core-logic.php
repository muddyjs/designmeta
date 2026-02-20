<?php
/**
 * DesignMeta Engine 4.5 - Core Logic (Auto-Hash Edition)
 * 适配日百万流量：打包存储 + 影子索引 + 自动 Slug 唯一化
 */

if (!defined('ABSPATH')) exit;

/**
 * 1. 核心保存与索引函数 (新增自动哈希补全)
 */
function dmie_save_all_data($post_id, $data_array) {
    $save = [];

    // 预处理：先获取 8 个字段的原始清洗值
    foreach (DMIE_Helper::FIELDS as $key => $sanitizer) {
        $val = $data_array[$key] ?? '';

        // A. 关键逻辑：自动补全唯一化后缀
        if (($key === 'designer_url' || $key === 'pattern_url') && !empty($val)) {
            // 获取对应的真实跳转地址作为哈希源
            $source_url_key = ($key === 'designer_url') ? 'src_designer_url' : 'src_pattern_url';
            $source_url = $data_array[$source_url_key] ?? '';

            if (!empty($source_url)) {
                $hash = substr(md5($source_url), 0, 4); // 生成 4 位唯一码
                $clean_slug = sanitize_title($val);

                // 如果当前 Slug 还没包含这个哈希后缀，则补上
                if (strpos($clean_slug, $hash) === false) {
                    $val = $clean_slug . '-' . $hash;
                }
            }
        }

        // B. 路径脱敏
        if ($key === 'pin_url') $val = DMIE_Helper::filter_path($val, true);

        // C. 链接保护
        if ($key === 'src_designer_url' || $key === 'src_pattern_url') {
            $save[$key] = esc_url_raw($val);
        } else {
            $save[$key] = $sanitizer($val);
        }
    }

    // 2. 存储打包数据 (用于前端展示)
    update_post_meta($post_id, '_dmie_data', $save);

    // 3. 存储影子索引 (用于极速跳转)
    // 这里的 designer_url 已经是处理后的 elma-9f1c
    if (!empty($save['designer_url'])) {
        update_post_meta($post_id, '_dmie_go_slug', $save['designer_url']);
    }
    if (!empty($save['pattern_url'])) {
        update_post_meta($post_id, '_dmie_dl_slug', $save['pattern_url']);
    }

    wp_cache_delete($post_id, 'post_meta');
}

/**
 * 2. 数据读取 (带静态缓存)
 */
function dmie_get_data($post_id) {
    static $runtime_cache = [];
    $post_id = wp_is_post_revision($post_id) ?: $post_id;
    if (!$post_id) return array_fill_keys(array_keys(DMIE_Helper::FIELDS), '');

    if (isset($runtime_cache[$post_id])) return $runtime_cache[$post_id];

    $data = get_post_meta($post_id, '_dmie_data', true);
    $defaults = array_fill_keys(array_keys(DMIE_Helper::FIELDS), '');
    $final = is_array($data) ? array_merge($defaults, $data) : $defaults;

    return $runtime_cache[$post_id] = $final;
}

/**
 * 3. REST API 拦截器 (原子化保存)
 */
add_filter('rest_pre_insert_post', function($prepared_post, $request) {
    $params = $request->get_params();
    $data_to_save = [];
    $found = false;

    foreach (array_keys(DMIE_Helper::FIELDS) as $key) {
        if (isset($params[$key])) {
            $found = true;
            $data_to_save[$key] = $params[$key];
        }
    }

    if ($found) {
        add_action('rest_after_insert_post', function($post) use ($data_to_save) {
            $existing = get_post_meta($post->ID, '_dmie_data', true);
            $final = is_array($existing) ? array_merge($existing, $data_to_save) : $data_to_save;
            dmie_save_all_data($post->ID, $final);
        }, 10, 1);
    }
    return $prepared_post;
}, 10, 2);

/**
 * 4. 后台手动保存钩子
 */
add_action('save_post', function($post_id) {
    if (!isset($_POST['dmie_nonce']) || !wp_verify_nonce($_POST['dmie_nonce'], 'dmie_save')) return;
    if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) return;
    if (!current_user_can('edit_post', $post_id)) return;

    dmie_save_all_data($post_id, $_POST['dmie'] ?? []);
});

/**
 * 5. REST API 导出读取
 */
add_action('rest_api_init', function () {
    foreach (array_keys(DMIE_Helper::FIELDS) as $f) {
        register_rest_field('post', $f, [
            'get_callback' => function($p) use ($f) {
                $data = dmie_get_data($p['id']);
                return $data[$f] ?? '';
            }
        ]);
    }
});

/**
 * 6. 媒体与 SEO (保持不变)
 */
add_filter('upload_dir', function ($uploads) {
    if (defined('REST_REQUEST') && REST_REQUEST && strpos($_SERVER['REQUEST_URI'], '/wp/v2/media') !== false) {
        $target_date = $_SERVER['HTTP_X_TARGET_DATE'] ?? '';
        if ($target_date && $time = strtotime($target_date)) {
            $y = date('Y', $time); $m = date('m', $time);
            $uploads['subdir'] = "/$y/$m";
            $uploads['path'] = $uploads['basedir'] . $uploads['subdir'];
            $uploads['url'] = $uploads['baseurl'] . $uploads['subdir'];
            if (!file_exists($uploads['path'])) mkdir($uploads['path'], 0755, true);
        }
    }
    return $uploads;
}, 20);

add_action('wp_head', function() {
    if (is_single()) {
        $data = dmie_get_data(get_the_ID());
        if (!empty($data['meta_description'])) {
            echo '<meta name="description" content="'.esc_attr($data['meta_description']).'">' . PHP_EOL;
        }
    }
});
