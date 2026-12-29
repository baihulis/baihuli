<?php
defined('ABSPATH') || exit;
require_once __DIR__.'/transfer.php';
require_once __DIR__.'/profile-media.php';

function baihuli_footer_preview(){
    $names=bf_pages();
    $links=bf_page_links();
    $menus=[];
    foreach(wp_get_nav_menus() as $menu){
        $menus[$menu->term_id]=[
            'name'=>$menu->name,
            'labels'=>array_map(static fn($item)=>$item->title,baihuli_footer_items($menu->term_id)),
        ];
    }
    return [
        'enabled'=>(bool)baihuli_site()['explore'],
        'current'=>(int)(get_nav_menu_locations()['baihuli_footer']??0),
        'menus'=>$menus,
        'defaults'=>array_values(array_intersect_key($names,$links)),
        'missing'=>array_values(array_diff_key($names,$links)),
        'panel'=>admin_url('admin.php?page=baihuli#pages'),
    ];
}
add_action('admin_enqueue_scripts',static function($hook){
    if($hook!=='nav-menus.php' || ($_GET['action']??'')!=='locations' || !current_user_can('edit_theme_options'))return;
    $handle='baihuli-menu-locations';
    $path='/assets/custom/';
    $css=$path.'css/menu-locations.css';
    $js=$path.'js/menu-locations.js';
    wp_enqueue_style($handle,get_theme_file_uri($css),[],filemtime(get_theme_file_path($css)));
    wp_enqueue_script($handle,get_theme_file_uri($js),[],filemtime(get_theme_file_path($js)),true);
    wp_add_inline_script($handle,'window.baihuliFooterPreview='.wp_json_encode(baihuli_footer_preview(),
        JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT).';','before');
});

// Match by page identity before using template-only matches, so swapped templates can be repaired.
function baihuli_page_candidates(){
    $names=bf_pages();
    $matches=array_fill_keys(array_keys($names),[]);
    $templates=array_map(static fn($key)=>"bf-$key.php",array_keys($names));
    $args=['post_type'=>'page','post_status'=>['publish','private','draft','pending','future'],
        'numberposts'=>-1,'update_post_term_cache'=>false,'orderby'=>'ID','order'=>'ASC'];
    $queries=[['post_name__in'=>array_keys($names)],
        ['meta_key'=>'_wp_page_template','meta_compare'=>'IN','meta_value'=>$templates]];
    foreach($names as $name)$queries[]=['title'=>$name];
    $seen=[];
    foreach($queries as $query){
        foreach(get_posts($args+$query) as $post){
            if(isset($seen[$post->ID]))continue;
            $seen[$post->ID]=true;
            $keys=[];
            foreach($names as $key=>$label){
                if($post->post_name===$key || trim($post->post_title)===$label)$keys[]=$key;
            }
            if(!$keys && ($key=bf_section($post->ID)))$keys[]=$key;
            foreach($keys as $key)$matches[$key][]=$post;
        }
    }
    return $matches;
}

function baihuli_setup_pages(){
    $matches=baihuli_page_candidates();
    $counts=[];
    foreach($matches as $group)foreach($group as $post)$counts[$post->ID]=($counts[$post->ID]??0)+1;
    $result=[];
    foreach(bf_pages() as $key=>$label){
        $template="bf-$key.php";
        $group=$matches[$key];
        $post=$group[0]??null;
        if($post && (count($group)>1 || $counts[$post->ID]>1)){
            $result[$key]='名称或别名冲突，已跳过，请检查页面列表';
            continue;
        }
        if(!$post){
            $id=wp_insert_post(['post_type'=>'page','post_name'=>$key,'post_title'=>$label,
                'post_status'=>'publish','page_template'=>$template,
                'comment_status'=>$key==='friends' && baihuli_site()['apply']?'open':'closed'],true);
            if(is_wp_error($id) || !$id){
                $result[$key]='创建失败，请检查页面权限';
                continue;
            }
            $post=get_post($id);
            $message='已创建';
        }elseif(!current_user_can('edit_post',$post->ID)){
            $result[$key]='无权编辑，已跳过';
            continue;
        }elseif(bf_section($post->ID)!==$key){
            update_post_meta($post->ID,'_wp_page_template',$template);
            clean_post_cache($post->ID);
            $message='已修正模板';
        }else{
            $message='模板正确，未改动';
        }
        if(!$post || bf_section($post->ID)!==$key){
            $result[$key]='模板绑定失败，请检查页面';
            continue;
        }
        if($post->post_status!=='publish'||$post->post_password!=='')$message.='，保留非公开状态';
        $result[$key]=$message;
    }
    return $result;
}

add_action('wp_ajax_baihuli_setup_pages',static function(){
    check_ajax_referer('baihuli_panel','nonce');
    if(!current_user_can('edit_theme_options') || !current_user_can('edit_pages') || !current_user_can('publish_pages'))
        wp_send_json_error('需要主题管理和页面编辑、发布权限。',403);
    $lock='baihuli_setup_pages_lock';
    $started=(int)get_option($lock);
    if($started && $started<time()-120)delete_option($lock);
    if(!add_option($lock,time(),'',false))wp_send_json_error('正在处理页面，请稍后重试。',409);
    try{
        $result=baihuli_setup_pages();
        $pages=bf_page_links(true);
    }finally{
        delete_option($lock);
    }
    wp_send_json_success(compact('result','pages'));
});

function baihuli_panel_options() {
    return ['site'=>baihuli_site(), 'cover'=>baihuli_fox_options(), 'gallery'=>baihuli_gallery_config()];
}
function baihuli_panel_defaults(){
    return ['site'=>baihuli_site_defaults(),'cover'=>baihuli_fox_defaults(),'gallery'=>baihuli_gallery_defaults()];
}
function baihuli_panel_required(){
    if(!isset($_POST['required']))return null;
    if(!current_user_can('manage_options') || !in_array($_POST['required'],['0','1'],true))
        wp_send_json_error('无法修改 WordPress 讨论设置。',403);
    return (int)$_POST['required'];
}
function baihuli_panel_clean($origin=null,&$notes=[]) {
    $raw=$_POST['settings']??null;
    if(!is_string($raw)) wp_send_json_error('设置格式不正确。',400);
    $input=json_decode(wp_unslash($raw),true);
    $current=baihuli_panel_defaults();
    foreach ($current as $section=>$fields) {
        if (!is_array($input[$section] ?? null) || array_diff_key($fields,$input[$section])) {
            wp_send_json_error('配置不完整，请刷新后重试。',400);
        }
        foreach ($fields as $field=>$value) {
            if ($field==='ids' ? !is_array($input[$section][$field]) : !is_scalar($input[$section][$field])) {
                wp_send_json_error('设置格式不正确。',400);
            }
        }
    }
    $g=$input['gallery'];
    foreach($g['ids'] as $id) {
        if(!is_int($id) || $id<=0) wp_send_json_error('图库图片编号无效。',400);
    }
    if($origin!==null){
        baihuli_remap_import($input,$origin,$notes);
        $g=$input['gallery'];
    }
    $ids=array_unique($g['ids']);
    $gallery=['enabled'=>(int)!empty($g['enabled']),'timeline'=>(int)!empty($g['timeline']),
        'glass'=>(int)(empty($g['timeline']) && !empty($g['glass'])),
        'per_page'=>max(1,min(48,(int)$g['per_page'])),
        'ids'=>array_values(array_filter($ids,'wp_attachment_is_image'))];
    $start=$input['site']['start'];
    if ($start!=='' && !preg_match('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}(:\d{2})?$/D',$start)) wp_send_json_error('请检查网站运行起始时间。',400);
    $site=baihuli_save_site($input['site']);
    $cover=baihuli_fox_clean($input['cover']);
    return compact('site','cover','gallery');
}

add_action('wp_ajax_baihuli_panel_validate',static function(){
    check_ajax_referer('baihuli_panel','nonce');
    if(!current_user_can('edit_theme_options'))wp_send_json_error('权限不足。',403);
    if(isset($_POST['origin'])){
        $origin=is_string($_POST['origin']) ? json_decode(wp_unslash($_POST['origin']),true) : null;
        if(!is_array($origin) || !is_array($origin['images']??[]))
            wp_send_json_error('备份来源格式有误。',400);
        $notes=[];
        $settings=baihuli_panel_clean($origin,$notes);
        $thumbs=[];
        foreach($settings['gallery']['ids'] as $id) $thumbs[$id]=wp_get_attachment_image_url($id,'medium');
        wp_send_json_success(['settings'=>$settings,'notes'=>$notes,'thumbs'=>$thumbs,
            'images'=>baihuli_transfer_origin($settings['gallery']['ids'])['images']]);
    }
    wp_send_json_success(baihuli_panel_clean());
});
add_action('wp_ajax_baihuli_panel_save',static function(){
    check_ajax_referer('baihuli_panel','nonce');
    if (!current_user_can('edit_theme_options')) wp_send_json_error('权限不足。',403);
    $required=baihuli_panel_required();
    $data=baihuli_panel_clean();
    $keys=['site'=>'baihuli_site','cover'=>'baihuli_fox_profile','gallery'=>'baihuli_post_gallery'];
    foreach ($keys as $key=>$option) {
        update_option($option,$data[$key]);
        if (get_option($option)!==$data[$key]) wp_send_json_error('部分设置保存失败，请核对后重试。',500);
    }
    if($required!==null){
        update_option('require_name_email',(string)$required);
        if((int)get_option('require_name_email')!==$required)wp_send_json_error('主题已保存，讨论选项写入失败。',500);
    }
    wp_send_json_success($data);
});

// Only this authenticated POST sees the draft. No preview values enter the options table.
add_action('init',static function(){
    if (is_admin() || ($_SERVER['REQUEST_METHOD'] ?? '')!=='POST' || !isset($_POST['baihuli_draft'])) return;
    if (!is_string($_POST['baihuli_draft']) || !is_string($_POST['nonce']??null) || !current_user_can('edit_theme_options') || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['nonce'])),'baihuli_panel')) {
        wp_die('预览已过期，请刷新控制面板。','',['response'=>403]);
    }
    nocache_headers();
    show_admin_bar(false);
    $draft=baihuli_panel_clean();
    $required=baihuli_panel_required();
    if($required!==null) add_filter('pre_option_require_name_email',static fn()=>(string)$required);
    wp_set_current_user(0);
    add_filter('baihuli_initial_shade',static fn()=>($_POST['shade']??'')==='night'?'night':'day');
    foreach (['site'=>'baihuli_site','cover'=>'baihuli_fox_profile','gallery'=>'baihuli_post_gallery'] as $key=>$option) {
        add_filter('pre_option_'.$option,static fn()=>$draft[$key]);
    }
    add_action('wp_head',static function(){echo '<meta name="baihuli-preview" content="1">';});
    add_action('wp_footer',static function(){
        $section=sanitize_key($_POST['baihuli_draft']);
        ?>
        <script>
        document.addEventListener('submit',e=>e.preventDefault(),true);
        document.addEventListener('click',e=>{
            const link=e.target.closest('a');
            if(link && !link.getAttribute('href')?.startsWith('#')) e.preventDefault();
        },true);
        addEventListener('load',()=>{
            const section=<?= wp_json_encode($section) ?>;
            const target={list:'#content',discussion:'#comments',footer:'#footer',navigation_list:'#content'}[section];
            if(section==='search' && !document.body.classList.contains('no-search'))document.querySelector('.bf-dialog')?.showModal();
            if (target) document.querySelector(target)?.scrollIntoView();
        });
        </script>
        <?php
    },120);
},5);

function baihuli_panel_tabs() {
    return [
    'basic'=>['admin-settings','基础设置'], 'cover'=>['cover-image','首页封面'],
    'navigation'=>['menu','导航菜单'],'search'=>['search','搜索设置'],
    'list'=>['screenoptions','文章列表'], 'article'=>['media-document','文章详情'],
    'discussion'=>['admin-comments','评论设置'], 'colors'=>['art','背景与配色'],
    'pages'=>['admin-page','独立页面'],'footer'=>['align-wide','页脚设置'], 'seo'=>['search','SEO 设置'], 'backup'=>['backup','备份恢复']
    ];
}
add_action('admin_menu',static function(){
    $hook=add_menu_page('白狐狸主题控制面板','白狐狸主题','edit_theme_options','baihuli','baihuli_panel_screen','dashicons-art',61);
    add_action('load-'.$hook,static function(){
        if (current_user_can('upload_files')) wp_enqueue_media();
        foreach (['css','js'] as $type) {
            $file='/assets/custom/'.$type.'/panel.'.$type;
            $url=get_theme_file_uri($file);
            $version=filemtime(get_theme_file_path($file));
            if ($type==='css') wp_enqueue_style('baihuli-panel',$url,['dashicons'],$version);
            else wp_enqueue_script('baihuli-panel',$url,[],$version,true);
        }
    });
    $tabs=baihuli_panel_tabs();
    add_submenu_page('baihuli','白狐狸主题控制面板',$tabs['cover'][1],'edit_theme_options','baihuli');
    foreach ($tabs as $tab=>[$icon,$title]) {
        if ($tab!=='cover') add_submenu_page('baihuli','白狐狸主题',$title,'edit_theme_options','admin.php?page=baihuli#'.$tab);
    }
});
function baihuli_panel_screen() {
    $posts=get_posts(['numberposts'=>40,'post_status'=>'publish','has_password'=>false]);
    $articles=[];
    foreach ($posts as $post) $articles[]=['url'=>get_permalink($post),'title'=>get_the_title($post)];
    $options=baihuli_panel_options();
    $controls=baihuli_controls();
    $top=wp_get_nav_menu_object(get_nav_menu_locations()['baihuli_top']??0);
    $version=wp_get_theme()->get('Version');
    $thumbs=[];
    foreach ($options['gallery']['ids'] as $id) $thumbs[$id]=wp_get_attachment_image_url($id,'medium');
    $pages=bf_page_links();
    $unassigned=[];
    foreach(array_diff_key(bf_pages(),$pages) as $slug=>$name){
        $candidate=get_page_by_path($slug,OBJECT,['page']);
        if($candidate && $candidate->post_status==='publish' && $candidate->post_password===''
            && !get_page_template_slug($candidate) && current_user_can('edit_post',$candidate->ID)){
            $unassigned[$slug]=(int)$candidate->ID;
        }
    }
    $config=['tabs'=>baihuli_panel_tabs(),'settings'=>$options,'defaults'=>baihuli_panel_defaults(),'controls'=>$controls,'version'=>$version,
        'canSetupPages'=>current_user_can('edit_pages') && current_user_can('publish_pages'),
        'topMenu'=>$top ? ['name'=>$top->name,'id'=>(int)$top->term_id] : null,
        'origin'=>baihuli_transfer_origin($options['gallery']['ids']),
        'reading'=>['public'=>(bool)get_option('blog_public'),'front'=>get_option('show_on_front'),
            'https'=>wp_parse_url(home_url(),PHP_URL_SCHEME)==='https'],
        'manage'=>current_user_can('manage_options'),
        'nonce'=>wp_create_nonce('baihuli_panel'),'ajax'=>admin_url('admin-ajax.php'),
        'blog'=>get_post_type_archive_link('post') ?: home_url('/'),
        'home'=>home_url('/'),'articles'=>$articles,'thumbs'=>$thumbs,'avatar'=>baihuli_fox_defaults()['avatar'],
        'timezone'=>wp_timezone_string(),'required'=>(bool)get_option('require_name_email'),
        'features'=>baihuli_article_features(),'visual'=>baihuli_visual_features(),'upload'=>current_user_can('upload_files'),
        'pages'=>$pages,'unassigned'=>$unassigned,'missing'=>home_url('/?p=2147483647')];
    require __DIR__.'/panel-view.php';
}
