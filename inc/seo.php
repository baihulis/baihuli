<?php
defined('ABSPATH') || exit;

// Let core handle singular canonical URLs, titles and the site's search visibility.
add_filter('wp_robots',static function($robots){
    if(baihuli_site()['seo'] && (is_404() || is_search() || is_preview() || (is_singular() && get_post_field('post_password')!==''))){
        unset($robots['index']);
        $robots['noindex']=true;
    }
    return $robots;
});

function baihuli_seo_text($text){
    return trim(wp_strip_all_tags(wp_specialchars_decode((string)$text,ENT_QUOTES),true));
}

add_action('wp_head',static function(){
    $site=baihuli_site();
    if(!$site['seo'] || is_search() || is_404() || is_preview() || is_embed() || is_feed()) return;
    $description=$image=$url='';
    $post=get_queried_object();
    if(is_singular()){
        // Even a visitor who has entered the password must never share a protected excerpt.
        if(!($post instanceof WP_Post) || !is_post_publicly_viewable($post) || $post->post_password!=='') return;
        $url=wp_get_canonical_url($post) ?: get_permalink($post);
        $image=get_the_post_thumbnail_url($post,'large');
        $description=$post->post_excerpt ?: strip_shortcodes(excerpt_remove_blocks($post->post_content));
        if(is_page() && baihuli_seo_text($description)===''){
            $description=match(bf_section()){
                'archive'=>get_bloginfo('name').'的文章归档，按年月浏览已发布的文章。',
                'about'=>$site['bio'] ?: baihuli_fox_options()['verse'],
                'friends'=>get_bloginfo('name').'的友情链接。',
                default=>'',
            };
        }
        if(is_front_page() && $site['description']!=='') $description=$site['description'];
    }elseif(is_home()){
        $url=is_front_page()?home_url('/'):(get_post_type_archive_link('post') ?: home_url('/'));
        $description=$site['description'] ?: (get_bloginfo('description') ?: baihuli_fox_options()['signature']);
    }elseif(is_category() || is_tax()){
        $url=get_term_link($post);
        if(is_wp_error($url)) return;
        $description=$post->description ?: $post->name.'相关文章 · '.get_bloginfo('name');
    }else return;

    if(!is_singular()){
        if(is_paged()){
            $page=max(1,(int)get_query_var('paged'));
            // Preserve the archive identity, never campaign parameters from the request.
            global $wp_rewrite;
            $url=$wp_rewrite->using_permalinks() && !wp_parse_url($url,PHP_URL_QUERY)
                ? strtok(get_pagenum_link($page,false),'?')
                : add_query_arg('paged',$page,$url);
            $description='第 '.$page.' 页 · '.$description;
        }
        echo '<link rel="canonical" href="'.esc_url($url).'">'.PHP_EOL;
    }
    $description=wp_html_excerpt(baihuli_seo_text($description),150,'…');
    $image=$image ?: ($site['share_image'] ?: $site['day']);
    $title=baihuli_seo_text(wp_get_document_title());
    if($description!=='') echo '<meta name="description" content="'.esc_attr($description).'">'.PHP_EOL;
    $meta=['title'=>$title,'site_name'=>get_bloginfo('name'),'locale'=>get_locale(),'description'=>$description,
        'image'=>$image,'type'=>is_singular('post')?'article':'website','url'=>$url];
    foreach($meta as $key=>$value){
        if($value) echo '<meta property="og:'.$key.'" content="'.esc_attr($value).'">'.PHP_EOL;
    }
    if(!$site['schema'] || !is_singular('post')) return;
    $author=get_the_author_meta('display_name',$post->post_author);
    $schema=array_filter([
        '@context'=>'https://schema.org','@type'=>'BlogPosting',
        'headline'=>baihuli_seo_text(get_the_title($post)) ?: $title,
        'url'=>$url,'mainEntityOfPage'=>$url,'description'=>$description,
        'datePublished'=>get_the_date(DATE_W3C,$post),'dateModified'=>get_the_modified_date(DATE_W3C,$post),
        'author'=>$author?['@type'=>'Person','name'=>$author]:null,
        'image'=>$image,'inLanguage'=>get_bloginfo('language'),
    ]);
    echo '<script type="application/ld+json">'.wp_json_encode($schema,JSON_HEX_TAG|JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES).'</script>'.PHP_EOL;
},5);
