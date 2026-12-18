<?php
if (!defined('ABSPATH')) exit;
function luit_cco_types(){  $types=get_post_types(['show_ui'=>true],'objects'); uasort($types,fn($a,$b)=>strnatcasecmp($a->labels->name,$b->labels->name)); return $types; }
/** Classify admin-visible post types using their registration properties. */
function luit_cco_is_technical_type( $type ) {
    // Media is a normal content type despite its special admin screen.
    if ( in_array( $type->name, ['post', 'page', 'attachment'], true ) ) {
        return false;
    }
    // Core and builder infrastructure can register as public content.
    $infrastructure = ['nav_menu_item', 'wp_block', 'wp_template', 'wp_template_part', 'wp_navigation', '_pods_template', 'fl-theme-layout', 'fl-builder-template', 'gravityview', 'wp_global_styles', 'wp_font_family', 'wp_font_face'];
    if ( in_array( $type->name, $infrastructure, true ) ) {
        return true;
    }
    // Private editorial types with their own menu remain visible by default.
    return ! $type->public && ! $type->publicly_queryable && true !== $type->show_in_menu;
}
function luit_cco_configs(){ $v=get_option('luit_cco_layouts',[]); return is_array($v)?$v:[]; }
function luit_cco_fields($type,$post_id=0){
    $out=[];
    $acf_storage_patterns=[];
    foreach (['title'=>__('Title','custom-column-organizer'),'author'=>__('Author','custom-column-organizer'),'date'=>__('Date','custom-column-organizer'),'comments'=>__('Comments','custom-column-organizer'),'thumbnail'=>__('Featured image','custom-column-organizer'),'status'=>__('Status','custom-column-organizer'),'id'=>__('ID','custom-column-organizer'),'excerpt'=>__('Excerpt','custom-column-organizer')] as $key=>$label) $out['wp:'.$key]=['label'=>$label,'source'=>'WordPress','key'=>$key,'kind'=>$key,'sort'=>in_array($key,['title','author','date','comments','id'],true)];
    if(!post_type_supports($type,'author') || !current_user_can(get_post_type_object($type)->cap->edit_others_posts)) { $out['wp:author']['inline_blocked']=true; $out['wp:author']['author_blocked']=true; }
    if(!post_type_supports($type,'comments')) unset($out['wp:comments']);
    if($type==='attachment') $out['wp:parent']=['label'=>__('Uploaded to','custom-column-organizer'),'source'=>'WordPress','key'=>'parent','kind'=>'parent','sort'=>false];
    foreach(get_object_taxonomies($type,'objects') as $tax) if($tax->show_ui) $out['tax:'.$tax->name]=['label'=>$tax->labels->singular_name,'source'=>'Taxonomy','key'=>$tax->name,'kind'=>'taxonomy','sort'=>false];
    $add=function($source,$key,$label,$kind,$sort=false,$extra=[]) use (&$out){ if(!is_string($key)||$key===''||is_protected_meta($key,'post')||luit_cco_sensitive_field($key,$kind)) return; $out[strtolower($source).':'.$key]=array_merge(['label'=>$label,'source'=>$source,'key'=>$key,'kind'=>$kind,'sort'=>$sort],$extra); };
    foreach(luit_cco_pods_fields($type) as $k=>$f) $add('Pods',$k,$f['label'],$f['kind'],$f['sort'],$f);
    if(function_exists('acf_get_field_groups')&&function_exists('acf_get_fields')) foreach(acf_get_field_groups($post_id?['post_type'=>$type,'post_id'=>$post_id]:['post_type'=>$type]) as $group) foreach((acf_get_fields($group)?:[]) as $f){ $k=$f['name']??''; $kind=$f['type']??'text'; $acf_storage_patterns=array_merge($acf_storage_patterns,luit_cco_acf_storage_patterns($f)); $add('ACF',$k,$f['label']??$k,$kind,in_array($kind,['text','number','range','date_picker','date_time_picker','time_picker','true_false','email','url','radio','button_group'],true)||($kind==='select'&&empty($f['multiple'])),['cardinality'=>$kind==='relationship'?'multi':($kind==='post_object'?(empty($f['multiple'])?'single':'multi'):'unknown'),'choices'=>in_array($kind,['select','radio','button_group','checkbox'],true)?($f['choices']??[]):[],'group'=>$group['title']??'','field_key'=>$f['key']??'', 'inline_blocked'=>!empty($f['conditional_logic'])||!empty($f['readonly'])||!empty($f['disabled'])||!empty($f['bidirectional']), 'subfields'=>$kind==='repeater'?array_values(array_map(fn($sub)=>['key'=>$sub['name'],'label'=>$sub['label']??$sub['name']],array_filter($f['sub_fields']??[],fn($sub)=>!empty($sub['name'])))):[]]); }
    // Registered metadata and bounded discovery of existing public keys. Never expose protected keys.
    foreach(get_registered_meta_keys('post',$type) as $k=>$f) $add('Meta',$k,$k,$f['type']??'text',in_array($f['type']??'',['string','integer','number','boolean'],true));
    if ( current_user_can( get_post_type_object($type)->cap->edit_posts ) ) {
        global $wpdb;
        // Request-local cache: newly added metadata is discovered on the next request.
        wp_cache_add_non_persistent_groups( ['luit_cco_meta_keys'] );
        $cache_key = 'keys_' . $type;
        $keys = wp_cache_get( $cache_key, 'luit_cco_meta_keys' );
        if ( false === $keys ) {
            // No core API lists distinct public metadata keys for a specific post type.
            // A bounded query avoids loading all posts and their metadata into memory.
            $keys = $wpdb->get_col( $wpdb->prepare( "SELECT DISTINCT m.meta_key FROM {$wpdb->postmeta} m INNER JOIN {$wpdb->posts} p ON p.ID=m.post_id WHERE p.post_type=%s AND m.meta_key NOT LIKE %s ORDER BY m.meta_key LIMIT 500", $type, $wpdb->esc_like('_').'%' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery -- No equivalent core API; bounded read-only discovery, cached below.
            wp_cache_set( $cache_key, $keys, 'luit_cco_meta_keys' );
        }
        foreach ( $keys as $k ) if ( !isset($out['meta:'.$k]) ) $add('Meta',$k,$k,'text',true);
    }
    foreach($out as $id=>$f) if(in_array($f['source'],['Pods','ACF'],true)) unset($out['meta:'.$f['key']]);
    foreach($out as &$f) if($f['source']==='Meta') foreach($acf_storage_patterns as $pattern) if(preg_match($pattern,$f['key'])){$f['internal_storage']=true;break;} unset($f);
    foreach($out as $id=>&$f) {$f['technical']=luit_cco_technical_field($f);$f['inline_editable']=luit_cco_inline_supported($f);$f['editor_editable']=luit_cco_edit_mode($f,['edit'=>'editor'])==='editor';$f['filterable']=$type!=='attachment'&&luit_cco_filter_supported($f);} unset($f);
    return $out;
}
/** Match only storage paths derived from active ACF definitions. */
function luit_cco_acf_storage_patterns($field,$prefix=''){
    $name=$field['name']??'';
    if(!is_string($name)||$name==='')return [];
    $path=$prefix.preg_quote($name,'~');
    $kind=$field['type']??'';
    $patterns=$prefix!==''?['~^'.$path.'$~D']:[];
    $child_prefix=$path.($kind==='repeater'||$kind==='flexible_content'?'_[0-9]+_':'_');
    $children=$field['sub_fields']??[];
    if($kind==='flexible_content')foreach($field['layouts']??[] as $layout)$children=array_merge($children,$layout['sub_fields']??[]);
    if(in_array($kind,['repeater','group','flexible_content'],true))foreach($children as $child)$patterns=array_merge($patterns,luit_cco_acf_storage_patterns($child,$child_prefix));
    return $patterns;
}
function luit_cco_sensitive_field($key,$kind){return $kind==='password'||in_array(strtolower($key),['password','post_password','user_pass'],true);}
function luit_cco_technical_field($f){
    return !empty($f['internal_storage']) || ($f['source']==='Pods' && in_array($f['key'],['ID','id','post_title','post_author','post_date','post_date_gmt','post_modified','post_modified_gmt','post_content','post_content_filtered','post_excerpt','post_status','post_name','post_parent','post_type','post_mime_type','guid','ping_status','comment_status','comment_count','menu_order','to_ping','pinged','comments','permalink'],true));
}
function luit_cco_layout($type){ return luit_cco_profile_layout($type,luit_cco_profile_id($type)); }
function luit_cco_descriptor($id, $fields) {
    if (!is_string($id)) return null;
    $id = luit_cco_canonical_id($id, $fields);
    if (!isset($fields[$id])) return null;
    return $fields[$id];
}

function luit_cco_meta_orderby($f,$order){
    global $wpdb;
    $direction=strtoupper((string)$order)==='DESC'?'DESC':'ASC';
    $expr=$wpdb->prepare("(SELECT pm.meta_value FROM {$wpdb->postmeta} pm WHERE pm.post_id={$wpdb->posts}.ID AND pm.meta_key=%s ORDER BY pm.meta_id ASC LIMIT 1)",$f['key']);
    if(in_array($f['kind'],['number','integer','range','currency','boolean','true_false'],true)) $expr="CAST($expr AS DECIMAL(30,8))";
    elseif($f['source']==='ACF' && in_array($f['kind'],['select','radio','button_group'],true) && !empty($f['choices'])){
        $cases=[]; foreach($f['choices'] as $value=>$label){if(is_scalar($label)&&(string)$value!==(string)$label)$cases[]=$wpdb->prepare('WHEN %s THEN %s',(string)$value,(string)$label);}
        if($cases)$expr='(CASE '.$expr.' '.implode(' ',$cases).' ELSE '.$expr.' END)';
    }
    return "$expr $direction, {$wpdb->posts}.ID ASC";
}

function luit_cco_post_relation($f){return in_array($f['kind'],['relationship','post_object'],true)||($f['kind']==='pick'&&in_array($f['pick_object']??'',['post_type','post'],true));}
function luit_cco_display_options($f,$r=[]){
 $kind=$f['kind']; $mode=is_string($r['mode']??null)?$r['mode']:'';
 $modes=match($kind){'repeater'=>['all','sub','count'],'google_map'=>['link','address','coords','all'],'oembed'=>['media','url','presence'],default=>[]};
 if(luit_cco_post_relation($f))$modes=($f['cardinality']??'unknown')==='single'?['all']:['all','limited','count'];
 $out=['edit'=>luit_cco_edit_mode($f,$r)]; if(luit_cco_filter_supported($f)) $out['filter']=($r['filter']??'no')==='yes'?'yes':'no'; if(in_array($kind,['thumbnail','image','file','avatar','gallery'],true)) $out['lightbox']=($r['lightbox']??'yes')==='no'?'no':'yes'; if($modes)$out['mode']=in_array($mode,$modes,true)?$mode:$modes[0];
 if(luit_cco_post_relation($f)){ $out['limit']=in_array((int)($r['limit']??3),[1,3,5,10],true)?(int)($r['limit']??3):3; $out['links']=($r['links']??'no')==='yes'?'yes':'no'; }
 if($kind==='repeater'){ $keys=array_column($f['subfields']??[],'key'); $out['sub']=in_array($r['sub']??null,$keys,true)?$r['sub']:($keys[0]??''); if(!$keys&&$out['mode']==='sub')$out['mode']='all'; }
 if(in_array($kind,['text','string','textarea','wysiwyg','paragraph','excerpt','repeater','code','html'],true)){ $n=(int)($r['length']??100); $out['length']=in_array($n,[0,50,100,200],true)?$n:100; }
 return $out;
}

/** Decode the submitted layout and accept only known scalar properties. */
function luit_cco_request_layout( $raw, $fields ) {
    if ( ! is_string( $raw ) ) { return []; }
    $decoded = json_decode( $raw, true );
    if ( ! is_array( $decoded ) ) { return []; }
    $rows = [];
    foreach ( array_slice( $decoded, 0, max( 100, count( $fields ) + 100 ) ) as $row ) {
        if ( ! is_array( $row ) || ! is_string( $row['id'] ?? null ) ) { continue; }
        // Preserve case and legitimate custom-field names; reject altered or unknown IDs.
        $id = sanitize_text_field($row['id']);
        if ($id !== $row['id']) { continue; }
        $id = luit_cco_canonical_id($id,$fields);
        if (!isset($fields[$id])) { continue; }
        $field = luit_cco_descriptor( $id, $fields );
        if ( ! $field ) { continue; }
        $clean = [ 'id' => $id, 'visible' => $id === 'wp:title' || ($row['visible'] ?? true) === true ];
        foreach ( ['label','mode','links','sub','lightbox','filter','edit'] as $key ) {
            if ( is_string( $row[$key] ?? null ) ) { $clean[$key] = sanitize_text_field( $row[$key] ); }
        }
        foreach ( ['width','width_px','limit','length'] as $key ) {
            if ( is_numeric( $row[$key] ?? null ) ) { $clean[$key] = (int) $row[$key]; }
        }
        $rows[] = array_merge( $clean, luit_cco_display_options( $field, $clean ) );
    }
    return $rows;
}
