<?php
defined('ABSPATH') || exit;

function baihuli_gallery_defaults(){
    return ['ids'=>[], 'enabled'=>1, 'timeline'=>0, 'glass'=>1, 'per_page'=>4];
}
function baihuli_gallery_config() {
    return wp_parse_args(get_option('baihuli_post_gallery', []), baihuli_gallery_defaults());
}

function baihuli_gallery_cover($post_id) {
    if (post_password_required($post_id)) return 0;
    $featured = get_post_thumbnail_id($post_id);
    if ($featured && wp_get_attachment_image_url($featured, 'large')) return $featured;
    $ids = baihuli_gallery_config()['ids'];
    $count = count($ids);
    // Keep the assignment stable across pagination, filters and reloads.
    for ($i = 0; $i < $count; $i++) {
        $id = $ids[($post_id - 1 + $i) % $count];
        if (wp_get_attachment_image_url($id, 'large')) return $id;
    }
    return 0;
}

add_action('pre_get_posts', static function ($query) {
    if (is_admin() || !$query->is_main_query() || (!$query->is_home() && !$query->is_archive() && !$query->is_search()) || $query->is_feed()) return;
    $config = baihuli_gallery_config();
    if (!$config['enabled']) return;
    $query->set('posts_per_page', $config['per_page']);
    if ($config['timeline']) $query->set('ignore_sticky_posts', true);
}, 30);
