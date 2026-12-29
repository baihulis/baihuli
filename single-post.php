<?php
get_header();
$site = baihuli_site();
$features = array_intersect_key($site, baihuli_article_features()+['toc_mobile'=>0,'toc_open'=>1]);
while (have_posts()) : the_post(); ?>
<main id="main" class="bf-reader" data-threshold="<?= (int)$site['fold_lines'] ?>" data-options="<?= esc_attr(wp_json_encode($features)) ?>">
<div class="bf-paper">
<article <?php post_class(); ?>>
<header>
<h1><?= esc_html(get_the_title() ?: '无标题') ?></h1>
<div class="bf-details">
<?php if ($site['post_category'] && has_category()) : ?>
<span><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 13 13 3h8v8L11 21Z"/><circle cx="17" cy="7" r="1"/></svg><?php the_category(' · '); ?></span>
<?php endif; ?>
<?php if($site['post_time']): ?><time datetime="<?= esc_attr(get_the_date('c')) ?>"><i class="bf-icon bf-icon-date"></i><?= esc_html(get_the_date('Y-m-d')) ?></time><?php endif; ?>
<?php if ($site['views']) : ?><span><i class="bf-icon bf-icon-eye"></i><?= baihuli_views(get_the_ID()) ?> 阅读</span><?php endif; ?>
<?php if ($site['minutes'] && !post_password_required()) : ?>
<span hidden data-minutes><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 6v6l4 2"/></svg><span></span></span>
<?php endif; ?>
</div>
</header>
<?php
$classes=['bf-prose'];
foreach (['inline_code','tables','heading_rule'] as $key) if ($site[$key]) $classes[]='bf-'.$key;
?>
<div class="<?= esc_attr(implode(' ',$classes)) ?>" style="--body-size:<?= (int)$site['body_size'] ?>px;--body-spacing:<?= (int)$site['body_spacing']/100 ?>"><?php the_content(); wp_link_pages(); ?></div>
<?php edit_post_link('编辑文章'); ?>
</article>
<?php if ($site['related']) the_post_navigation(['prev_text'=>'← %title','next_text'=>'%title →']);
if ($site['comments'] && (comments_open() || get_comments_number())) comments_template(); ?>
</div>
<?php if ($site['toc'] && !post_password_required()) : ?>
<aside class="bf-outline" hidden>
<details open>
<summary><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M8 5h13M8 12h13M8 19h13M3 5h1M3 12h1M3 19h1"/></svg><?= esc_html($site['toc_label']) ?></summary>
<nav aria-label="文章目录"></nav>
</details>
<?php if ($site['progress']) : ?>
<div class="bf-status">阅读进度 <span></span><progress max="100" value="0" aria-label="阅读进度"></progress></div>
<?php endif; ?>
</aside>
<?php endif; ?>
</main>
<?php endwhile; get_footer(); ?>
