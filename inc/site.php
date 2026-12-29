<?php
defined('ABSPATH') || exit;
function baihuli_article_features() {
    return ['toc'=>'自动目录（按二、三级标题生成）','progress'=>'阅读进度','numbers'=>'章节编号',
        'minutes'=>'预计阅读时间','highlight'=>'代码高亮','copy'=>'复制代码按钮','fold'=>'代码块折叠','lightbox'=>'图片灯箱',
        'line_numbers'=>'代码行号','inline_code'=>'行内代码高亮','tables'=>'表格样式','callouts'=>'彩色提示框','heading_rule'=>'章节渐变分隔线'];
}
function baihuli_visual_features() {
    return [
        'ring'=>'返回顶部进度环','reveal'=>'昼夜切换圆形扩散','loading_bar'=>'顶部加载进度条',
        'scrollbars'=>'纤细滚动条','selection'=>'蓝色文字选区','link_line'=>'链接下划线动画',
        'press'=>'按钮按压反馈','figures'=>'正文图片圆角与图注','fox_icon'=>'使用首页头像作为浏览器标签页图标'
    ];
}
function baihuli_site_defaults() {
    static $defaults;
    if(isset($defaults)) return $defaults;
    $defaults=array_fill_keys(array_keys(baihuli_article_features()+baihuli_visual_features()),1) + [
        'day'=>'','night'=>'','mode'=>'day','start'=>'','footer'=>'','fold_lines'=>16,'body_size'=>18,'body_spacing'=>186,
        'live'=>1,'history'=>1,'popular'=>1,'motion'=>1,'heatmap'=>1,'explore'=>1,'apply'=>1,
        'bio'=>'','skills'=>'','social'=>'','friends'=>'','lost'=>'',
        'views'=>1,'search'=>1,'switch'=>1,'top'=>1,'lines'=>2,'related'=>1,'comments'=>1,
        'emoji'=>1,'website'=>1,'badge'=>1,'seo'=>0,'description'=>'','share_image'=>''
    ];
    foreach(baihuli_controls() as $key=>$field) $defaults[$key]=$field[3];
    return $defaults;
}
function baihuli_site(){
    $defaults=baihuli_site_defaults();
    $stored=(array)get_option('baihuli_site',[]);
    // Seed the old display once. An explicitly cleared history stays hidden.
    if(!array_key_exists('site_history',$stored) && !empty($stored['start'])){
        $stored['site_history']=substr($stored['start'],0,10).'　本站上线';
    }
    return array_intersect_key($stored,$defaults)+$defaults;
}
// Read previous line-based backups too, including full-width separators.
function baihuli_social_rows($value){
    foreach(preg_split('/\R/u',(string)$value) ?: [] as $line){
        if(trim($line)==='')continue;
        [$name,$address]=array_pad(preg_split('/[|｜]/u',$line,2),2,'');
        yield [trim($name),trim($address)];
    }
}
function baihuli_social_url($address){
    if($address==='' || preg_match('~[\s\\\\<>]~u',$address))return '';
    if(str_starts_with($address,'/'))return str_starts_with($address,'//')?'':home_url($address);
    $email=preg_replace('/^mailto:/i','',$address);
    if(is_email($email))return 'mailto:'.$email;
    if(!preg_match('~^https?://~i',$address)){
        if(preg_match('~^[a-z][a-z0-9+.-]*:~i',$address))return '';
        $address='https://'.$address;
    }
    $parts=wp_parse_url($address);
    $host=$parts['host']??'';
    if(!str_contains($host,'.') || isset($parts['user']) || !preg_match('~^[\pL\pN-]+(?:\.[\pL\pN-]+)+$~uD',$host))return '';
    return esc_url_raw($address,['http','https']);
}
function baihuli_save_site($input) {
    $out = baihuli_clean_controls($input)+baihuli_site();
    foreach (['live','history','popular','motion','heatmap','explore','apply'] as $key) $out[$key]=(int)!empty($input[$key]);
    foreach (['bio','skills','friends','lost'] as $key) $out[$key]=sanitize_textarea_field($input[$key]??'');
    $social=[];
    foreach(baihuli_social_rows($input['social']??'') as $i=>[$name,$address]){
        $name=sanitize_text_field($name);
        if($name==='' || ($address!=='' && !baihuli_social_url($address))){
            if(isset($_POST['baihuli_draft']))continue;
            wp_send_json_error('关于我 → 社交链接第 '.($i+1).' 项，请填写名称并检查网址，纯文字请留空网址。',400);
        }
        $social[]=$name.'|'.$address;
    }
    $out['social']=implode("\n",$social);
    $out['fold_lines']=max(3,min(200,(int)$input['fold_lines']));
    $out['body_size']=max(15,min(22,(int)$input['body_size']));
    $out['body_spacing']=max(150,min(220,(int)$input['body_spacing']));
    $out['seo']=(int)!empty($input['seo']);
    $out['description']=sanitize_text_field($input['description'] ?? '');
    $out['share_image']=esc_url_raw($input['share_image'] ?? '', ['http','https']);
    foreach (['emoji','website','badge'] as $key) $out[$key]=(int)!empty($input[$key]);
    foreach (baihuli_article_features()+baihuli_visual_features() as $key=>$label) $out[$key]=(int)!empty($input[$key]);
    foreach (['day','night'] as $field) $out[$field] = esc_url_raw($input[$field] ?? '', ['http','https']);
    foreach (['views','search','switch','top','related','comments'] as $field) $out[$field] = (int)!empty($input[$field]);
    $out['lines'] = max(0,min(6,(int)($input['lines'] ?? 2)));
    $out['footer'] = wp_kses_post($input['footer'] ?? '');
    if (in_array($input['mode'] ?? '', ['day','night','system'],true)) $out['mode']=$input['mode'];
    $start = sanitize_text_field($input['start'] ?? '');
    if (strlen($start) === 16) $start .= ':00';
    $time = DateTimeImmutable::createFromFormat('!Y-m-d\TH:i:s',$start,wp_timezone());
    if (!$start || ($time && $time->format('Y-m-d\TH:i:s') === $start)) $out['start']=$start;
    else wp_send_json_error('起始时间无效，已保留原值。',400);
    return $out;
}
