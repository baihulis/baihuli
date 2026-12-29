<?php
$site=baihuli_site();
$shade=apply_filters('baihuli_initial_shade','');
$skies=['day'=>$site['day'],'night'=>$site['night']];
?>
<!doctype html>
<html <?php language_attributes(); ?> class="fox-enabled <?= is_home() ? 'is-home' : 'bf-past' ?> <?= is_home() && $site['hide_home_scrollbar']?'bf-hide-scrollbar':'' ?> <?= $site['scrollbars']?'bf-scrollbars':'' ?>" data-mode="<?= esc_attr($site['mode']) ?>">
<head>
<meta charset="<?php bloginfo('charset'); ?>">
<meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">
<script>
(() => {
 const root=document.documentElement;
 const preview=<?= wp_json_encode($shade,JSON_HEX_TAG) ?>;
 let mode=preview||root.dataset.mode;
 try {if (!preview && <?= (int)$site['switch'] ?>) mode=localStorage.getItem('baihuli-mode') || mode;} catch {}
 root.classList.toggle('darkmode',mode==='night'||(mode==='system'&&matchMedia('(prefers-color-scheme:dark)').matches));
 const skies=<?= wp_json_encode($skies,JSON_HEX_TAG|JSON_HEX_AMP|JSON_UNESCAPED_SLASHES) ?>;
 const url=skies[root.classList.contains('darkmode')?'night':'day'];
 if(!url)return;
 const preload=document.createElement('link');
 preload.rel='preload';
 preload.as='image';
 preload.fetchPriority='high';
 preload.href=url;
 document.head.append(preload);
})();
</script>
<?php if($site['fox_icon'] && ($avatar=baihuli_fox_options()['avatar'])):
    // Keep WordPress touch and tile icons, but avoid competing browser icons.
    add_filter('site_icon_meta_tags',static fn($tags)=>array_filter($tags,
        static fn($tag)=>!str_contains($tag,'rel="icon"')));
?>
<link rel="icon" href="<?= esc_url($avatar) ?>">
<?php endif; ?>
<?php wp_head(); ?>
<style id="bf-custom-layout">
:root{
 --bf-columns:<?= (int)$site['card_columns'] ?>;
 --bf-corner:<?= (int)$site['card_radius'] ?>px;
 --bf-blur:<?= (int)$site['card_blur'] ?>px;
 --bf-card-day:<?= (int)$site['card_day']/100 ?>;
 --bf-card-night:<?= (int)$site['card_night']/100 ?>;
 --bf-paper-day:<?= (int)$site['paper_day']/100 ?>;
 --bf-paper-night:<?= (int)$site['paper_night']/100 ?>;
 --bf-nav-radius:<?= (int)$site['nav_radius'] ?>px;
 --bf-nav-opacity:<?= (int)$site['nav_opacity']/100 ?>;
 --bf-nav-blur:<?= (int)$site['nav_blur'] ?>px;
}
<?php foreach(['avatar_scale'=>'.bf-cover .bf-avatar','title_scale'=>'html .bf-profile h1','verse_scale'=>'.bf-cover .bf-verse'] as $key=>$selector):
    if((int)$site[$key]!==100) echo $selector.'{zoom:'.((int)$site[$key]/100).'}';
endforeach; ?>
</style>
</head>
<?php
$classes=[!$site['search']?'no-search':'',!$site['switch']?'no-mode':'',$site['motion']?'bf-motion':''];
foreach (['press','figures','selection','link_line','reveal'] as $key) if($site[$key]) $classes[]='bf-'.$key;
?>
<body <?php body_class($classes); ?>>
<?php wp_body_open(); ?>
<?php if($site['loading_bar']): ?><div class="bf-load" aria-hidden="true"></div><?php endif; ?>
<a class="screen-reader-text" href="#content">跳转到正文</a>
<?php foreach (['day','night'] as $type) : if(!$skies[$type])continue; ?>
<img class="bg-image <?= $type ?>" alt="" data-src="<?= esc_url($skies[$type]) ?>">
<?php endforeach; ?>
<script>
(() => {
 const sky=document.querySelector('html.darkmode .bg-image.night,html:not(.darkmode) .bg-image.day');
 if(sky){sky.fetchPriority='high';sky.src=sky.dataset.src;}
})();
</script>
<?php $fallback=$site['mode']==='night'?'night':'day'; if($skies[$fallback]): ?>
<noscript><img class="bg-image" alt="" src="<?= esc_url($skies[$fallback]) ?>"></noscript>
<?php endif; ?>
<div id="bf-toast" role="status"></div>
<dialog data-history-size="<?= (int)$site['recent_results'] ?>" data-shortcut="<?= (int)$site['shortcut'] ?>" data-mark="<?= (int)$site['mark_matches'] ?>" class="bf-dialog" aria-label="搜索文章" data-api="<?= esc_url(rest_url('baihuli/v1/search')) ?>" data-live="<?= (int)$site['live'] ?>" data-history="<?= (int)$site['history'] ?>" data-popular="<?= (int)$site['popular'] ?>">
<form action="<?= esc_url(home_url('/')) ?>" method="get">
<input type="search" name="s" placeholder="<?= esc_attr($site['search_hint']) ?>" value="<?= esc_attr(get_search_query(false)) ?>" required autofocus maxlength="80" aria-label="关键词" aria-controls="bf-results">
<button type="submit" aria-label="搜索"><i class="bf-icon bf-icon-search"></i></button>
<button type="button" data-bf-close aria-label="关闭">×</button>
</form>
<div id="bf-results" aria-live="polite"></div><small>↑ ↓ 选择　Enter 打开　Esc 关闭</small>
</dialog>
<?php if (is_home()) : $flow=baihuli_fox_options()['arrow_motion']; ?>
<section id="banner">
<?php get_template_part('template-parts/fox-cover'); ?>
<button type="button" <?= $site['cover_arrow']?'':'hidden' ?> class="cover-scroll-down <?= $flow ? 'bf-arrow-flow' : '' ?>" aria-label="向下浏览文章">
<i></i><?php if ($flow) echo '<i></i><i></i>'; ?>
</button>
</section>
<?php endif; ?>
<div id="content" tabindex="-1">
<?php get_template_part('template-parts/grid-navigation'); ?>
