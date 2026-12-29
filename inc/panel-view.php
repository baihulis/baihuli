<?php defined('ABSPATH') || exit; ?>
<div class="wrap" id="bf-studio">
<script type="application/json" id="bf-config"><?= wp_json_encode($config,JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT) ?></script>
<header class="studio-head">
    <h1>白狐狸主题</h1>
    <div class="studio-actions">
        <span id="bf-state" role="status"></span>
        <a href="<?= esc_url(home_url('/')) ?>" target="_blank" rel="noopener"><i class="dashicons dashicons-external"></i>预览网站</a>
        <button type="submit" form="bf-form" id="bf-save"><i class="dashicons dashicons-saved"></i>保存设置</button>
    </div>
</header>
<div class="wp-header-end"></div>
<nav class="studio-tabs" aria-label="主题设置栏目"></nav>
<noscript>请启用 JavaScript 后使用控制面板。</noscript>
<div class="studio-work">
    <form id="bf-form" autocomplete="off">
        <div id="bf-fields"></div>
    </form>
    <section id="bf-preview" class="studio-card">
        <header class="studio-tools">
            <h2>实时预览</h2>
            <div class="studio-switch" aria-label="设备">
                <?php foreach (['desktop'=>'电脑','tablet'=>'平板','smartphone'=>'手机'] as $id=>$label) : ?>
                <button type="button" data-device="<?= $id ?>" aria-label="<?= $label ?>" title="<?= $label ?>"><i class="dashicons dashicons-<?= $id ?>"></i></button>
                <?php endforeach; ?>
            </div>
            <div class="studio-switch" aria-label="预览配色">
                <button type="button" data-shade="day" title="日间" aria-label="日间"><i class="dashicons dashicons-lightbulb"></i>日间</button>
                <button type="button" data-shade="night" title="夜间" aria-label="夜间"><svg width="16" height="16" viewBox="0 0 24 24" aria-hidden="true"><path d="M21 13A9 9 0 1 1 11 3a7 7 0 0 0 10 10Z" fill="none" stroke="currentColor" stroke-width="2"/></svg>夜间</button>
            </div>
        </header>
        <div id="bf-stage"><iframe title="白狐狸网站预览" sandbox="allow-scripts" tabindex="-1"></iframe></div>
        <div class="studio-caption"><span id="bf-sync" role="status"></span><button type="button" id="bf-reload"><i class="dashicons dashicons-update"></i>刷新预览</button></div>
    </section>
</div>
</div>
