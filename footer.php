<?php
$site=baihuli_site();
bf_links();
$start=DateTimeImmutable::createFromFormat('!Y-m-d\TH:i:s',$site['start'],wp_timezone());
$elapsed=$start ? time()-$start->getTimestamp() : -1;
if ($elapsed>=0 || $site['footer']) : ?>
<footer id="footer" class="bf-footer">
<?php if ($elapsed>=0) : ?>
<div class="bf-uptime"><span><?= esc_html($site['uptime_label']) ?></span>
<span role="timer" data-site-start="<?= $start->getTimestamp() ?>"><?= sprintf('%d 天 %02d 时 %02d 分 %02d 秒',intdiv($elapsed,86400),intdiv($elapsed,3600)%24,intdiv($elapsed,60)%60,$elapsed%60) ?></span></div>
<?php endif; ?>
<?php if ($site['footer']) : ?><div class="bf-credits"><?= wp_kses_post($site['footer']) ?></div><?php endif; ?>
</footer>
<?php endif; ?>
</div>
<?php if ($site['top']) : ?>
<button class="bf-top-link" data-distance="<?= (int)$site['top_distance'] ?>" type="button" aria-label="回到顶部" inert>
    <svg viewBox="0 0 48 48" aria-hidden="true" fill="none" stroke="currentColor" stroke-linecap="round">
        <?php if($site['ring']): ?>
        <circle cx="24" cy="24" r="22" stroke-width="2" opacity=".13"/>
        <circle class="bf-ring" cx="24" cy="24" r="22" stroke-width="2.5" pathLength="100" stroke-dasharray="100" stroke-dashoffset="100" transform="rotate(-90 24 24)"/>
        <?php endif; ?>
        <path d="M16 24l8-8 8 8M24 17v15" stroke-width="2.4" stroke-linejoin="round"/>
    </svg>
</button>
<?php endif; ?>
<?php wp_footer(); ?>
</body></html>
