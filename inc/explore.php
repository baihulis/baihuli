<?php
defined('ABSPATH') || exit;
require_once __DIR__.'/comment-view.php';

// Keep WordPress validation, moderation and cookie handling on the native endpoint.
add_filter('comment_post_redirect',static function($url,$comment){
    if(($_POST['bf_feedback']??'')!=='1') return $url;
    $status=wp_get_comment_status($comment);
    $parent=get_option('thread_comments') ? (int)$comment->comment_parent : 0;
    $html='';
    if(in_array($status,['approved','unapproved'],true)){
        $depth=1;
        $limit=get_option('thread_comments') ? (int)get_option('thread_comments_depth') : 1;
        for($id=$parent; $id && $depth<$limit; $depth++){
            $id=(int)(get_comment($id)->comment_parent ?? 0);
        }
        // Match the context WordPress provides to the normal comment walker.
        $previous=$GLOBALS['comment']??null;
        $GLOBALS['comment']=$comment;
        ob_start();
        try {
            baihuli_render_comment($comment,['max_depth'=>$limit],$depth);
        } finally {
            $html=ob_get_clean().'</li>';
            $GLOBALS['comment']=$previous;
        }
    }
    wp_send_json_success([
        'url'=>wp_validate_redirect($url,get_permalink($comment->comment_post_ID)),
        'pending'=>$status==='unapproved','html'=>$html,'parent'=>$parent,
        'prepend'=>!$parent && get_option('comment_order')==='desc',
        'count'=>(int)get_comments_number($comment->comment_post_ID)
    ]);
},99,2);

// Keep existing terms and relationships intact when switching themes.
add_filter('register_post_tag_taxonomy_args',static function($args){
    foreach(['show_ui','show_in_menu','show_in_nav_menus','show_in_quick_edit','show_admin_column','show_tagcloud'] as $key)
        $args[$key]=false;
    return $args;
});
add_filter('wp_sitemaps_taxonomies',static function($taxonomies){
    unset($taxonomies['post_tag']);
    return $taxonomies;
});
add_action('template_redirect',static function(){
    if(!is_tag() && !(is_page() && get_page_template_slug(get_queried_object_id())==='bf-tags.php'))return;
    wp_safe_redirect(bf_page_links()['archive']??((get_post_type_archive_link('post') ?: home_url('/')).'#content'),302);
    exit;
},5);
function bf_pages(){
    return ['archive'=>'文章归档','about'=>'关于我','friends'=>'友情链接'];
}
add_filter('theme_page_templates',static function($templates){
    foreach(bf_pages() as $key=>$label) $templates["bf-$key.php"]="白狐狸 · ".$label;
    return $templates;
});
function bf_section($id=0){
    $file=get_page_template_slug($id ?: get_queried_object_id());
    foreach(bf_pages() as $key=>$label) if($file==="bf-$key.php") return $key;
    return '';
}
add_filter('template_include',static function($file){
    return is_page() && bf_section() ? __DIR__.'/../explore-page.php' : $file;
});
function bf_page_links($refresh=false){
    static $links;
    if(!$refresh && isset($links)) return $links;
    $sections=bf_pages();
    $pages=get_posts([
        'post_type'=>'page','post_status'=>'publish','has_password'=>false,'numberposts'=>-1,
        'meta_key'=>'_wp_page_template','meta_compare'=>'IN',
        'meta_value'=>array_map(static fn($key)=>"bf-$key.php",array_keys($sections)),
        'update_post_term_cache'=>false,'orderby'=>['date'=>'DESC','ID'=>'DESC'],
    ]);
    $found=[];
    foreach($pages as $page){
        $key=bf_section($page->ID);
        if($key!=='') $found[$key]??=get_permalink($page);
    }
    $links=[];
    foreach($sections as $key=>$label) if(isset($found[$key])) $links[$key]=$found[$key];
    return $links;
}
function bf_links(){
    if(!baihuli_site()['explore']) return;
    $menu=baihuli_menu_anchors('baihuli_footer');
    if($menu){
        echo '<nav class="bf-explore" aria-label="探索本站">'.$menu.'</nav>';
        return;
    }
    $links=bf_page_links();
    if(!$links) return;
    echo '<nav class="bf-explore" aria-label="探索本站">';
    foreach($links as $key=>$url) printf('<a href="%s" %s>%s</a>',esc_url($url),is_page() && bf_section()===$key?'aria-current="page"':'',bf_pages()[$key]);
    echo '</nav>';
}
function bf_search_posts($term=''){
    $args=['post_type'=>'post','post_status'=>'publish','has_password'=>false,'numberposts'=>baihuli_site()[$term!==''?'search_results':'popular_results'],
        'update_post_meta_cache'=>false,'update_post_term_cache'=>str_contains((string)get_option('permalink_structure'),'%category%')];
    if($term!=='') $args['s']=$term;
    else $args+=['meta_key'=>'views','orderby'=>'meta_value_num'];
    $posts=get_posts($args);
    if(str_contains((string)get_option('permalink_structure'),'%author%'))update_post_author_caches($posts);
    return array_map(static fn($p)=>['title'=>wp_strip_all_tags(get_the_title($p))?:'无标题','url'=>get_permalink($p),'date'=>get_the_date('Y-m-d',$p)],$posts);
}
add_action('rest_api_init',static function(){
    register_rest_route('baihuli/v1','/search',[
        'methods'=>'GET','permission_callback'=>'__return_true',
        'args'=>['q'=>['type'=>'string','maxLength'=>80,'default'=>'']],
        'callback'=>static function($r){
            $s=baihuli_site();
            $q=trim(sanitize_text_field($r->get_param('q')??''));
            if(!$s['search'] || ($q!==''?!$s['live']:!$s['popular'])) return [];
            return bf_search_posts(wp_html_excerpt($q,80));
        }
    ]);
});
add_action('pre_get_posts',static function($query){
    if(!is_admin() && $query->is_main_query() && $query->is_search()){
        $query->set('post_type','post');
        $query->set('has_password',false);
    }
});
function bf_lines($value){
    foreach(explode("\n",$value) as $line){
        if(trim($line)!=='') yield array_map('trim',explode('|',$line));
    }
}
function bf_external($url){
    return preg_match('~^https?://~i',$url) ? esc_url($url,['https','http']) : '';
}
function baihuli_archive_rows(){
    // Keep complete post objects available to WordPress and permalink filters one batch at a time.
    $args=['post_type'=>'post','post_status'=>'publish','has_password'=>false,'numberposts'=>-1,
        'update_post_meta_cache'=>false,'update_post_term_cache'=>false];
    $ids=get_posts($args+['fields'=>'ids','orderby'=>['date'=>'DESC','ID'=>'DESC']]);
    $structure=(string)get_option('permalink_structure');
    $args['update_post_term_cache']=str_contains($structure,'%category%');
    $release=count($ids)>128 && !wp_using_ext_object_cache();
    foreach(array_chunk($ids,128) as $batch){
        // Release only cache entries added here, and never purge a persistent object cache.
        if($release) $uncached=array_keys(array_filter(wp_cache_get_multiple($batch,'posts'),static fn($value)=>$value===false));
        $posts=get_posts($args+['post__in'=>$batch,'orderby'=>'post__in']);
        if(str_contains($structure,'%author%')) update_post_author_caches($posts);
        foreach($posts as $post){
            yield (object)['post_date'=>$post->post_date,'post_title'=>$post->post_title,'url'=>get_permalink($post)];
        }
        unset($posts,$post);
        if($release && $uncached) wp_cache_delete_multiple($uncached,'posts');
    }
}
function bf_archive(){
    $total=0;
    $months=$counts=$years=[];
    foreach(baihuli_archive_rows() as $row){
        $total++;
        $date=substr($row->post_date,0,10);
        $years[substr($date,0,4)]=true;
        $months[substr($date,0,7)][]=$row;
        $counts[$date]=($counts[$date]??0)+1;
    }
    echo '<div class="bf-stats">'.$total.' 篇公开文章　'.count(get_categories()).' 个分类</div>';
    if(!$total) return;
    if(baihuli_site()['heatmap']){
        echo '<section class="bf-heat"><label>写作热力图 <select aria-label="年份">';
        foreach($years as $year=>$unused) echo '<option>'.(int)$year.'</option>';
        echo '</select></label><div class="bf-scroll"><div class="bf-days" data-days="'.esc_attr(wp_json_encode($counts)).'"></div></div><small>少　<i></i><i></i><i></i><i></i>　多</small><output>选择有记录的日期查看文章</output></section>';
    }
    $last='';
    foreach($months as $month=>$items){
        [$year,$m]=explode('-',$month);
        if($year!==$last) echo '<h2>'.(int)$year.'</h2>';
        $last=$year;
        echo '<section class="bf-monthly"><h3>'.(int)$m.' 月</h3>';
        $prev='';
        foreach($items as $row){
            $day=substr($row->post_date,0,10);
            printf('<a %s href="%s"><time>%s</time>%s</a>',$prev!==$day?'id="day-'.esc_attr($day).'"':'',esc_url($row->url),esc_html(substr($day,5)),esc_html($row->post_title?:'无标题'));
            $prev=$day;
        }
        echo '</section>';
    }
}
function bf_terms($terms){
    echo '<div class="bf-chips">';
    foreach($terms as $t) printf('<a href="%s">%s <small>%d</small></a>',esc_url(get_term_link($t)),esc_html($t->name==='linux'?'Linux':$t->name),(int)$t->count);
    echo '</div>';
}
function bf_context(){
    global $wp_query;
    $term=get_queried_object();
    $title=get_the_archive_title();
    if(is_category()) $title=esc_html($term->name==='linux'?'Linux':$term->name);
    echo '<header class="bf-paper bf-contextual"><h1>'.(is_search()?'搜索 · '.esc_html(get_search_query(false)):wp_kses_post($title)).'</h1>';
    if(is_archive()) echo wp_kses_post(get_the_archive_description());
    echo '<span>共 '.(int)$wp_query->found_posts.' 篇文章</span>';
    if(is_search() && baihuli_site()['search']) echo '　<button data-open-search>重新搜索 ↗</button>';
    if(is_category()) bf_terms(get_categories(['parent'=>$term->term_id]));
    echo '</header>';
}

