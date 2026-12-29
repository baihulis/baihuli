<?php get_header(); $site=baihuli_site(); ?>
<main id="main" class="bf-paper">
<?php while (have_posts()) : the_post(); ?>
<article <?php post_class(); ?>>
<header><h1><?php the_title(); ?></h1>
<?php if (is_single()) : ?>
<div class="bf-details"><?php the_category(' · '); ?>　<?php the_date('Y-m-d'); ?><?php if ($site['views']) echo '　'.baihuli_views(get_the_ID()).' 阅读'; ?></div>
<?php endif; ?></header>
<div class="bf-prose"><?php the_content(); wp_link_pages(); ?></div>
<?php edit_post_link('编辑文章'); ?>
</article>
<?php if ($site['related'] && is_single()) the_post_navigation(['prev_text'=>'← %title','next_text'=>'%title →']);
if ($site['comments'] && (comments_open() || get_comments_number())) comments_template();
endwhile; ?>
</main>
<?php get_footer(); ?>
