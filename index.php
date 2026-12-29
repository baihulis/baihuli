<?php get_header(); ?>
<main id="main" class="bf-grid">
<?php
if (is_search() || is_archive()) bf_context();
if (have_posts()) {
    if (baihuli_gallery_config()['timeline']) :
        get_template_part('template-parts/home-timeline');
    else :
        while (have_posts()) : the_post();
            get_template_part('template-parts/card');
        endwhile;
    endif;
    $pages=paginate_links(['prev_text'=>'←','next_text'=>'→','mid_size'=>1,'end_size'=>1,'add_fragment'=>'#content']);
    if ($pages) {
        echo '<nav class="bf-pages" aria-label="文章分页">'.$pages.'</nav>';
    }
} else { ?>
<section class="bf-paper bf-empty"><h2><?= is_search()?'没有找到匹配的文章':'这里暂时没有文章' ?></h2>
<?php if(is_search()): ?>
<p>试试更短的关键词，或从分类开始浏览。</p><?php endif; ?>
<?php bf_terms(get_categories()); if(!is_home() || is_paged()): ?><p><a href="<?= esc_url(get_post_type_archive_link('post') ?: home_url('/')) ?>#content">浏览全部文章 →</a></p><?php endif; ?></section>
<?php } ?>
</main>
<?php get_footer(); ?>
