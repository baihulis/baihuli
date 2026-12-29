<?php
defined('ABSPATH') || exit;
if (post_password_required()) return;
$settings = baihuli_site();
?>
<section id="comments" class="bf-discussion" data-faces="<?= esc_attr($settings['faces']) ?>">
<h2><svg aria-hidden="true" viewBox="0 0 24 24"><path d="M5 17 3 22l6-3a10 8 0 1 0-4-2Z"/></svg><?= esc_html($settings['comment_title']) ?> <span class="bf-count"><?= (int)get_comments_number() ?></span></h2>
<?php if (have_comments()) : ?>
<ol class="bf-thread"><?php wp_list_comments(['style'=>'ol','callback'=>'baihuli_render_comment']); ?></ol>
<?php the_comments_pagination(); endif;
if (!comments_open()) { echo '<p>评论已关闭。</p></section>'; return; }
$visitor = wp_get_current_commenter();
$required = (bool)get_option('require_name_email');
$fields = [];
if($settings['comment_trap']){
    $fields['bf_contact_check']='<span hidden aria-hidden="true"><input type="text" name="bf_contact_check" value="" tabindex="-1" autocomplete="off"></span>';
}
foreach (['author'=>['昵称','text','name','M16 8a4 4 0 1 1-8 0 4 4 0 1 1 8 0M4 21a8 7 0 0 1 16 0'],
          'email'=>['邮箱','email','email','M2 5h20v14H2ZM2 5l10 8L22 5']] as $key=>[$label,$type,$autocomplete,$path]) {
    $value = $visitor[$key==='author' ? 'comment_author' : 'comment_author_email'];
    $fields[$key] = sprintf('<label class="bf-field"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="%s"/></svg><input id="%s" name="%s" type="%s" autocomplete="%s" maxlength="%d" value="%s" placeholder="%s" aria-label="%s" %s></label>',
        $path,$key,$key,$type,$autocomplete,$key==='author'?245:100,esc_attr($value),$label.($required?' *':'（选填）'),$label,$required?'required':'');
}
if ($settings['website']) {
    $fields['url']='<details class="bf-url" '.($visitor['comment_author_url']?'open':'').'><summary>网站</summary><input id="url" name="url" type="url" autocomplete="url" value="'.esc_attr($visitor['comment_author_url']).'" aria-label="网站（选填）" placeholder="https://" maxlength="200"></details>';
} else $fields['url']='';
if (has_action('set_comment_cookies','wp_set_comment_cookies') && get_option('show_comments_cookies_opt_in')) {
    $fields['cookies']='<label class="bf-remember"><input type="checkbox" id="wp-comment-cookies-consent" name="wp-comment-cookies-consent" value="yes" '.checked(!empty($visitor['comment_author_email']),true,false).'>记住我的信息</label>';
}
$fox='<svg viewBox="0 0 36 30" aria-hidden="true"><path d="M19 12 18 3l5 4 5-4-1 8 4 3-5 2-1 9 3 2H12C8 27 4 24 2 22q8-6 12 1 0-7 5-11ZM14 23l3 4M24 11h.2M31 4h4m-2-2v4"/></svg>';
$emoji = $settings['emoji'] ? '<button class="bf-emoji" type="button" hidden aria-label="插入表情" aria-expanded="false"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M9 10v1m6-1v1m-7 3q4 5 8 0"/></svg></button>' : '';
comment_form([
    'title_reply'=>esc_html($settings['reply_title']),'title_reply_to'=>'回复 %s','cancel_reply_link'=>'取消回复',
    'title_reply_before'=>'<h3 id="reply-title">','title_reply_after'=>$fox.'</h3>',
    'fields'=>$fields,'comment_notes_before'=>'','comment_notes_after'=>'',
    'logged_in_as'=>'<p class="bf-identity">已登录 · '.esc_html(wp_get_current_user()->display_name).'　<a href="'.esc_url(wp_logout_url(get_permalink())).'">退出</a></p>',
    'comment_field'=>'<textarea name="comment" id="comment" rows="4" maxlength="65525" placeholder="'.esc_attr($settings['comment_hint']).'" aria-label="评论内容" required></textarea>',
    'label_submit'=>esc_html($settings['send_label']),
    'submit_button'=>'<button name="%1$s" id="%2$s" class="bf-send" type="submit"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M2 10 22 2l-7 20-4-9ZM11 13 22 2"/></svg>%4$s</button>',
    'submit_field'=>'<div class="bf-send-row">'.$emoji.'%1$s %2$s</div>',
]);
?>
</section>

