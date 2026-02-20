<?php
add_action('add_meta_boxes', function() {
    add_meta_box('dmie_box', 'DesignMeta V4.5 (影子索引预览版)', 'dmie_render_html', 'post', 'normal', 'high');
});

add_action('admin_enqueue_scripts', function() {
    wp_enqueue_media();
});

function dmie_render_html($post) {
    $data = dmie_get_data($post->ID);
    $pin_url = DMIE_Helper::filter_path($data['pin_url'] ?? '', false);

    // 生成站内跳转的完整预览地址
    $go_preview_link = $data['designer_url'] ? home_url('/go/' . $data['designer_url']) : '';
    $dl_preview_link = $data['pattern_url'] ? home_url('/download/' . $data['pattern_url']) : '';

    wp_nonce_field('dmie_save', 'dmie_nonce');
    ?>
    <style>
        .dmie-wrap { padding: 10px; }
        .dmie-row { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; background: #f6f7f7; padding: 15px; border-radius: 4px; margin-bottom: 12px; border: 1px solid #e5e5e5; }
        .dmie-item { margin-bottom: 12px; }
        .dmie-item label { font-weight: 600; display: block; margin-bottom: 6px; }
        .dmie-item input, .dmie-item textarea { width: 100%; border: 1px solid #8c8f94; border-radius: 4px; padding: 8px; }

        /* 跳转链接预览样式 */
        .internal-link-preview {
            display: inline-block;
            margin-top: 5px;
            font-size: 12px;
            color: #2271b1;
            text-decoration: none;
            background: #fff;
            padding: 2px 8px;
            border: 1px solid #dcdcde;
            border-radius: 3px;
        }
        .internal-link-preview:hover { background: #f0f0f1; color: #135e96; }
        .internal-link-preview span { color: #646970; }

        .dmie-preview { max-width: 140px; margin-top: 10px; border: 3px solid #fff; box-shadow: 0 0 5px rgba(0,0,0,0.1); }
    </style>

    <div class="dmie-wrap">
        <div class="dmie-item">
            <label>Designer Name</label>
            <input type="text" name="dmie[designer]" value="<?php echo esc_attr($data['designer']); ?>">
        </div>

        <div class="dmie-row">
            <div class="dmie-item">
                <label>Affiliate URL (Original Target)</label>
                <input type="text" name="dmie[src_designer_url]" value="<?php echo esc_attr($data['src_designer_url']); ?>">
            </div>
            <div class="dmie-item">
                <label>Designer Go Slug (Internal)</label>
                <input type="text" id="dmie_go_slug_input" name="dmie[designer_url]" value="<?php echo esc_attr($data['designer_url']); ?>">
                <?php if ($go_preview_link): ?>
                    <a href="<?php echo esc_url($go_preview_link); ?>" target="_blank" class="internal-link-preview" title="测试跳转插件是否生效">
                        <span>Preview:</span> <?php echo esc_html(str_replace(home_url(), '', $go_preview_link)); ?> ↗
                    </a>
                <?php endif; ?>
            </div>
        </div>

        <div class="dmie-row">
            <div class="dmie-item">
                <label>Download Source (Original Target)</label>
                <input type="text" name="dmie[src_pattern_url]" value="<?php echo esc_attr($data['src_pattern_url']); ?>">
            </div>
            <div class="dmie-item">
                <label>Pattern Download Slug (Internal)</label>
                <input type="text" id="dmie_dl_slug_input" name="dmie[pattern_url]" value="<?php echo esc_attr($data['pattern_url']); ?>">
                <?php if ($dl_preview_link): ?>
                    <a href="<?php echo esc_url($dl_preview_link); ?>" target="_blank" class="internal-link-preview" title="测试跳转插件是否生效">
                        <span>Preview:</span> <?php echo esc_html(str_replace(home_url(), '', $dl_preview_link)); ?> ↗
                    </a>
                <?php endif; ?>
            </div>
        </div>

        <div class="dmie-item">
            <label>Pinterest Resource Image</label>
            <div style="display:flex; gap:10px;">
                <input type="text" id="dmie_pin_url" name="dmie[pin_url]" value="<?php echo esc_attr($pin_url); ?>">
                <button type="button" class="button button-secondary" onclick="dmie_media()">选择图片</button>
            </div>
            <img id="dmie_preview" src="<?php echo esc_attr($pin_url); ?>" class="dmie-preview" style="<?php echo $pin_url ? '' : 'display:none'; ?>">
        </div>

        <div class="dmie-item">
            <label>Pin Info & SEO Description</label>
            <textarea name="dmie[pin_info]" rows="2"><?php echo esc_textarea($data['pin_info']); ?></textarea>
            <textarea name="dmie[meta_description]" rows="2" style="margin-top:10px;"><?php echo esc_textarea($data['meta_description']); ?></textarea>
        </div>
    </div>

    <script>
        function dmie_media() {
            let frame = wp.media({title: '选择图片', multiple: false}).open().on('select', function(){
                let url = frame.state().get('selection').first().toJSON().url;
                jQuery('#dmie_pin_url').val(url);
                jQuery('#dmie_preview').attr('src', url).show();
            });
        }
    </script>
    <?php
}
