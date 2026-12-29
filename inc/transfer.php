<?php
defined('ABSPATH') || exit;

// Ordinary backups use URLs. Personal backups import their embedded images separately.
function baihuli_transfer_origin($ids){
    $images=[];
    foreach($ids as $id) $images[$id]=wp_get_attachment_url($id) ?: '';
    return [
        'home'=>home_url('/'),'uploads'=>wp_get_upload_dir()['baseurl'],
        'avatar'=>baihuli_fox_defaults()['avatar'],'timezone'=>wp_timezone_string(),
        'images'=>$images,
    ];
}

function baihuli_import_attachment($url,$uploads){
    if(!is_string($url) || !$url || !$uploads) return 0;
    $prefix=trailingslashit($uploads);
    if(!str_starts_with($url,$prefix)) return 0;
    $relative=substr($url,strlen($prefix));
    $target=trailingslashit(wp_get_upload_dir()['baseurl']).$relative;
    $id=attachment_url_to_postid($target);
    return $id && wp_attachment_is_image($id) ? $id : 0;
}

function baihuli_remap_import(&$input,$origin,&$notes){
    foreach(['home','uploads','avatar','timezone'] as $key){
        if(isset($origin[$key]) && !is_string($origin[$key])) wp_send_json_error('配置来源无效。',400);
    }
    $home=$origin['home']??'';
    $uploads=$origin['uploads']??'';
    $different=$home!=='' && untrailingslashit($home)!==untrailingslashit(home_url('/'));
    $site=&$input['site'];
    $ids=&$input['gallery']['ids'];
    if(!$home && $ids)$notes[]='旧备份没有来源信息，图片编号只适合同站恢复。';
    if($different)$notes[]='请核对首屏链接和媒体。顶部及页脚菜单请在本站「外观 → 菜单」中绑定。';
    if(!empty($origin['timezone']) && $origin['timezone']!==wp_timezone_string() && $site['start']){
        $notes[]='两站时区不同，建站时间按本站时区解释，请核对。';
    }
    $mapped=[];
    foreach(array_unique($ids) as $id){
        $url=$origin['images'][$id]??'';
        if(!$different && (!$home || ($url && $url===wp_get_attachment_url($id)))) $found=$id;
        else $found=baihuli_import_attachment($url,$uploads);
        if($found && wp_attachment_is_image($found)) $mapped[]=$found;
    }
    $missing=count($ids)-count(array_unique($mapped));
    if($missing) $notes[]="有 {$missing} 张图库图片未匹配或重复，将跳过。";
    $ids=$mapped;

    $avatar=&$input['cover']['avatar'];
    if($avatar!=='' && ($avatar===($origin['avatar']??null) || baihuli_bundled_avatar($avatar))){
        $avatar=baihuli_fox_defaults()['avatar'];
        $notes[]='旧主题内置头像已移除。请从媒体库重新选择，或使用含图片的个人备份。';
    }
    if(!$different) return;
    $fallback=['avatar'=>baihuli_fox_defaults()['avatar'],'day'=>'','night'=>'','share_image'=>''];
    foreach(['avatar'=>'头像','day'=>'日间背景','night'=>'夜间背景','share_image'=>'分享图片'] as $key=>$label){
        $url=$key==='avatar' ? $avatar : $site[$key];
        if(!$url || !$uploads || !str_starts_with((string)$url,trailingslashit($uploads))) continue;
        $id=baihuli_import_attachment($url,$uploads);
        $target=$id ? wp_get_attachment_url($id) : $fallback[$key];
        if(!$id) $notes[]=$label.'在本站媒体库中未找到，将使用默认设置。';
        if($key==='avatar') $avatar=$target;
        else $site[$key]=$target;
    }
}
