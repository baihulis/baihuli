<?php
$base = get_option('show_on_front')==='posts' ? home_url('/') : (get_post_type_archive_link('post') ?: home_url('/'));
$site=baihuli_site();
?>
<div class="bf-grid-bar">
    <?php if($site['show_brand']):
        $profile=baihuli_fox_options();
    ?>
    <a class="bf-site" href="<?= esc_url($base) ?>" aria-label="<?= esc_attr(($profile['name'] ?: get_bloginfo('name')).' · 首页') ?>">
        <?= esc_html($profile['name'] ?: get_bloginfo('name')) ?>
    </a>
    <?php endif; ?>
    <nav aria-label="顶部导航">
        <?php wp_nav_menu([
            'theme_location'=>'baihuli_top',
            'container'=>false,
            'menu_class'=>'bf-top-menu',
            'fallback_cb'=>false,
            'depth'=>-1,
        ]); ?>
    </nav>
    <div class="bf-grid-tools">
        <button type="button" aria-label="搜索文章" data-grid-search><i aria-hidden="true" class="bf-icon bf-icon-search"></i></button>
        <button type="button" aria-label="切换日夜模式" data-grid-mode><i aria-hidden="true" class="bf-icon bf-icon-mode"></i></button>
    </div>
</div>
