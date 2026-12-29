<?php

$profile = baihuli_fox_options();
$site=baihuli_site();
$lines = $profile['mode'] === 'fixed' ? [$profile['verse']] : preg_split('/\n[ \t]*\n+/', $profile['quotes']);
$lines = array_values(array_filter(array_map('trim', $lines), 'strlen'));
$version = substr(md5(wp_json_encode([$lines,$profile['mode'],$profile['speed']])),0,12);
if ($profile['mode'] === 'random' && $lines) $lines = [$lines[array_rand($lines)]];
$icons = [
 'search'=>'M20 20l-5-5 M17 10a7 7 0 1 1-14 0 7 7 0 1 1 14 0',
 'moon'=>'M21 13A9 9 0 1 1 11 3a7 7 0 0 0 10 10Z',
 'sun'=>'M17 12a5 5 0 1 1-10 0 5 5 0 1 1 10 0 M12 1v2m0 18v2M1 12h2m18 0h2M4 4l1.6 1.6M18.4 18.4 20 20M20 4l-1.6 1.6M5.6 18.4 4 20',
];
$icon = static function($name) use ($icons) {
 printf('<svg class="bf-%s" viewBox="0 0 24 24" aria-hidden="true"><path d="%s"/></svg>', $name, $icons[$name]);
};
?>
<div class="bf-cover">
  <div class="bf-tools">
   <button type="button" data-bf-search aria-label="搜索"><?php $icon('search'); ?></button>
   <button type="button" data-bf-mode aria-label="切换日夜模式"><?php $icon('moon'); $icon('sun'); ?></button>
  </div>
 
 <div class="bf-profile" style="color:<?= esc_attr($profile['color']) ?>;<?= $profile['shadow'] ? '' : 'text-shadow:none' ?>">
  <?php if ($profile['avatar'] !== '') : ?><img src="<?= esc_url($profile['avatar']) ?>" alt="" decoding="async" class="bf-avatar"><?php endif; ?>
  <h1><?= esc_html($profile['name'] ?: get_bloginfo('name')) ?></h1>
  <?php if ($profile['signature'] !== '') : ?><p class="bf-signature"><?= esc_html($profile['signature']) ?></p><?php endif; ?>
  <?php if ($lines) : ?>
  <p class="bf-verse" data-version="<?= esc_attr($version) ?>" data-speed="<?= $profile['typing'] ? (int)$profile['speed'] : 0 ?>" data-seconds="<?= (int)$profile['seconds'] ?>" data-lines="<?= esc_attr(wp_json_encode($lines)) ?>"><?= esc_html($lines[0]) ?></p>
  <?php endif; ?>
  <?php $links=iterator_to_array(baihuli_cover_links($site),false);
  if($links): ?>
  <nav class="bf-links" aria-label="首页导航">
   <?php
   foreach($links as [$title,$url]):
    if($url==='#content'): ?>
    <button type="button" data-bf-blog><?= esc_html($title) ?></button>
    <?php continue; endif;
    $host=wp_parse_url($url,PHP_URL_HOST);
    $blank=($site['new_window'] && $host && $host!==wp_parse_url(home_url(),PHP_URL_HOST));
   ?>
    <a href="<?= esc_url($url) ?>" <?= $blank?'target="_blank" rel="noopener"':'' ?>><?= esc_html($title) ?></a>
   <?php endforeach; ?>
  </nav>
  <?php endif; ?>
 </div>
</div>
