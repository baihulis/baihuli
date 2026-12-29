<?php get_header(); ?>
<main id="main" class="bf-lost">
<svg viewBox="0 0 160 110" width="160" fill="none" stroke="currentColor" stroke-linejoin="round" aria-hidden="true">
<path d="M43 96Q15 95 9 52Q31 51 49 70L68 38 65 7 87 23 112 8 108 39 121 48 98 60 107 95Z M68 38 87 55 108 39M87 55 98 60 85 94 64 65 87 55M65 7 87 55 112 8 M49 70 64 65 43 96 9 52 M64 65 68 38 M87 55 107 95"/>
<g fill="currentColor"><circle cx="87" cy="55" r="2"/><circle cx="64" cy="65" r="2"/><circle cx="108" cy="39" r="2"/><circle cx="49" cy="70" r="2"/></g></svg>
<strong>404</strong>
<?php if (trim(baihuli_site()['lost']) !== ''): ?>
<h1><?= esc_html(baihuli_site()['lost']) ?></h1>
<?php else: ?><h1 class="screen-reader-text">页面未找到</h1><?php endif; ?>
<?php if(baihuli_site()['lost_text']!==''): ?><p><?= esc_html(baihuli_site()['lost_text']) ?></p><?php endif; ?>
<a href="<?= esc_url(home_url('/')) ?>">返回首页</a><a href="<?= esc_url(get_post_type_archive_link('post') ?: home_url('/')) ?>#content">浏览文章</a>
<?php if(baihuli_site()['search']): ?><button data-open-search>搜索文章</button><?php endif; ?>
</main>
<?php get_footer(); ?>
