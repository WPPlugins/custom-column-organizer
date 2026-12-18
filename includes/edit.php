<?php
if (!defined('ABSPATH')) exit;
function luit_cco_pods_decimal_separator($format,$input_type){
    if($input_type==='slider') return '.';
    if(in_array($format,['9.999,99','9999,99','9 999,99'],true)) return ',';
    if(in_array($format,['9,999.99','9999.99',"9'999.99"],true)) return '.';
    global $wp_locale;
    return ($wp_locale->number_format['decimal_point']??'.')===','?',':'.';
}
function luit_cco_decimal_canonical($value){
    $negative=str_starts_with($value,'-');
    $parts=explode('.',ltrim($value,'-'),2);
    $whole=ltrim($parts[0],'0');$fraction=rtrim($parts[1]??'','0');
    $result=($whole===''?'0':$whole).($fraction===''?'':'.'.$fraction);
    return $negative&&$result!=='0'?'-'.$result:$result;
}
/** Read stored metadata without Pods' display interception. */
function luit_cco_currency_raw($id,$key){
    if(!function_exists('pods_no_conflict_check') || !function_exists('pods_no_conflict_on') || !function_exists('pods_no_conflict_off')) throw new RuntimeException('Pods metadata API unavailable');
    $active=pods_no_conflict_check('post');
    if(!$active) pods_no_conflict_on('post');
    try {
        wp_cache_delete($id,'post_meta');
        return get_post_meta($id,$key,true);
    } finally {
        if(!$active) pods_no_conflict_off('post');
    }
}
/** Only explicitly identified scalar fields are eligible for inline editing. */
function luit_cco_inline_supported($f){
    if (!empty($f['technical']) || !empty($f['inline_blocked'])) return false;
    if ($f['source']==='WordPress') return in_array($f['kind'],['title','author','date'],true);
    if ($f['source']==='Taxonomy') return true;
    return ($f['source']==='Pods' && ($f['storage']??'')==='meta' && in_array($f['kind'],['text','number','currency','date','website','url'],true)) || ($f['source']==='ACF' && !empty($f['field_key']) && in_array($f['kind'],['text','number','date_picker','url','oembed'],true));
}
function luit_cco_edit_mode($f,$row){
    $mode=$row['edit']??'none';
    if (!empty($f['technical']) || !empty($f['author_blocked']) || in_array($f['kind'],['id','comments'],true)) return 'none';
    if($mode==='inline' && !luit_cco_inline_supported($f)) return 'editor';
    return in_array($mode,['editor','inline'],true)?$mode:'none';
}
function luit_cco_edit_raw($f,$id){
    if ($f['source']==='WordPress') return get_post_field(['title'=>'post_title','author'=>'post_author','date'=>'post_date'][$f['key']],$id,'raw');
    if ($f['source']==='Taxonomy') { $terms=wp_get_object_terms($id,$f['key'],['fields'=>'ids']); if(is_wp_error($terms)) throw new RuntimeException('Taxonomy'); $terms=array_map('intval',$terms); sort($terms); return implode(',',$terms); }
    if ($f['source']==='ACF') return get_field($f['field_key'],$id,false);
    return get_post_meta($id,$f['key'],true);
}
/** Authorize only active, top-level scalar ACF fields for this post. */
function luit_cco_acf_edit_definition($f,$id){
    if(!current_user_can('manage_options') || !current_user_can('edit_post',$id) || !luit_cco_inline_supported($f) || $f['source']!=='ACF' || is_protected_meta($f['key'],'post')) return null;
    foreach(['acf_get_field_groups','acf_get_fields','get_field_object','get_field','update_field','acf_validate_value','acf_prepare_field'] as $fn) if(!function_exists($fn)) return null;
    $post=get_post($id); if(!$post) return null;
    // Registered metadata retains its explicit WordPress authorization policy.
    if((registered_meta_key_exists('post',$f['key'],$post->post_type) || registered_meta_key_exists('post',$f['key'])) && !current_user_can('edit_post_meta',$id,$f['key'])) return null;
    $matches=[];
    foreach(acf_get_field_groups(['post_type'=>$post->post_type,'post_id'=>$id]) as $group){
        if(isset($group['active']) && !$group['active']) continue;
        foreach(acf_get_fields($group)?:[] as $field) if(($field['name']??'')===$f['key']) $matches[]=$field;
    }
    if(count($matches)!==1 || ($matches[0]['key']??'')!==$f['field_key']) return null;
    $def=get_field_object($f['field_key'],$id,false,false);
    if(!$def || ($def['name']??'')!==$f['key'] || ($def['type']??'')!==$f['kind']) return null;
    foreach(['conditional_logic','readonly','disabled','bidirectional'] as $flag) if(!empty($def[$flag])) return null;
    $prepared=acf_prepare_field($def);
    if(!$prepared || ($prepared['key']??'')!==$f['field_key'] || ($prepared['type']??'')!==$f['kind']) return null;
    foreach(['conditional_logic','readonly','disabled','bidirectional'] as $flag) if(!empty($prepared[$flag])) return null;
    return $def;
}
function luit_cco_edit_button($f,$id,$row){
    $mode=luit_cco_edit_mode($f,$row);
    if ($mode==='none' || !current_user_can('edit_post',$id)) return;
    if (in_array($f['source'],['Pods','ACF','Meta'],true) && !current_user_can('manage_options')) return;
    if($mode==='inline' && $f['source']==='Taxonomy'){
        $tax=get_taxonomy($f['key']);
        if(!$tax || !is_object_in_taxonomy(get_post_type($id),$f['key']) || !current_user_can($tax->cap->assign_terms)) return;
    }
    if($mode==='inline' && $f['source']==='Pods'){
        if(!current_user_can('edit_post_meta',$id,$f['key'])) return;
        $definition=pods(get_post_type($id),$id)->fields($f['key']);
        if(!$definition || luit_cco_pods_inline_blocked($definition)) $mode='editor';
    }
    if ($mode==='editor'){
        $url=get_edit_post_link($id,'raw');
        if($url) echo '<a class="cco-edit-icon" href="'.esc_url($url).'" title="'.esc_attr__('Open full editor','custom-column-organizer').'" aria-label="'.esc_attr__('Open full editor','custom-column-organizer').'"><span class="dashicons dashicons-edit-page" aria-hidden="true"></span></a>';
        return;
    }
    if($f['source']==='ACF' && !luit_cco_acf_edit_definition($f,$id)) return;
    echo '<button type="button" class="cco-edit-icon cco-inline-edit" data-post="'.esc_attr($id).'" data-field="'.esc_attr($row['id']).'" title="'.esc_attr__('Inline edit','custom-column-organizer').'" aria-label="'.esc_attr__('Inline edit','custom-column-organizer').'"><span class="dashicons dashicons-edit" aria-hidden="true"></span></button>';
}
add_action('wp_ajax_luit_cco_inline',function(){
    check_ajax_referer('luit_cco_inline','nonce');
    $id=isset($_POST['post'])&&is_scalar($_POST['post'])?absint($_POST['post']):0;
    $key=isset($_POST['field'])&&is_string($_POST['field'])?sanitize_text_field(wp_unslash($_POST['field'])):'';
    $post=get_post($id);
    if (!$post || luit_cco_conflict() || !current_user_can('edit_post',$id)) wp_send_json_error(__('No editing permissions.','custom-column-organizer'),403);
    if (!function_exists('wp_check_post_lock')) require_once ABSPATH . 'wp-admin/includes/post.php';
    if (wp_check_post_lock($id)) wp_send_json_error(__('Another user is editing this post. Try again later.','custom-column-organizer'),409);
    $fields=luit_cco_fields($post->post_type,$id); $layout=luit_cco_normalize_layout(luit_cco_layout($post->post_type)??[],$fields); $f=luit_cco_descriptor($key,$fields); $row=null;
    foreach($layout['rows']??[] as $r) if($r['id']===luit_cco_canonical_id($key,$fields)){$row=$r;break;}
    if(!$f) wp_send_json_error(__('Field definition not found for this post.','custom-column-organizer'),403);
    if(!$row) wp_send_json_error(__('Field is missing from the active column layout.','custom-column-organizer'),403);
    if(luit_cco_edit_mode($f,$row)!=='inline') wp_send_json_error(__('Inline editing is not allowed for this field definition or column setting.','custom-column-organizer'),403);
    if(!in_array($f['source'],['WordPress','Taxonomy'],true) && !current_user_can('manage_options')) wp_send_json_error(__('No editing permissions.','custom-column-organizer'),403);
    if($f['source']==='Pods' && !current_user_can('edit_post_meta',$id,$f['key'])) wp_send_json_error(__('No permission to edit this metadata.','custom-column-organizer'),403);
    try {
        $def=null;
        if($f['source']==='ACF'){
            $def=luit_cco_acf_edit_definition($f,$id);
            if(!$def) wp_send_json_error(__('ACF field unavailable for inline editing. Use the full editor.','custom-column-organizer'),403);
        }
        if($f['source']==='Pods'){
            $definition=pods($post->post_type,$id)->fields($f['key']);
            if(!$definition || luit_cco_pods_inline_blocked($definition)) wp_send_json_error(__('Use the full editor.','custom-column-organizer'),403);
        }
        $old=($f['source']==='Pods' && $f['kind']==='currency') ? luit_cco_currency_raw($id,$f['key']) : luit_cco_edit_raw($f,$id);
        if(!is_scalar($old)&&$old!==null) wp_send_json_error(__('Use the full editor.','custom-column-organizer'));
        $source=$f['source']; $kind=$f['kind'];
        $type='text'; $choices=[];
        if($source==='WordPress' && $kind==='author'){
            $pt=get_post_type_object($post->post_type);
            if(!post_type_supports($post->post_type,'author') || !current_user_can($pt->cap->edit_others_posts)) wp_send_json_error(__('No permission to change the author.','custom-column-organizer'),403);
            foreach(get_users(['fields'=>['ID','display_name']]) as $u) if(user_can($u->ID,$pt->cap->edit_posts)) $choices[]=['value'=>(string)$u->ID,'label'=>$u->display_name];
            $type='select';
        } elseif($source==='Taxonomy'){
            $tax=get_taxonomy($f['key']); if(!$tax || !is_object_in_taxonomy($post->post_type,$f['key']) || !current_user_can($tax->cap->assign_terms)) wp_send_json_error(__('No permission for this taxonomy.','custom-column-organizer'),403);
            $terms=get_terms(['taxonomy'=>$f['key'],'hide_empty'=>false]); if(is_wp_error($terms)) wp_send_json_error(__('Unable to retrieve terms.','custom-column-organizer'));
            foreach($terms as $term) $choices[]=['value'=>(string)$term->term_id,'label'=>$term->name];
            $type='multi';
        } elseif($source==='WordPress' && $kind==='date'){
            if(!in_array($post->post_status,['publish','private'],true)) wp_send_json_error(__('Use the full editor for this publication status.','custom-column-organizer'));
            $type='datetime-local';
        } elseif(in_array($kind,['date','date_picker'],true)) $type='date';
        elseif(in_array($kind,['url','website','oembed'],true)) $type='url';
        $numeric=in_array($f['kind'],['number','currency'],true);
        if(!isset($_POST['value'])) {
            $display=(string)$old;
            if($source==='Pods' && $kind==='currency'){
                $definition=pods($post->post_type,$id)->fields($f['key']);
                $options=luit_cco_pods_get($definition,'options',[]);
                $format=luit_cco_pods_get($definition,'currency_format',luit_cco_pods_get($options,'currency_format','i18n'));
                $input_type=luit_cco_pods_get($definition,'currency_format_type',luit_cco_pods_get($options,'currency_format_type','number'));
                $display=str_replace('.',luit_cco_pods_decimal_separator($format,$input_type),$display);
            }
            if($type==='date' && preg_match('/^\d{8}$/D',$display)) $display=substr($display,0,4).'-'.substr($display,4,2).'-'.substr($display,6,2);
            if($type==='date' && $display==='0000-00-00') $display='';
            if($type==='datetime-local') $display=str_replace(' ','T',substr($display,0,16));
            wp_send_json_success(['value'=>$display,'original'=>(string)$old,'numeric'=>$numeric,'type'=>$type,'choices'=>$choices]);
        }
        if(!is_string($_POST['value'])) wp_send_json_error(__('Invalid value.','custom-column-organizer'));
        $value=sanitize_text_field(wp_unslash($_POST['value']));
        $is_currency=$source==='Pods' && $kind==='currency';
        $original=isset($_POST['original'])&&is_string($_POST['original'])?sanitize_text_field(wp_unslash($_POST['original'])):'';
        if((string)$old!==$original) wp_send_json_error(__('The value has changed. Reopen the field.','custom-column-organizer'));
        if($numeric) $value=str_replace(',','.',$value);

        if($numeric && $value!=='' && (!preg_match('/^-?\d+(?:\.\d+)?$/D',$value)||!is_finite((float)$value))) wp_send_json_error(__('Enter a valid number.','custom-column-organizer'));
        if($type==='url' && $value!=='' && (!filter_var($value,FILTER_VALIDATE_URL)||!preg_match('~^https?://~i',$value))) wp_send_json_error(__('Enter a valid HTTP or HTTPS URL.','custom-column-organizer'));
        if($type==='date' && $value!=='') { $d=DateTimeImmutable::createFromFormat('!Y-m-d',$value); if(!$d || $d->format('Y-m-d')!==$value) wp_send_json_error(__('Invalid date.','custom-column-organizer')); }
        if($source==='WordPress'){
            $update=['ID'=>$id];
            if($kind==='title') { if($value==='') wp_send_json_error(__('Title cannot be empty.','custom-column-organizer')); $update['post_title']=$value; }
            elseif($kind==='author'){if(!in_array($value,array_column($choices,'value'),true)) wp_send_json_error(__('Invalid author.','custom-column-organizer')); $update['post_author']=(int)$value;}
            else { $value=str_replace('T',' ',$value); if(strlen($value)===16)$value.=substr((string)$old,16,3); $d=DateTimeImmutable::createFromFormat('!Y-m-d H:i:s',$value,wp_timezone()); if(!$d||$d->format('Y-m-d H:i:s')!==$value) wp_send_json_error(__('Invalid date or time.','custom-column-organizer')); if(($post->post_status==='publish' && $d->getTimestamp()>time()) || ($post->post_status==='future' && $d->getTimestamp()<=time())) wp_send_json_error(__('This change may alter publication status. Use the full editor.','custom-column-organizer')); $update['post_date']=$value; $update['post_date_gmt']=get_gmt_from_date($value); }
            if(is_wp_error(wp_update_post(wp_slash($update),true))) wp_send_json_error(__('Saving failed.','custom-column-organizer'));
        } elseif($source==='Taxonomy'){
            $ids=$value===''?[]:explode(',',$value); foreach($ids as $term) if(!in_array($term,array_column($choices,'value'),true)) wp_send_json_error(__('Invalid term.','custom-column-organizer'));
            if(is_wp_error(wp_set_object_terms($id,array_map('intval',$ids),$f['key'],false))) wp_send_json_error(__('Saving failed.','custom-column-organizer'));
        } elseif($f['source']==='ACF'){
            if(!empty($def['required'])&&$value==='') wp_send_json_error(__('This field is required.','custom-column-organizer'));
            if(!empty($def['maxlength']) && (function_exists('mb_strlen')?mb_strlen($value):strlen($value))>(int)$def['maxlength']) wp_send_json_error(__('The text is too long.','custom-column-organizer'));
            if($numeric&&$value!=='' && ((isset($def['min'])&&is_numeric($def['min'])&&(float)$value<(float)$def['min'])||(isset($def['max'])&&is_numeric($def['max'])&&(float)$value>(float)$def['max']))) wp_send_json_error(__('The number is outside the allowed range.','custom-column-organizer'));
            if($kind==='date_picker' && $value!=='') $value=str_replace('-','',$value);
            if(!function_exists('acf_validate_value') || !acf_validate_value($value,$def,'acf['.$f['field_key'].']')) wp_send_json_error(__('The value failed ACF validation.','custom-column-organizer'));
            if((string)$old!==$value && !update_field($f['field_key'],$value,$id)) wp_send_json_error(__('Saving failed.','custom-column-organizer'));
        }else{
            $pod=pods($post->post_type,$id); $def=$pod->fields($f['key']); $opts=luit_cco_pods_get($def,'options',[]);
            $option=static fn($k,$default=null)=>luit_cco_pods_get($def,$k,luit_cco_pods_get($opts,$k,$default));
            if(!$def || luit_cco_pods_inline_blocked($def)) wp_send_json_error(__('Use the full editor.','custom-column-organizer'));
            if($option('required') && $value==='') wp_send_json_error(__('This field is required.','custom-column-organizer'));
            $max=$option('text_max_length'); if($max && (function_exists('mb_strlen')?mb_strlen($value):strlen($value))>(int)$max) wp_send_json_error(__('The text is too long.','custom-column-organizer'));
            foreach(['min','max'] as $bound){$limit=$option($f['kind'].'_'.$bound);if($numeric&&$value!==''&&is_numeric($limit)&&($bound==='min'?(float)$value<(float)$limit:(float)$value>(float)$limit)) wp_send_json_error(__('The number is outside the allowed range.','custom-column-organizer'));}
            if((string)$old!==$value){
                $input=$value;
                if($numeric && $value!==''){
                    $format=$option($kind.'_format','i18n');
                    $decimal=luit_cco_pods_decimal_separator($format,$option($kind.'_format_type','number'));
                    $precision=(int)$option($kind.'_decimals',$kind==='currency'?2:0);
                    $fraction=explode('.',$value,2)[1]??'';
                    if(strlen(rtrim($fraction,'0'))>$precision) wp_send_json_error(__('Too many decimal places for this field.','custom-column-organizer'));
                    $input=str_replace('.',$decimal,$value);
                    // Ask the installed Pods field parser to verify the input before saving.
                    // Field definitions may expose options at the top level or nested.
                    if(!class_exists('PodsForm') || !is_callable(['PodsForm','field_method'])) wp_send_json_error(__('Pods number validation unavailable. Use the full editor.','custom-column-organizer'));
                    $matched=false;

                    foreach(array_unique([$input,$value,str_replace('.',',',$value)]) as $candidate){
                        $parsed=PodsForm::field_method($kind,'pre_save',$candidate,$id,$f['key'],$def);

                        if(is_scalar($parsed) && preg_match('/^-?\d+(?:\.\d+)?$/D',(string)$parsed) && luit_cco_decimal_canonical((string)$parsed)===luit_cco_decimal_canonical($value)){
                            $input=$candidate;$matched=true;break;
                        }
                    }
                    if(!$matched) wp_send_json_error(__('Pods cannot process this number exactly. Nothing was saved.','custom-column-organizer'));
                }

                if($is_currency){
                    // Currency is already validated and normalized; use Pods' own meta writer.
                    // This avoids reinterpreting a canonical decimal as localized input.
                    $api=pods_api();
                    if(!is_callable([$api,'save_post_meta'])) wp_send_json_error(__('Pods metadata storage unavailable. Use the full editor.','custom-column-organizer'));


                    $result=$api->save_post_meta($id,[$f['key']=>$value],false);
                }else{
                    $result=$pod->save($f['key'],$input);
                }

                if(is_wp_error($result)||!$result) wp_send_json_error(__('Pods could not save the value.','custom-column-organizer'));
                if($numeric && ($value!=='' || $is_currency)){
                    $stored=$is_currency ? luit_cco_currency_raw($id,$f['key']) : get_post_meta($id,$f['key'],true);
                    if(($value==='' ? (string)$stored!=='' : (!is_scalar($stored)||!preg_match('/^-?\d+(?:\.\d+)?$/D',(string)$stored)||luit_cco_decimal_canonical((string)$stored)!==luit_cco_decimal_canonical($value)))){
                        // Restore the previous raw scalar, without applying the locale parser a second time.
                        $restored=true;
                        if((string)$stored!==(string)$old){
                            $restored=$is_currency ? $api->save_post_meta($id,[$f['key']=>(string)$old],false) : update_post_meta($id,$f['key'],wp_slash((string)$old));
                        }
                        if((string)($is_currency ? luit_cco_currency_raw($id,$f['key']) : get_post_meta($id,$f['key'],true))!==(string)$old) wp_send_json_error(__('The saved value differs and restoration could not be confirmed. Check the field in the full editor.','custom-column-organizer'));
                        wp_send_json_error(__('The saved value differs. The original value was restored; use the full editor.','custom-column-organizer'));
                    }
                }
            }
        }
        wp_send_json_success(['html'=>wp_kses_post(luit_cco_value($f,$id,$row))]);
    } catch(Throwable $e){wp_send_json_error(__('Editing failed. Use the full editor.','custom-column-organizer'));}
});
