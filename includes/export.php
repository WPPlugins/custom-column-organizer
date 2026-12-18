<?php
if (!defined('ABSPATH')) exit;

/** Export the same main list query, without pagination or a second query implementation. */
function luit_cco_register_export($type,$rows,$fields,$keyfn,$screen){
    // Media uses a different list query; support post lists first.
    if($type==='attachment')return;
    $obj=get_post_type_object($type);
    if(!$obj||!current_user_can($obj->cap->edit_posts))return;
    add_action('admin_enqueue_scripts',static function()use($type){
        wp_enqueue_script('luit-cco-export',plugins_url('assets/export.js',LUIT_CCO_FILE),[],LUIT_CCO_VERSION,true);
        wp_add_inline_script('luit-cco-export','window.luitCCOExport='.wp_json_encode(['nonce'=>wp_create_nonce('luit_cco_export_'.$type),'label'=>__('Export CSV','custom-column-organizer')],JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT).';','before');
    });
    // Read-only request marker; the export itself requires a valid nonce below.
    // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Marker only; nonce verified before exporting.
    if(!isset($_GET['luit_cco_export'])||!is_string($_GET['luit_cco_export'])||sanitize_key(wp_unslash($_GET['luit_cco_export']))!=='1')return;
    check_admin_referer('luit_cco_export_'.$type);
    $columns=[];
    $hidden=get_hidden_columns($screen);
    foreach($rows as $row){
        $f=luit_cco_descriptor($row['id'],$fields);
        if(!$f||in_array($keyfn($row['id']),$hidden,true))continue;
        $columns[]=['field'=>$f,'row'=>$row,'label'=>$row['label']?:$f['label']];
    }
    add_action('pre_get_posts',static function($q)use($type){
        if(!$q->is_main_query()||($q->get('post_type')?:'post')!==$type)return;
        $q->set('posts_per_page',-1);
        $q->set('nopaging',true);
        $q->set('paged',1);
        $q->set('offset',0);
    },PHP_INT_MAX);
    add_filter('the_posts',static function($posts,$q)use($type,$columns){
        if(!$q->is_main_query()||($q->get('post_type')?:'post')!==$type)return $posts;
        nocache_headers();
        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="cco-'.sanitize_file_name($type).'-'.gmdate('Y-m-d').'.csv"');
        // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen -- HTTP response stream, not a filesystem file.
        $out=fopen('php://output','w');
        if(!$out)wp_die(esc_html__('Unable to export CSV.','custom-column-organizer'));
        // UTF-8 BOM for spreadsheet applications.
        // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fwrite -- HTTP response stream.
        fwrite($out,"\xEF\xBB\xBF");
        fputcsv($out,array_map(static fn($c)=>luit_cco_csv_cell($c['label']),$columns),';','"','');
        foreach($posts as $post){
            if(!$post instanceof WP_Post||!current_user_can('read_post',$post->ID))continue;
            $line=[];
            foreach($columns as $c){
                $line[]=luit_cco_csv_cell(luit_cco_export_value($c['field'],$post->ID,$c['row']));
            }
            fputcsv($out,$line,';','"','');
        }
        // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose -- HTTP response stream.
        fclose($out);
        exit;
    },PHP_INT_MAX,2);
}

/** Prevent spreadsheet formula interpretation, including leading whitespace. */
function luit_cco_csv_cell($value){
    $value=(string)$value;
    if(preg_match('/^[\s\x{FEFF}]*[=+@-]/u',$value)||preg_match('/^[\t\r\n]/',$value))return "'".$value;
    return $value;
}

/** Export full attachment URLs independently of thumbnail display settings. */
function luit_cco_export_value($f,$id,$row){
    $source=$f['source']; $kind=$f['kind']; $key=$f['key'];
    if($source==='WordPress'&&$key==='thumbnail'){
        $raw=get_post_thumbnail_id($id);
    }elseif(in_array($source,['Pods','ACF'],true)&&in_array($kind,['image','gallery','file','avatar','oembed','video','audio'],true)){
        if(!current_user_can('manage_options')||!current_user_can('edit_post',$id))return '—';
        try{
            if($source==='Pods'&&function_exists('pods'))$raw=pods(get_post_type($id),$id)->field($key);
            elseif($source==='ACF')$raw=get_post_meta($id,$key,true);
            else return '';
        }catch(Throwable $e){return '';}
    }else{
        return html_entity_decode(wp_strip_all_tags((string)luit_cco_value($f,$id,$row)),ENT_QUOTES|ENT_HTML5,'UTF-8');
    }
    $items=is_array($raw)&&!isset($raw['ID'])&&!isset($raw['id'])&&!isset($raw['url'])?$raw:[$raw];
    $urls=[];
    foreach($items as $item){
        $aid=$item instanceof WP_Post?$item->ID:(is_array($item)?($item['ID']??$item['id']??0):(is_numeric($item)?$item:0));
        if($aid){
            if(get_post_type((int)$aid)!=='attachment'||!current_user_can('read_post',(int)$aid))continue;
            $url=wp_get_attachment_url((int)$aid);
        }else{
            $url=is_array($item)?($item['url']??''):(is_string($item)?$item:'');
        }
        if(is_string($url)&&preg_match('~^https?://~i',$url))$urls[]=esc_url_raw($url,['http','https']);
    }
    return implode("\n",array_unique(array_filter($urls)));
}
