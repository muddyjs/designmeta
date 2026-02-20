<?php
final class DMIE_Helper {
    const META_KEY = '_dmie_data'; // 完整行李箱
    const GO_INDEX = '_dmie_go_slug'; // 设计师影子索引
    const DL_INDEX = '_dmie_dl_slug'; // 下载影子索引

    const FIELDS = [
        'designer'         => 'sanitize_text_field',
        'src_designer_url' => 'esc_url_raw',
        'designer_url'     => 'sanitize_title',
        'src_pattern_url'  => 'esc_url_raw',
        'pattern_url'      => 'sanitize_title',
        'pin_url'          => 'sanitize_text_field',
        'pin_info'         => 'sanitize_textarea_field',
        'meta_description' => 'sanitize_textarea_field'
    ];

    public static function filter_path($url, $to_relative = true) {
        if (empty($url)) return '';
        static $base_url = null;
        if (null === $base_url) {
            $upload_dir = wp_upload_dir();
            $base_url = untrailingslashit($upload_dir['baseurl']);
        }
        if ($to_relative) return ltrim(str_replace($base_url, '', $url), '/');
        return (strpos($url, 'http') === 0) ? $url : $base_url . '/' . ltrim($url, '/');
    }
}
