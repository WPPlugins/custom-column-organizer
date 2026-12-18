<?php
if (!defined('ABSPATH')) exit;
// Keep option caching request-local, including on sites with persistent object caching.
wp_cache_add_non_persistent_groups(['luit_cco_filter_options']);
function luit_cco_filter_supported($f){
 if(!empty($f['technical']))return false;
 if($f['source']==='Taxonomy')return true;
 if($f['source']==='WordPress')return in_array($f['key'],['status','author','date'],true);
 if($f['source']==='Pods')return ($f['storage']??'')==='meta' && (in_array($f['kind'],['text','boolean','number'],true)||($f['kind']==='pick'&&($f['pick_object']??'')==='custom-simple'&&!empty($f['choices'])));
 if($f['source']==='ACF')return in_array($f['kind'],['text','radio','button_group','true_false'],true)||($f['kind']==='select'&&!empty($f['sort']));
 return $f['source']==='Meta'&&in_array($f['kind'],['text','string','integer','number','boolean'],true);
}
function luit_cco_filter_options($f,$type){
 if($f['source']==='Taxonomy'){
  $terms=get_terms(['taxonomy'=>$f['key'],'hide_empty'=>false,'number'=>201]);if(is_wp_error($terms)||count($terms)>200)return [];
  $out=[];foreach($terms as $t)$out[(string)$t->term_id]=$t->name;return $out;
 }
 if($f['source']==='WordPress'&&$f['key']==='author'){
  $obj=get_post_type_object($type);if(!$obj)return [];
  global $wpdb;
  $cache_key=md5('authors:'.$type);
  $ids=wp_cache_get($cache_key,'luit_cco_filter_options');
  if(false===$ids){
   // Bounded distinct-value query avoids loading every matching post and its metadata.
   // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery -- No equivalent bounded distinct-value WordPress API.
  $ids=$wpdb->get_col($wpdb->prepare("SELECT DISTINCT post_author FROM {$wpdb->posts} WHERE post_type=%s AND post_status NOT IN ('trash','auto-draft','inherit') AND post_author>0 LIMIT 201",$type));
   wp_cache_set($cache_key,$ids,'luit_cco_filter_options');
  }
  if(!current_user_can($obj->cap->edit_others_posts))$ids=array_intersect($ids,[get_current_user_id()]);
  if(!$ids||count($ids)>200)return [];
  $users=get_users(['include'=>array_map('intval',$ids),'fields'=>['ID','display_name'],'orderby'=>'display_name','number'=>201]);
  $out=[];foreach($users as $u)$out[(string)$u->ID]=$u->display_name;return $out;
 }
 if($f['source']==='WordPress'&&$f['key']==='date'){
  $obj=get_post_type_object($type);if(!$obj)return [];
  $user_id=get_current_user_id();
  $can_edit_others=current_user_can($obj->cap->edit_others_posts);
  $can_read_private=current_user_can($obj->cap->read_private_posts);
  global $wpdb;
  $cache_key=md5('months:'.$type.':'.$user_id.':'.(int)$can_edit_others.':'.(int)$can_read_private);
  $months=wp_cache_get($cache_key,'luit_cco_filter_options');
  if(false===$months){
   // Restrict non-public dates to the user's own posts or the relevant post type capabilities.
   // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery -- No equivalent bounded distinct-value WordPress API.
   $months=$wpdb->get_results($wpdb->prepare("SELECT DISTINCT YEAR(post_date) AS y, MONTH(post_date) AS m FROM {$wpdb->posts} WHERE post_type=%s AND post_status NOT IN ('auto-draft','trash','inherit') AND post_date>'0000-00-00 00:00:00' AND (post_status='publish' OR post_author=%d OR (post_status='private' AND %d=1) OR (post_status IN ('draft','pending','future') AND %d=1)) ORDER BY y DESC,m DESC",$type,$user_id,(int)$can_read_private,(int)$can_edit_others));
   wp_cache_set($cache_key,$months,'luit_cco_filter_options');
  }
  $out=[];foreach($months as $month){$key=sprintf('%04d%02d',$month->y,$month->m);$out[$key]=wp_date('F Y',gmmktime(12,0,0,(int)$month->m,1,(int)$month->y),new DateTimeZone('UTC'));}return $out;
 }
 if($f['source']==='WordPress')return get_post_stati(['show_in_admin_all_list'=>true],'names') ? array_map(static fn($s)=>$s->label,get_post_stati(['show_in_admin_all_list'=>true],'objects')) : [];
 if(!current_user_can('manage_options'))return [];
 global $wpdb;
 $obj=get_post_type_object($type);if(!$obj||!current_user_can($obj->cap->edit_others_posts))return [];
 if($f['source']==='Pods'&&$f['kind']==='pick'&&($f['pick_object']??'')==='custom-simple')return count($f['choices'])<=200?$f['choices']:[];
  $cache_key=md5('values:'.$type.':'.$f['key']);
  $values=wp_cache_get($cache_key,'luit_cco_filter_options');
  if(false===$values){
   // Bounded distinct-value query avoids loading every matching post and its metadata.
   // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery -- No equivalent bounded distinct-value WordPress API.
  $values=$wpdb->get_col($wpdb->prepare("SELECT DISTINCT m.meta_value FROM {$wpdb->postmeta} m INNER JOIN {$wpdb->posts} p ON p.ID=m.post_id WHERE p.post_type=%s AND m.meta_key=%s AND p.post_status NOT IN ('trash','auto-draft','inherit') AND m.meta_value<>'' LIMIT 201",$type,$f['key']));
   wp_cache_set($cache_key,$values,'luit_cco_filter_options');
  }
 if(count($values)>200)return [];
 $out=[];foreach($values as $v){if(is_serialized($v)||strlen($v)>100||preg_match('/[\r\n]/',$v)||sanitize_text_field($v)!==$v)continue;$out[$v]=(string)($f['choices'][$v]??$v);}
 natcasesort($out);return $out;
}
function luit_cco_register_filters($type,$rows,$fields,$keyfn){
 if($type==='attachment')return;
 // CCO owns the date filter whenever a configured layout is active.
 add_filter('disable_months_dropdown',static function($disabled,$post_type)use($type){return $post_type===$type?true:$disabled;},PHP_INT_MAX,2);
 // Keep the native submit button only when another native filter needs it.
 add_action('admin_enqueue_scripts', static function() {
  wp_enqueue_script('luit-cco-native-filters', plugins_url('assets/native-filters.js', LUIT_CCO_FILE), ['luit-cco-list-controls'], LUIT_CCO_VERSION, true);
 },99);
 $filters=[];
 foreach($rows as $r){$f=luit_cco_descriptor($r['id'],$fields);if(!$f||($r['filter']??'no')!=='yes'||!luit_cco_filter_supported($f))continue;
 $options=luit_cco_filter_options($f,$type);if(!$options)continue;
 $key=$keyfn($r['id']);$param=$f['source']==='WordPress'&&$f['key']==='date'?'m':'cco_filter_'.md5($r['id']);
 // Read-only list filtering; no state is changed and existing access checks apply.
 // phpcs:disable WordPress.Security.NonceVerification.Recommended -- Read-only GET filter.
 $value = isset($_GET[$param]) && is_string($_GET[$param]) ? sanitize_text_field(wp_unslash($_GET[$param])) : '';
 // phpcs:enable WordPress.Security.NonceVerification.Recommended

 if(!array_key_exists($value,$options))$value='';
 $filters[$key]=['param'=>$param,'value'=>$value,'options'=>$options,'label'=>$r['label']?:$f['label'],'ariaLabel'=>sprintf(
/* translators: %s: Column label. */
__('Filter %s','custom-column-organizer'),$r['label']?:$f['label']),'allLabel'=>$f['source']==='Taxonomy'?(function($tax){$name=$tax->labels->name??'';$single=$tax->labels->singular_name??'';return !$name||strcasecmp($name,$single)===0?__('All','custom-column-organizer'):sprintf(
/* translators: %s: Taxonomy plural label. */
__('All %s','custom-column-organizer'),(function_exists('mb_strtolower')?mb_strtolower($name,'UTF-8'):strtolower($name)));})(get_taxonomy($f['key'])):($f['source']==='WordPress'&&$f['key']==='author'?__('All authors','custom-column-organizer'):($f['source']==='WordPress'&&$f['key']==='date'?__('All dates','custom-column-organizer'):__('All','custom-column-organizer'))),'field'=>$f];}
 if(!$filters)return;
 add_action('admin_enqueue_scripts',function()use($filters){$ui=[];foreach($filters as $key=>$f){unset($f['field']);$f['options']=array_map(static fn($v,$l)=>['value'=>(string)$v,'label'=>$l],array_keys($f['options']),array_values($f['options']));$ui[$key]=$f;}wp_enqueue_script('luit-cco-filters',plugins_url('assets/filters.js',LUIT_CCO_FILE),['luit-cco-widths'],LUIT_CCO_VERSION,true);wp_add_inline_script('luit-cco-filters','window.luitCCOFilters='.wp_json_encode($ui,JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT).';','before');});
 add_action('pre_get_posts',function($q)use($type,$filters){if(!is_admin()||!$q->is_main_query()||($q->get('post_type')?:'post')!==$type)return;
 foreach($filters as $filter){$v=$filter['value'];if($v==='')continue;$f=$filter['field'];
 if($f['source']==='Taxonomy'){$old=$q->get('tax_query');$clause=['taxonomy'=>$f['key'],'field'=>'term_id','terms'=>[(int)$v],'include_children'=>false];$q->set('tax_query',$old?['relation'=>'AND',$old,$clause]:[$clause]);}
 elseif($f['source']==='WordPress'){if($f['key']==='author'){$q->set('author',(int)$v);}elseif($f['key']==='date'){$q->set('m',$v);}else{$q->set('post_status',$v);}}
 else{$old=$q->get('meta_query');$clause=['key'=>$f['key'],'value'=>$v,'compare'=>'='];if($f['source']==='Pods'&&$f['kind']==='pick'&&($f['cardinality']??'')!=='single'){$clause=['relation'=>'OR',$clause,['key'=>$f['key'],'value'=>serialize((string)$v),'compare'=>'LIKE']];}$q->set('meta_query',$old?['relation'=>'AND',$old,$clause]:[$clause]);}
 }},98);
}
