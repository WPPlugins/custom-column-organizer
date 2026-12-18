<?php
if (!defined('ABSPATH')) exit;
function luit_cco_native_columns($type){
    $screen=WP_Screen::get($type==='attachment'?'upload':'edit-'.$type);
    require_once ABSPATH.'wp-admin/includes/class-wp-list-table.php';
    $media=$type==='attachment';
    require_once ABSPATH.'wp-admin/includes/class-wp-'.($media?'media':'posts').'-list-table.php';
    $table=$media?new WP_Media_List_Table(['screen'=>$screen]):new WP_Posts_List_Table(['screen'=>$screen]);
    return $table->get_columns();
}
function luit_cco_native_rows($type,$fields){
    $rows=[];
    foreach(luit_cco_native_columns($type) as $key=>$label){
        if($key==='cb')continue;
        $id=['categories'=>'tax:category','tags'=>'tax:post_tag','file'=>'wp:title','parent'=>'wp:parent'][$key]??(str_starts_with($key,'taxonomy-')?'tax:'.substr($key,9):'wp:'.$key);
        if(isset($fields[$id])) $rows[]=['id'=>$id,'label'=>wp_strip_all_tags($label),'width'=>0];
    }
    return $rows?:[['id'=>'wp:title','label'=>'','width'=>0]];
}
function luit_cco_preview_data($type,$fields,$sort='',$direction='ASC',$rows=[]){
    $args=['post_type'=>$type,'post_status'=>['publish','draft','pending','private','future','inherit'],'posts_per_page'=>3,'no_found_rows'=>true,'suppress_filters'=>false];
    $f=luit_cco_descriptor($sort,$fields);
    if($f&&!empty($f['sort'])){ $args['order']=$direction==='DESC'?'DESC':'ASC'; if($f['source']==='WordPress')$args['orderby']=['id'=>'ID','comments'=>'comment_count'][$f['key']]??$f['key']; else {$args['orderby']='none';$args['suppress_filters']=false;$args['luit_cco_preview_sort']=true;} }
    $filter=function($orderby,$q)use($f,$direction){return $q->get('luit_cco_preview_sort')?luit_cco_meta_orderby($f,$direction):$orderby;};
    if(!empty($args['luit_cco_preview_sort']))add_filter('posts_orderby',$filter,99,2);
    try{$posts=get_posts($args);}finally{remove_filter('posts_orderby',$filter,99);}
    $options=[]; foreach($rows as $r)if(is_array($r)&&is_string($r['id']??null)&&luit_cco_descriptor($r['id'],$fields))$options[$r['id']]=$r; $out=[]; foreach($posts as $post){if(!current_user_can('edit_post',$post->ID))continue;$row=[];foreach($fields as $id=>$f){$row[$id]=luit_cco_value(luit_cco_descriptor($id,$fields),$post->ID,$options[$id]??[]);} $out[]=$row;} return $out;
}
add_action( 'wp_ajax_luit_cco_preview', function() {
    check_ajax_referer( 'luit_cco_preview', 'nonce' );
    if ( ! current_user_can( 'manage_options' ) ) { wp_send_json_error( [], 403 ); }
    $type = sanitize_key( wp_unslash( $_POST['type'] ?? '' ) );
    if ( ! isset( luit_cco_types()[$type] ) ) { wp_send_json_error( [], 400 ); }
    $fields = luit_cco_fields( $type );
    $sort = sanitize_text_field( wp_unslash( $_POST['sort'] ?? '' ) );
    $direction = sanitize_key( wp_unslash( $_POST['direction'] ?? '' ) ) === 'desc' ? 'DESC' : 'ASC';
    // JSON is validated property by property against the discovered fields.
    $rows = luit_cco_request_layout( wp_unslash( $_POST['layout'] ?? '[]' ), $fields ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Structured JSON validated by luit_cco_request_layout.
    wp_send_json_success( luit_cco_preview_data( $type, $fields, $sort, $direction, $rows ) );
});
