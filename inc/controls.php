<?php
defined('ABSPATH') || exit;

// Metadata shared by defaults, sanitization, backup migration and panel controls.
function baihuli_controls(){
    return [
        'history_title'=>['about','栏目标题','text','建站历程'],
        'site_history'=>['about','历程内容（每行一条，留空隐藏整个栏目）','area',''],
        'search_hint'=>['search','搜索框提示','text','搜索文章…'],
        'search_results'=>['search','实时匹配条数','number',6,1,15],
        'popular_results'=>['search','热门文章条数','number',6,1,15],
        'recent_results'=>['search','最近搜索条数','number',5,1,20],
        'shortcut'=>['search','Ctrl / ⌘ + K 快捷键','switch',1],
        'mark_matches'=>['search','高亮匹配关键词','switch',1],
        'top_distance'=>['basic','滚动多少像素后显示返回顶部','number',400,0,3000],
        'hide_home_scrollbar'=>['cover','首页隐藏右侧滚动条','switch',1],
        'menu_links'=>['navigation','自定义链接，每行填 名称|网址','area','博客|#content'],
        'new_window'=>['navigation','外部链接在新标签页打开','switch',0],
        'show_brand'=>['navigation','显示导航栏站名','switch',1],
        'nav_radius'=>['nav_glass','导航圆角（像素）','number',18,0,30],
        'nav_opacity'=>['nav_glass','背景不透明度（%）','number',85,55,100],
        'nav_blur'=>['nav_glass','背景模糊（像素）','number',23,0,40],
        'cover_arrow'=>['cover','显示下拉箭头','switch',1],
        'avatar_scale'=>['cover','头像大小（%）','number',100,50,150],
        'title_scale'=>['cover','标题大小（%）','number',100,70,140],
        'verse_scale'=>['cover','寄语大小（%）','number',100,75,130],
        'card_columns'=>['list','桌面端卡片列数','choice','2',['1'=>'单列','2'=>'双列','3'=>'三列']],
        'card_radius'=>['list','卡片圆角（像素）','number',17,0,40],
        'card_blur'=>['list','毛玻璃模糊（像素）','number',12,0,32],
        'card_day'=>['list','日间毛玻璃不透明度（%）','number',62,30,100],
        'card_night'=>['list','夜间毛玻璃不透明度（%）','number',76,30,100],
        'card_time'=>['list','显示发布日期','switch',1],
        'card_category'=>['list','显示文章分类','switch',1],
        'card_arrow'=>['list','显示阅读箭头','switch',1],
        'sticky_label'=>['list','置顶标记文字','text','置顶'],
        'post_time'=>['article','显示发布日期','switch',1],
        'post_category'=>['article','显示文章分类','switch',1],
        'toc_label'=>['article','目录标题','text','文章目录'],
        'toc_open'=>['article','桌面端默认展开目录','switch',1],
        'toc_mobile'=>['article','手机端默认展开目录','switch',0],
        'paper_day'=>['article','日间正文不透明度（%）','number',89,50,100],
        'paper_night'=>['article','夜间正文不透明度（%）','number',93,50,100],
        'comment_title'=>['discussion','讨论区标题','text','讨论'],
        'reply_title'=>['discussion','表单标题','text','加入讨论'],
        'comment_hint'=>['discussion','输入框提示','text','说点什么吧…'],
        'send_label'=>['discussion','发送按钮文字','text','发送评论'],
        'anonymous'=>['discussion','匿名访客称呼','text','匿名访客'],
        'author_badge'=>['discussion','博主标识文字','text','博主'],
        'avatars'=>['discussion','显示评论头像','switch',1],
        'comment_trap'=>['moderation','过滤自动填写隐藏字段的评论','switch',1],
        'review_links'=>['moderation','访客评论含链接时送审','switch',0],
        'schema'=>['seo','输出文章结构化数据（JSON-LD）','switch',1],
        'faces'=>['discussion','可选表情，用空格分隔','area','🙂 😄 😂 😉 🥳 🤔 😅 😍 🥹 😎 👍 👏 🙏 🎉 💡 ✨ ❤️ 🦊'],
        'uptime_label'=>['footer','运行时间前缀','text','本站已运行'],
        'lost_text'=>['missing','说明文字','text','你寻找的页面，可能藏进云层里了。'],
        'friend_notice'=>['friends','申请说明','area','请在评论中留下站点名称、网址、简介和头像链接。评论可能公开，请勿填写私人信息。友链由博主手动收录。'],
    ];
}
function baihuli_clean_controls($input){
    $result=[];
    foreach(baihuli_controls() as $key=>$field){
        [, $label,$type,$default]=$field;
        $value=$input[$key]??$default;
        switch($type){
            case 'number': $value=max($field[4],min($field[5],(int)$value)); break;
            case 'switch': $value=(int)!empty($value); break;
            case 'choice':
                $choices=$field[4];
                $value=isset($choices[$value])?(string)$value:$default;
                break;
            case 'area': $value=$key==='menu_links' ? trim(wp_strip_all_tags($value)) : sanitize_textarea_field($value); break;
            default: $value=sanitize_text_field($value);
        }
        if($value==='' && !in_array($key,['lost_text','menu_links','uptime_label','comment_hint','sticky_label'],true)) $value=$default;
        $result[$key]=$value;
    }
    foreach(bf_lines($result['menu_links']) as $row){
        if($row[0]==='' || count($row)!==2 || !baihuli_nav_url($row[1]))
            wp_send_json_error('请填写每项的名称和有效链接，不要使用竖线。支持 https://、/站内路径、#content 和 @about。',400);
    }
    return $result;
}
function baihuli_nav_url($url){
    if($url==='#content' || $url==='@about')return $url;
    if(preg_match('~^/(?!/)~',$url)) return home_url($url);
    return bf_external($url) && wp_parse_url($url,PHP_URL_HOST) ? $url : '';
}
function baihuli_is_tag_link($item){
    return $item->object==='post_tag' || ($item->object==='page' && get_page_template_slug($item->object_id)==='bf-tags.php');
}
add_filter('wp_nav_menu_objects',static function($items,$args){
    if(($args->theme_location??'')!=='baihuli_top')return $items;
    return array_filter($items,static fn($item)=>!baihuli_is_tag_link($item));
},10,2);
add_filter('nav_menu_link_attributes',static function($attrs,$item,$args){
    if(($args->theme_location??'')!=='baihuli_top')return $attrs;
    $host=wp_parse_url($attrs['href']??'',PHP_URL_HOST);
    if($host && $host!==wp_parse_url(home_url(),PHP_URL_HOST) && baihuli_site()['new_window']){
        $attrs['target']='_blank';
        $attrs['rel']=trim(($attrs['rel']??'').' noopener');
    }
    return $attrs;
},10,3);
// Use the same visible items for the public footer and the menu location preview.
function baihuli_footer_items($id){
    if(!$id)return [];
    return array_values(array_filter(wp_get_nav_menu_items($id)?:[],static function($item){
        return empty($item->_invalid) && !baihuli_is_tag_link($item) && esc_url($item->url)!=='';
    }));
}
function baihuli_menu_anchors($location){
    $id=get_nav_menu_locations()[$location]??0;
    if(!$id) return '';
    $site=baihuli_site();
    $home=home_url('/');
    $blog=get_post_type_archive_link('post') ?: $home;
    $html='';
    foreach(baihuli_footer_items($id) as $item){
        $url=$item->url;
        $is_blog=untrailingslashit($url)===untrailingslashit($blog);
        $current=$is_blog ? is_home() : match($item->type){
            'taxonomy'=> (is_category() || is_tax()) &&
                get_queried_object()->taxonomy===$item->object && get_queried_object_id()===(int)$item->object_id,
            'post_type'=> is_singular() && get_queried_object_id()===(int)$item->object_id,
            default=> untrailingslashit($url)===untrailingslashit(get_pagenum_link(1,false)),
        };
        $host=wp_parse_url($url,PHP_URL_HOST);
        $blank=$item->target==='_blank' || ($site['new_window'] && $host && $host!==wp_parse_url($home,PHP_URL_HOST));
        $rel=trim($item->xfn.($blank?' noopener':''));
        $html.='<a href="'.esc_url($url).'"'.($current?' aria-current="page"':'').
            ($blank?' target="_blank"':'').($rel?' rel="'.esc_attr($rel).'"':'').'>'.esc_html($item->title).'</a>';
    }
    return $html;
}
function baihuli_cover_links($site){
    foreach(bf_lines($site['menu_links']) as $line){
        $url=baihuli_nav_url($line[1]??'');
        if($url==='@about') $url=bf_page_links()['about']??'';
        if($url)yield [$line[0],$url];
    }
}
