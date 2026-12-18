<?php
if (!defined('ABSPATH')) exit;
function luit_cco_value($f,$id,$row=[]){
    $opt=luit_cco_display_options($f,$row);
    $k=$f['key']; $source=$f['source']; $kind=$f['kind'];
    if($source==='WordPress') { switch($k){case 'parent': return esc_html(get_post_field('post_parent',$id)?get_the_title((int)get_post_field('post_parent',$id)):'—'); case 'title': return esc_html(get_the_title($id)); case 'author': return esc_html(get_the_author_meta('display_name',get_post_field('post_author',$id))); case 'date': return esc_html(get_the_date('', $id)); case 'comments': return (string)get_comments_number($id); case 'thumbnail': return luit_cco_image(get_post_thumbnail_id($id),[64,48],$opt); case 'status': $s=get_post_status_object(get_post_status($id)); return esc_html($s?$s->label:''); case 'id': return (string)$id; case 'excerpt': return luit_cco_text(get_the_excerpt($id),$opt['length']??100);} return ''; }
    if($source==='Taxonomy'){ $terms=get_the_terms($id,$k); return esc_html(is_array($terms)?implode(', ',wp_list_pluck($terms,'name')):'—'); }
    // Metadata may contain confidential information. Non-admin users need edit access to the item.
    if(!current_user_can('manage_options') || !current_user_can('edit_post',$id)) return '—';
    try { if($source==='Pods'&&function_exists('pods')) { $p=pods(get_post_type($id),$id); $v=$p->field($k); } elseif($source==='ACF'&&function_exists('get_field')) $v=get_field($f['field_key']?:$k,$id,$kind!=='oembed'); else $v=get_post_meta($id,$k,true); } catch(Throwable $e){ return '—'; }
    if($source==='Pods'){
        if($kind==='boolean')return ($v===null||$v==='')?'—':(in_array($v,[true,1,'1','yes','true'],true)?__('Yes','custom-column-organizer'):__('No','custom-column-organizer'));
        if($kind==='currency'&&is_numeric($v)){
            $code=$f['currency_code']??''; $symbols=['EUR'=>'€','USD'=>'$','GBP'=>'£','JPY'=>'¥','CAD'=>'CA$','AUD'=>'A$','CHF'=>'CHF'];
            $symbol=is_string($code)?($symbols[strtoupper($code)]??$code):'';
            return esc_html(trim($symbol.' '.number_format_i18n((float)$v,2)));
        }
    }
    if(luit_cco_post_relation($f)){
        $items=is_array($v)&&!isset($v['ID'])&&!isset($v['post_title'])?$v:[$v];$titles=[];
        foreach($items as $item){$pid=$item instanceof WP_Post?$item->ID:(is_array($item)?($item['ID']??0):(is_numeric($item)?$item:0));if(!$pid||!get_post((int)$pid)||!current_user_can('read_post',(int)$pid))continue;
            $title=get_the_title((int)$pid);$url=$opt['links']==='yes'&&current_user_can('edit_post',(int)$pid)?get_edit_post_link((int)$pid,'raw'):'';
            $titles[]=$url?luit_cco_link($url,$title):esc_html($title);
        }
        $count=count($titles);if($opt['mode']==='count')return (string)$count;
        if(!$count)return '—';if($opt['mode']==='limited'){$titles=array_slice($titles,0,$opt['limit']);if($count>count($titles))$titles[]='+'.($count-count($titles));}
        return implode(', ',$titles);
    }
    if($source==='ACF' && $kind==='google_map'){
        if(!is_array($v))return '—'; $address=is_scalar($v['address']??null)?(string)$v['address']:'';
        $coords=is_numeric($v['lat']??null)&&is_numeric($v['lng']??null)?sprintf('%.6F, %.6F',$v['lat'],$v['lng']):'';
        if($opt['mode']==='coords')return esc_html($coords?:'—');
        if($opt['mode']==='all')return esc_html(implode(' — ',array_filter([$address,$coords]))?:'—');
        if($opt['mode']==='address')return esc_html($address?:'—');
        $query=$coords?:$address; return $query?luit_cco_link('https://www.google.com/maps/search/?api=1&query='.rawurlencode($query),$address?:$coords):'—';
    }
    if($source==='ACF' && $kind==='oembed'){
        $url=is_string($v)?$v:''; if(!$url||!preg_match('~^https?://~i',$url)||!esc_url($url))return '—';
        if($opt['mode']==='presence')return '✓'; return luit_cco_link($url,$opt['mode']==='url'?$url:__('▶ View media','custom-column-organizer'));
    }
    if($source==='ACF' && $kind==='repeater'){
        $v=is_array($v)?$v:[]; if($opt['mode']==='count')return (string)count($v);
        if($opt['mode']==='sub')$v=array_map(fn($item)=>is_array($item)?($item[$opt['sub']]??''):'',$v);
    }
    if($source==='ACF' && in_array($kind,['select','radio','button_group','checkbox'],true)){
        // Read stored values independently of ACF's configured return format.
        $raw=get_post_meta($id,$k,true); $choices=$f['choices']??[]; $labels=[];
        foreach(is_array($raw)?$raw:[$raw] as $choice){if(!is_scalar($choice)||$choice==='')continue; $labels[]=(string)($choices[(string)$choice]??$choice);}
        return $labels?esc_html(implode(', ',$labels)):'—';
    }
    if($source==='ACF' && $kind==='gallery'){
        $raw=get_post_meta($id,$k,true); $ids=is_array($raw)?$raw:[]; $images=[]; $count=0;
        foreach($ids as $item){$aid=is_array($item)?($item['ID']??$item['id']??0):$item;if(!is_numeric($aid)||!wp_attachment_is_image((int)$aid))continue; $count++;if(count($images)<4){$img=luit_cco_image((int)$aid,'thumbnail',$opt,['class'=>'cco-gallery-thumb','style'=>'width:48px;height:48px;object-fit:cover;vertical-align:middle;margin:2px;']);if($img)$images[]=$img;}}
        return $images?implode(' ',$images).($count>count($images)?' <span>+'.($count-count($images)).'</span>':''):'—';
    }
    if(in_array($kind,['boolean','true_false'],true)) return $v?'✓':'—';
    if(in_array($kind,['image','file','avatar'],true)){ if($source==='ACF' && $kind==='image') $v=get_post_meta($id,$k,true); $items=is_array($v)&&!isset($v['ID'])&&!isset($v['id'])? $v:[$v]; $images=[]; foreach($items as $item){$aid=is_array($item)?($item['ID']??$item['id']??0):(is_numeric($item)?$item:0); if($aid&&wp_attachment_is_image((int)$aid)) $images[]=luit_cco_image((int)$aid,[64,48],$opt); if(count($images)>=4)break;} if($images)return implode(' ',$images); }
    if(in_array($kind,['pick','relationship','post_object'],true)&&is_numeric($v)&&get_post((int)$v)) return current_user_can('read_post',(int)$v)?esc_html(get_the_title((int)$v)):'—';
    $flatten=function($x,$depth=0) use (&$flatten,$kind){ if($depth>3)return ''; if($x instanceof WP_Post) return current_user_can('read_post',$x->ID)?$x->post_title:''; if($x instanceof WP_Term)return $x->name; if(is_array($x)){ foreach(['post_title','name','label','display_name','title'] as $key) if(isset($x[$key])&&is_scalar($x[$key])) { if(isset($x['ID'])&&isset($x['post_title'])&&!current_user_can('read_post',(int)$x['ID']))return ''; return (string)$x[$key]; } return implode(', ',array_filter(array_map(fn($a)=>$flatten($a,$depth+1),($kind==='repeater'?$x:array_slice($x,0,20))),fn($a)=>trim($a)!=='')); } return is_scalar($x)?(string)$x:''; };
    $v=$flatten($v); if($v===''||$v==='0000-00-00')return '—';
    if(in_array($kind,['date','date_picker'],true)){ $d=preg_match('/^\d{8}$/',$v)?DateTimeImmutable::createFromFormat('!Ymd',$v):false; if($d)$v=$d->format('Y-m-d'); if(preg_match('/^\d{4}-\d{2}-\d{2}$/',$v)){ $ts=strtotime($v); if($ts!==false)$v=wp_date(get_option('date_format'),$ts); } }
    if(in_array($kind,['url','website'],true)&&filter_var($v,FILTER_VALIDATE_URL)&&esc_url($v))return '<a href="'.esc_url($v).'" target="_blank" rel="noopener noreferrer">'.esc_html(wp_trim_words($v,8)).'</a>';
    return luit_cco_text($v,$opt['length']??180);
}

function luit_cco_text($v,$length){$v=trim(wp_strip_all_tags($v)); return $v===''?'—':esc_html($length?wp_html_excerpt($v,$length,'…'):$v);}
function luit_cco_link($url,$label){return '<a href="'.esc_url($url).'" target="_blank" rel="noopener noreferrer">'.esc_html($label).'</a>';}

/** Render a thumbnail with an optional, keyboard-accessible enlargement link. */
function luit_cco_image($id,$size,$options,$attributes=[]){
    $id=absint($id);
    if(!$id || !wp_attachment_is_image($id)) return '';
    $image=wp_get_attachment_image($id,$size,false,$attributes);
    if(!$image || ($options['lightbox']??'yes')==='no' || !current_user_can('read_post',$id)) return $image;
    $url=wp_get_attachment_image_url($id,'large');
    if(!$url || !esc_url($url)) return $image;
    $label=sprintf(/* translators: %s: attachment title. */ __('Enlarge image: %s','custom-column-organizer'),get_the_title($id));
    return '<a class="luit-cco-image-link" href="'.esc_url($url).'" aria-label="'.esc_attr($label).'">'.$image.'</a>';
}
