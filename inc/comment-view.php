<?php
defined('ABSPATH') || exit;

// Only add restrictions to guest comments. Preserve spam, trash and moderation decisions.
add_filter('pre_comment_approved',static function($status,$data){
    if(!in_array($status,[1,'1',0,'0'],true) || !empty($data['user_id']) || is_user_logged_in()
        || !in_array($data['comment_type']??'',['','comment'],true)) return $status;
    $site=baihuli_site();
    if(!$site['comments']) return $status;
    if($site['comment_trap'] && ($_POST['bf_contact_check']??'')!=='') return 'spam';
    if($site['review_links'] && preg_match('~(?:https?://|\bwww\.|<a\s[^>]*href\s*=)~i',$data['comment_content']??'')) return 0;
    return $status;
},20,2);

function baihuli_render_comment($comment,$args,$depth) {
    $settings=baihuli_site();
    $profile=baihuli_fox_options();
    $post_author=(int)get_post_field("post_author",$comment->comment_post_ID);
    $owner = $post_author && (int)$comment->user_id === $post_author;
    $name = $owner && $profile['name'] ? $profile['name'] : (trim($comment->comment_author) ?: $settings['anonymous']);
    $url = get_comment_author_url($comment);
    ?>
    <li id="comment-<?= (int)$comment->comment_ID ?>" <?php comment_class('bf-message',$comment); ?>>
    <div class="bf-chat<?= $owner ? ' bf-host' : '' ?>" id="div-comment-<?= (int)$comment->comment_ID ?>">
        <?php if ($settings['avatars'] && get_option('show_avatars')) : ?>
            <?php if ($owner && $profile['avatar']) : ?>
                <img class="avatar" src="<?= esc_url($profile['avatar']) ?>" alt="">
            <?php elseif ($comment->comment_author_email && ($avatar=get_avatar($comment,48,'','',['loading'=>'lazy']))) : ?>
                <?= $avatar ?>
            <?php else : ?>
                <span class="avatar bf-guest" aria-hidden="true"><?= esc_html(wp_html_excerpt($name,1)) ?></span>
            <?php endif; ?>
        <?php endif; ?>
        <div class="bf-chat-text">
            <div class="bf-byline">
                <strong><?php if (!$owner && $url) : ?><a href="<?= esc_url($url) ?>" rel="nofollow ugc noopener" target="_blank"><?= esc_html($name) ?></a><?php else : echo esc_html($name); endif; ?></strong>
                <?php if ($owner && $settings['badge']) : ?><span class="bf-badge"><?= esc_html($settings['author_badge']) ?></span><?php endif; ?>
                <time datetime="<?= esc_attr(get_comment_date('c',$comment)) ?>"><?= esc_html(get_comment_date('m-d H:i',$comment)) ?></time>
            </div>
            <div class="bf-bubble"><?php comment_text($comment,$args); ?></div>
            <?php if ('0' === (string)$comment->comment_approved) : ?><small>评论已提交，等待审核。</small><?php endif; ?>
            <div class="bf-chat-links">
            <?php if ((string)$comment->comment_approved==="1") comment_reply_link(array_merge($args,['add_below'=>'div-comment','depth'=>$depth,'reply_text'=>'↩ 回复']),$comment);
            edit_comment_link('编辑'); ?>
            </div>
        </div>
    </div>
    <?php // WordPress closes the list item after its children.
}
