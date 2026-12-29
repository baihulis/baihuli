<?php
get_header();
$kind=bf_section();
$s=baihuli_site();
$c=baihuli_fox_options();
while(have_posts()): the_post(); ?>
<main id="main" class="bf-paper bf-hub">
<h1><?php the_title(); ?></h1>
<?php the_content();
if(!post_password_required()):
switch($kind):
case 'archive': bf_archive(); break;
case 'about': ?>
<div class="bf-bento">
<section class="bf-person">
<?php if($c['avatar']): ?><img alt="" src="<?= esc_url($c['avatar']) ?>"><?php endif; ?>
<h2><?= esc_html($c['name'] ?: get_bloginfo('name')) ?></h2><em><?= esc_html($c['signature']) ?></em>
<p><?= nl2br(esc_html($s['bio']?:$c['verse'])) ?></p>
<?php if(trim($s['social'])!==''): ?>
<div class="bf-social">
<?php foreach(baihuli_social_rows($s['social']) as [$name,$address]):
    if($name==='')continue;
    $url=baihuli_social_url($address);
    if($url): ?>
<a href="<?= esc_url($url) ?>" <?= str_starts_with($url,'mailto:') || str_starts_with($address,'/')?'':'target="_blank" rel="noopener noreferrer"' ?>><?= esc_html($name) ?><span aria-hidden="true"> ↗</span></a>
<?php else: ?><span><?= esc_html($name) ?></span>
<?php endif; endforeach; ?>
</div>
<?php endif; ?></section>
<?php if($s['skills']): ?>
<section><h2>技术栈</h2><?= nl2br(esc_html($s['skills'])) ?></section>
<?php endif; ?>
<section><h2>写作领域</h2><?php bf_terms(get_categories()); ?></section>
<?php if(trim($s['site_history'])!==''): ?>
<section class="bf-history"><h2><?= esc_html($s['history_title']) ?></h2>
<?php foreach(preg_split('/\R/u',$s['site_history']) as $entry) if(trim($entry)!==''): ?>
<div><?= esc_html(trim($entry)) ?></div>
<?php endif; ?></section>
<?php endif; ?>
</div>
<?php break;
case 'friends': ?>
<div class="bf-bento">
<?php foreach(bf_lines($s['friends']) as $item):
    $url=bf_external($item[1]??''); if(!$url) continue; ?>
<a class="bf-friend" href="<?= $url ?>" target="_blank" rel="noopener">
<?php if($img=bf_external($item[3]??'')): ?><img loading="lazy" src="<?= $img ?>" alt=""><?php else: ?><b><?= esc_html(wp_html_excerpt($item[0],1)) ?></b><?php endif; ?>
<div><strong><?= esc_html($item[0]) ?> ↗</strong><div><?= esc_html($item[2]??'') ?></div></div></a>
<?php endforeach; ?>
</div>
<?php if(!$s['friends']) echo '<p>这里还没有收录站点。</p>';
if($s['apply'] && $s['comments'] && comments_open()){
    echo '<h2>申请友链</h2><p>'.nl2br(esc_html($s['friend_notice'])).'</p>';
    comments_template();
}
break;
endswitch;
endif; ?>
</main>
<?php endwhile; get_footer(); ?>

