<?php
defined('ABSPATH') || exit;
require __DIR__ . '/inc/controls.php';
require __DIR__ . '/inc/site.php';
require __DIR__ . '/inc/fox-cover-settings.php';
require __DIR__ . '/inc/post-gallery.php';
require __DIR__ . '/inc/panel.php';
require __DIR__ . '/inc/explore.php';
require __DIR__ . '/inc/seo.php';

add_action('after_setup_theme', static function () {
    foreach (['title-tag','post-thumbnails','automatic-feed-links','responsive-embeds','align-wide','wp-block-styles'] as $feature) add_theme_support($feature);
    add_theme_support('html5',['search-form','comment-form','comment-list','gallery','caption','style','script']);
    add_theme_support('editor-styles');
    add_editor_style('assets/custom/css/editor.css');
    register_nav_menus([
        'baihuli_top'=>'白狐狸顶部导航（文章列表和详情）',
        'baihuli_footer'=>'白狐狸页脚导航',
    ]);
});
add_action('init', static function(){
    foreach (['info'=>'提示','note'=>'注意','warning'=>'警告','success'=>'成功'] as $type=>$label) {
        $name='bf-'.$type;
        register_block_style('core/paragraph',['name'=>$name,'label'=>$label]);
        register_block_pattern('baihuli/'.$name,[
            'title'=>'白狐狸 · '.$label.'框','categories'=>['text'],'keywords'=>['提示框',$label],
            'content'=>'<!-- wp:paragraph {"className":"is-style-'.$name.'"} --><p class="is-style-'.$name.'">在这里输入'.$label.'内容。</p><!-- /wp:paragraph -->'
        ]);
    }
});
add_action('enqueue_block_assets',static function(){
    if(!is_admin() && !is_singular()) return;
    $file='/assets/custom/css/callouts.css';
    wp_enqueue_style('baihuli-callouts',get_theme_file_uri($file),[],filemtime(__DIR__.$file));
    if(is_admin()){
        $site=baihuli_site();
        wp_add_inline_style('baihuli-callouts',sprintf(
            '.editor-styles-wrapper{--bf-writing-size:%dpx;--bf-writing-spacing:%s}',
            (int)$site['body_size'],(int)$site['body_spacing']/100
        ));
    }
    if(!baihuli_site()['callouts']) wp_add_inline_style('baihuli-callouts','body p:is(.is-style-bf-info,.is-style-bf-note,.is-style-bf-warning,.is-style-bf-success){--box-fill:transparent;--box-edge:currentColor;--box-label:inherit;--box-text:inherit}');
});
add_action('wp_enqueue_scripts', static function () {
    $folder = '/assets/custom/';
    foreach (['fox-cover','home-posts','fox-footer','base','explore','details'] as $name) {
        if ($name==='fox-cover' && !is_home()) continue;
        if ($name==='home-posts' && (is_singular() || is_404())) continue;
        $path = $name === 'base' ? '/style.css' : $folder.'css/'.$name.'.css';
        wp_enqueue_style('baihuli-'.$name, get_theme_file_uri($path), [], filemtime(__DIR__.$path));
    }
    foreach (['site','explore','fox-cover','fox-footer'] as $name) {
        if ($name === 'fox-cover' && !is_home()) continue;
        if ($name === 'fox-footer' && !baihuli_site()['start']) continue;
        $path = $folder.'js/'.$name.'.js';
        $deps=in_array($name,['explore','fox-cover'],true) ? ['baihuli-site'] : [];
        wp_enqueue_script('baihuli-'.$name, get_theme_file_uri($path), $deps, filemtime(__DIR__.$path), true);
    }
    if (is_singular('post')) {
        $css='/assets/custom/css/article.css';
        $js='/assets/custom/js/article.js';
        wp_enqueue_style('baihuli-article',get_theme_file_uri($css),['baihuli-base','baihuli-explore'],filemtime(__DIR__.$css));
        // Inspect rendered blocks and shortcodes, without running the_content a second time.
        add_filter('the_content',static function($html) use($js){
            if(!in_the_loop() || !is_main_query() || post_password_required()) return $html;
            $deps=['baihuli-explore'];
            if(baihuli_site()['highlight'] && stripos($html,'<pre')!==false){
                wp_enqueue_script('baihuli-hl',get_theme_file_uri('/assets/highlight/highlight.min.js'),[],'11.11.1',true);
                $deps[]='baihuli-hl';
            }
            wp_enqueue_script('baihuli-article',get_theme_file_uri($js),$deps,filemtime(__DIR__.$js),true);
            return $html;
        },PHP_INT_MAX);
    }
    if (is_singular() && baihuli_site()['comments'] && !post_password_required() && (comments_open() || get_comments_number())) {
        $css='/assets/custom/css/comments.css';
        $js='/assets/custom/js/comments.js';
        wp_enqueue_style('baihuli-comments',get_theme_file_uri($css),['baihuli-base'],filemtime(__DIR__.$css));
        if (comments_open()) {
            if (get_option('thread_comments')) wp_enqueue_script('comment-reply');
            wp_enqueue_script('baihuli-comments',get_theme_file_uri($js),['baihuli-explore'],filemtime(__DIR__.$js),true);
        }
    }
});
// Prime featured-image metadata only for lists which actually display covers.
add_action('loop_start',static function($query){
    if(is_admin() || !$query->is_main_query() || $query->is_singular() || $query->is_feed())return;
    $gallery=baihuli_gallery_config();
    if(!$gallery['glass'] && !$gallery['timeline'])update_post_thumbnail_cache($query);
});
function baihuli_views($id) {
    return number_format_i18n((int)get_post_meta($id,'views',true));
}
add_action('template_redirect', static function () {
    if (is_singular('post') && !is_preview() && !is_feed() && !is_embed() && !post_password_required()
        && baihuli_site()['views'] && ($_SERVER['REQUEST_METHOD'] ?? '') === 'GET') {
        $id = get_queried_object_id();
        if (get_post_status($id)!=='publish' || current_user_can('edit_post',$id) ||
            str_contains(strtolower(($_SERVER['HTTP_SEC_PURPOSE']??'').' '.($_SERVER['HTTP_PURPOSE']??'')),'prefetch') ||
            !apply_filters('baihuli_count_view',true,$id)) return;
        update_post_meta($id,'views',1+(int)get_post_meta($id,'views',true));
    }
});
