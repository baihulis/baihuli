<?php
defined('ABSPATH') || exit;

// Only explicit profile fields travel with a personal backup. Never download remote URLs.
function baihuli_profile_encode($path){
    if(!is_file($path) || !is_readable($path) || filesize($path)>min(4*MB_IN_BYTES,wp_max_upload_size()))return '';
    $size=wp_getimagesize($path);
    if(!$size || $size[0]*$size[1]>24000000)return '';
    $mime=wp_get_image_mime($path);
    if(!in_array($mime,['image/jpeg','image/png','image/webp'],true))return '';
    return 'data:'.$mime.';base64,'.base64_encode(file_get_contents($path));
}

function baihuli_profile_restore($encoded){
    if(!is_string($encoded) || strlen($encoded)>5600000 ||
        !preg_match('~^data:image/(jpeg|png|webp);base64,~D',$encoded,$match))
        return new WP_Error('profile_format','仅支持 JPG、PNG、WebP 图片，每张最大 4 MB。');
    $bytes=base64_decode(substr($encoded,strlen($match[0])),true);
    $size=$bytes ? @getimagesizefromstring($bytes) : false;
    if(!$size || $size['mime']!=='image/'.$match[1] || $size[0]*$size[1]>24000000 ||
        strlen($bytes)>min(4*MB_IN_BYTES,wp_max_upload_size()))
        return new WP_Error('profile_size','图片损坏、格式不符或超过上传限制。');
    $digest=hash('sha256',$bytes);
    $found=get_posts(['post_type'=>'attachment','post_status'=>'inherit','numberposts'=>1,
        'meta_key'=>'_baihuli_profile_digest','meta_value'=>$digest,'fields'=>'ids']);
    if($found && current_user_can('edit_post',$found[0]) && is_file(get_attached_file($found[0])))
        return wp_get_attachment_url($found[0]);

    require_once ABSPATH.'wp-admin/includes/file.php';
    require_once ABSPATH.'wp-admin/includes/image.php';
    require_once ABSPATH.'wp-admin/includes/media.php';
    $name='profile-'.substr($digest,0,16).'.'.($match[1]==='jpeg'?'jpg':$match[1]);
    $tmp=wp_tempnam($name);
    if(!$tmp)return new WP_Error('profile_tmp','无法创建临时文件。');
    try{
        if(file_put_contents($tmp,$bytes)!==strlen($bytes) || wp_get_image_mime($tmp)!==$size['mime'])
            return new WP_Error('profile_write','无法校验图片。');
        $id=media_handle_sideload(['name'=>$name,'tmp_name'=>$tmp,'size'=>strlen($bytes),'error'=>0],0);
        if(is_wp_error($id))return $id;
        update_post_meta($id,'_baihuli_profile_digest',$digest);
        return wp_get_attachment_url($id);
    }finally{
        if(is_file($tmp))wp_delete_file($tmp);
    }
}

add_action('wp_ajax_baihuli_profile_media',static function(){
    check_ajax_referer('baihuli_panel','nonce');
    if(!current_user_can('edit_theme_options') || !current_user_can('upload_files'))wp_send_json_error('没有媒体操作权限。',403);
    if(isset($_POST['image'])){
        $url=baihuli_profile_restore(wp_unslash($_POST['image']));
        if(is_wp_error($url) || !$url)wp_send_json_error('图片恢复失败，请检查文件和上传限制。',400);
        wp_send_json_success($url);
    }
    $url=$_POST['url']??'';
    $id=is_string($url)?attachment_url_to_postid(esc_url_raw(wp_unslash($url))):0;
    if(!$id || !current_user_can('edit_post',$id) || !wp_attachment_is_image($id))
        wp_send_json_error('请先从本站媒体库选择有权编辑的图片。',400);
    $root=realpath(wp_get_upload_dir()['basedir']);
    $path=realpath(get_attached_file($id) ?: '');
    if(!$root || !$path || !str_starts_with($path,$root.DIRECTORY_SEPARATOR))
        wp_send_json_error('未找到本站图片。',400);
    $encoded=baihuli_profile_encode($path);
    if(!$encoded)wp_send_json_error('仅支持本站 JPG、PNG、WebP，每张最大 4 MB。',400);
    wp_send_json_success($encoded);
});
