<?php
$glass=baihuli_gallery_config()['glass'];
$site=baihuli_site();
$categories=$site['card_category']?get_the_category():[];
?>
<article <?php post_class('bf-entry'.($glass?' bf-glass':'')); ?> id="post-<?php the_ID(); ?>">
<?php if (!$glass) : ?>
<a href="<?php the_permalink(); ?>" class="bf-art" aria-hidden="true" tabindex="-1">
<?php $image=baihuli_gallery_cover(get_the_ID());
if ($image) echo wp_get_attachment_image($image,'large',false,['alt'=>'','loading'=>'lazy']); ?>
</a>
<?php endif; ?>
<div class="bf-copy">
<?php if ($glass && $categories) : ?>
<div class="bf-labels">
<?php foreach ($categories as $term) :
    $name=$term->name==='linux'?'Linux':$term->name;
    $tone=['随笔'=>'purple','Windows'=>'mint','云计算'=>'gold'][$name] ?? 'blue'; ?>
<a class="bf-<?= $tone ?>" href="<?= esc_url(get_category_link($term)) ?>"><?= esc_html($name) ?></a>
<?php endforeach; ?>
</div>
<?php endif; ?>
<h2><?php if ($site['sticky_label']!=='' && is_sticky() && is_home() && !is_paged()) echo '<small>'.esc_html($site['sticky_label']).'</small>'; ?><a class="post-title" href="<?php the_permalink(); ?>"><?= esc_html(get_the_title() ?: '无标题') ?></a></h2>
<?php if ($site['lines']) : ?>
<p class="bf-summary" style="--lines:<?= (int)$site['lines'] ?>"><?= post_password_required() ? '输入密码后可阅读本文。' : esc_html(wp_strip_all_tags(get_the_excerpt())) ?></p>
<?php endif; ?>
<div class="bf-info">
<?php if (!$glass) foreach ($categories as $term) : ?>
<a href="<?= esc_url(get_category_link($term)) ?>"><?= esc_html($term->name) ?></a>
<?php endforeach; ?>
<?php if($site['card_time']): ?><time datetime="<?= esc_attr(get_the_date('c')) ?>"><i class="bf-icon bf-icon-date"></i> <?= esc_html(get_the_date('Y-m-d')) ?></time><?php endif; ?>
<?php if ($site['views']) : ?><span><i class="bf-icon bf-icon-eye"></i> <?= baihuli_views(get_the_ID()) ?> 阅读</span><?php endif; ?>
<?php if ($glass && $site['card_arrow']) : ?><a class="bf-read" href="<?php the_permalink(); ?>" aria-label="<?= esc_attr('阅读'.get_the_title()) ?>">→</a><?php endif; ?>
</div></div></article>
