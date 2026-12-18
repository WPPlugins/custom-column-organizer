<?php
if (!defined('ABSPATH')) exit;
function luit_cco_conflict(){ return defined('ACP_VERSION')||class_exists('AC\\Plugin')||class_exists('ACP\\Plugin')||defined('AC_VERSION'); }
add_action('current_screen',function($screen){
 if(luit_cco_conflict()||!in_array($screen->base,['edit','upload'],true))return;
 $type=$screen->base==='upload'?'attachment':$screen->post_type; if(!$type)return;
 add_action('admin_enqueue_scripts', function() use ($type) {
  wp_enqueue_script('luit-cco-list-controls', plugins_url('assets/list-controls.js', LUIT_CCO_FILE), [], LUIT_CCO_VERSION, true);
  if (current_user_can('manage_options')) {
   wp_localize_script('luit-cco-list-controls', 'luitCCOListControls', ['url'=>admin_url('admin.php?page=luit-cco-edit&type='.$type.'&active=1'), 'label'=>__('Customize Columns','custom-column-organizer')]);
  }
 });
 // External form prevents nested forms and keeps profile changes separate from bulk actions.
 add_action('admin_footer',function()use($type){
  if(count(luit_cco_profiles($type))<2)return;
  echo '<div id="luit-cco-list-profile" hidden>';
  luit_cco_profile_controls($type);
  echo '</div>';
 });
 $layout=luit_cco_layout($type);
 // A named layout without saved settings must match its editor preview.
 // Keep the original WordPress list intact for an unconfigured default layout.
 if(!$layout && luit_cco_profile_id($type)==='default')return;
 $fields=luit_cco_fields($type);
 if(!$layout)$layout=['rows'=>luit_cco_native_rows($type,$fields),'sort'=>'','direction'=>'ASC']; $layout=luit_cco_normalize_layout($layout,$fields); $rows=$layout['rows'];
 $native=['title','author','date','comments'];
 $keyfn=static function($id)use($native,$type){if($type==='attachment'&&$id==='wp:title')return 'title'; if($type==='attachment'&&$id==='wp:parent')return 'parent'; return str_starts_with($id,'wp:')&&in_array(substr($id,3),$native,true)?substr($id,3):'luit_cco_'.md5($id);};
 luit_cco_register_filters($type,$rows,$fields,$keyfn);
 luit_cco_register_export($type,$rows,$fields,$keyfn,$screen);
 add_filter($type==='attachment'?'manage_media_columns':'manage_'.$type.'_posts_columns',function($old)use($rows,$fields,$keyfn){$new=[]; if(isset($old['cb']))$new['cb']=$old['cb']; foreach($rows as $r){$f=luit_cco_descriptor($r['id'],$fields); if(!$f)continue; $new[$keyfn($r['id'])]=esc_html($r['label']?:$f['label']);} if(!isset($new['title']))$new['title']=$old['title']??__('Title','custom-column-organizer'); return $new;},PHP_INT_MAX);
 $render=function($col,$id)use($rows,$fields,$keyfn){foreach($rows as $r)if($keyfn($r['id'])===$col&&str_starts_with($col,'luit_cco_')){ $f=luit_cco_descriptor($r['id'],$fields); if($f){if(luit_cco_edit_mode($f,$r)==='inline'){echo '<span class="cco-cell-value">'.wp_kses_post(luit_cco_value($f,$id,$r)).'</span>';}else{echo wp_kses_post(luit_cco_value($f,$id,$r));}luit_cco_edit_button($f,$id,$r);}break;}};
 add_action($type==='attachment'?'manage_media_custom_column':'manage_'.$type.'_posts_custom_column',$render,10,2); if($type==='page') add_action('manage_pages_custom_column',$render,10,2);
 add_filter($type==='attachment'?'manage_upload_sortable_columns':'manage_edit-'.$type.'_sortable_columns',function($old)use($rows,$fields,$keyfn){$new=[];foreach($rows as $r){$f=luit_cco_descriptor($r['id'],$fields);if($f&&!empty($f['sort']))$new[$keyfn($r['id'])]='luit_cco_'.md5($r['id']);}return $new;});
 add_action('admin_enqueue_scripts',function()use($rows,$keyfn,$fields){
  luit_cco_enqueue_lightbox();
  $native_edit=[];$has_edit=false;foreach($rows as $r){$f=luit_cco_descriptor($r['id'],$fields);if(!$f || luit_cco_edit_mode($f,$r)==='none')continue;if(($r['edit']??'none')!=='none')$has_edit=true;if(($r['edit']??'none')==='editor'&&!str_starts_with($keyfn($r['id']),'luit_cco_'))$native_edit[$keyfn($r['id'])]=['mode'=>'editor','field'=>$r['id']];if(($r['edit']??'none')==='inline'&&!str_starts_with($keyfn($r['id']),'luit_cco_'))$native_edit[$keyfn($r['id'])]=['mode'=>'inline','field'=>$r['id']];}
  if($has_edit){wp_enqueue_style('luit-cco-edit',plugins_url('assets/edit.css',LUIT_CCO_FILE),[],LUIT_CCO_VERSION);wp_enqueue_script('luit-cco-edit',plugins_url('assets/edit.js',LUIT_CCO_FILE),[],LUIT_CCO_VERSION,true);wp_localize_script('luit-cco-edit','luitCCOEdit',['i18n'=>['Inline edit'=>__('Inline edit','custom-column-organizer'),'Open full editor'=>__('Open full editor','custom-column-organizer'),'Editing failed.'=>__('Editing failed.','custom-column-organizer'),'Select terms'=>__('Select terms','custom-column-organizer'),'New value'=>__('New value','custom-column-organizer'),'Save'=>__('Save','custom-column-organizer'),'Cancel'=>__('Cancel','custom-column-organizer'),'Enter a valid value.'=>__('Enter a valid value.','custom-column-organizer')],'nonce'=>wp_create_nonce('luit_cco_inline'),'native'=>$native_edit,'canInline'=>current_user_can('manage_options')]);}
  $widths=[];foreach($rows as $r){$widths[$keyfn($r['id'])]=['width'=>(int)($r['width']??0),'width_px'=>(int)($r['width_px']??0)];}
  wp_enqueue_style('luit-cco-widths',plugins_url('assets/widths.css',LUIT_CCO_FILE),[],LUIT_CCO_VERSION);
  wp_enqueue_script('luit-cco-widths',plugins_url('assets/widths.js',LUIT_CCO_FILE),[],LUIT_CCO_VERSION,true);
  wp_add_inline_script('luit-cco-widths','window.luitCCOListWidths='.wp_json_encode($widths,JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT).';','before');
 });
 add_action('pre_get_posts',function($q)use($type,$layout,$rows,$fields){if(!is_admin()||!$q->is_main_query()||($q->get('post_type')?:'post')!==$type)return; $order=$q->get('orderby'); $selected=''; if(is_string($order)&&str_starts_with($order,'luit_cco_')){foreach($rows as $r)if('luit_cco_'.md5($r['id'])===$order)$selected=$r['id'];}elseif(!$order&&!$q->is_search()){ $selected=$layout['sort']??''; if($selected)$q->set('order',$layout['direction']??'ASC'); } if(!$selected)return; $f=luit_cco_descriptor($selected,$fields);if(!$f||empty($f['sort']))return; if($f['source']==='WordPress'){$q->set('orderby',['id'=>'ID','comments'=>'comment_count'][$f['key']]??$f['key']);return;} if(!current_user_can('manage_options'))return; // LEFT JOIN retains posts without metadata; correlated subquery avoids duplicate rows.
 $q->set('luit_cco_sort_field',$f);$q->set('orderby','none');
 },99);
 add_filter('posts_orderby',function($orderby,$q){$f=$q->get('luit_cco_sort_field');if(!$f||!$q->is_main_query())return $orderby;return luit_cco_meta_orderby($f,$q->get('order'));},99,2);
});
