<?php
$month = '';
$site=baihuli_site();
$views = $site['views'];
while (have_posts()) :
    the_post();
    $key = get_the_date('Y-m');
    if ($key !== $month) :
        if ($month !== '') echo '</section>';
        $month = $key;
        ?>
        <section class="bf-month">
        <h2><?= esc_html(get_the_date('Y 年 n 月')) ?></h2>
    <?php endif; ?>
    <article id="post-<?php the_ID(); ?>" class="bf-event">
        <time datetime="<?= esc_attr(get_the_date('Y-m-d')) ?>"><?= esc_html(get_the_date('m-d')) ?></time>
        <div class="bf-event-body">
            <h3><a href="<?php the_permalink(); ?>"><?= esc_html(get_the_title() ?: '无标题') ?><?php if($site['card_arrow']): ?><span aria-hidden="true">→</span><?php endif; ?></a></h3>
            <div class="bf-event-meta">
                <?php foreach (($site['card_category']?get_the_category():[]) as $category) : ?>
                    <a class="bf-topic" href="<?= esc_url(get_category_link($category)) ?>"><?= esc_html($category->name === 'linux' ? 'Linux' : $category->name) ?></a>
                <?php endforeach; ?>
                <?php if ($views) : ?>
                    <span><i class="bf-icon bf-icon-eye" aria-hidden="true"></i> <?= esc_html(baihuli_views(get_the_ID())) ?><span class="screen-reader-text"> 次阅读</span></span>
                <?php endif; ?>
            </div>
        </div>
    </article>
<?php endwhile; ?>
</section>
