<?php
if (!defined('ABSPATH')) exit;
// Pods 3.x definitions can be objects implementing ArrayAccess, not plain arrays.
function luit_cco_pods_get($object,$key,$default=null){
    if(is_array($object)||$object instanceof ArrayAccess) return $object[$key]??$default;
    if(is_object($object)) return $object->$key??$default;
    return $default;
}
function luit_cco_pods_inline_blocked($field){
    $options=luit_cco_pods_get($field,'options',[]);
    foreach(['read_only','readonly','conditional_logic'] as $flag) if(luit_cco_pods_get($field,$flag,luit_cco_pods_get($options,$flag,false))) return true;
    return false;
}
function luit_cco_pods_fields($type){
    if(!function_exists('pods'))return [];
    $out=[];
    try {
        $pod=pods($type);
        if(!$pod || !method_exists($pod,'fields'))return [];
        $fields=$pod->fields();
        $definition=function_exists('pods_api')?pods_api()->load_pod(['name'=>$type]):null;
        $storage=luit_cco_pods_get($definition,'storage','');
        if(!is_iterable($fields))return [];
        foreach($fields as $name=>$field){
            $key=luit_cco_pods_get($field,'name',is_string($name)?$name:'');
            $kind=luit_cco_pods_get($field,'type','');
            if(!is_string($key)||$key===''||!is_string($kind)||$kind==='')continue;
             $format=luit_cco_pods_get($field,'pick_format_type',luit_cco_pods_get(luit_cco_pods_get($field,'options',[]),'pick_format_type',null));
            $options=luit_cco_pods_get($field,'options',[]);
            $pick_object=luit_cco_pods_get($field,'pick_object',luit_cco_pods_get($options,'pick_object',''));
            $choices=[];
            if($kind==='pick' && $pick_object==='custom-simple'){
                $raw=luit_cco_pods_get($field,'pick_custom',luit_cco_pods_get($options,'pick_custom',''));
                if(is_string($raw))foreach(preg_split('/\r\n|\r|\n/',$raw) as $line){
                    $parts=explode('|',trim($line),2);$value=trim($parts[0]);
                    if($value!=='' && sanitize_text_field($value)===$value)$choices[$value]=trim($parts[1]??$value);
                }
                elseif(is_array($raw))foreach($raw as $value=>$label)if(is_scalar($label)&&(string)$value!=='')$choices[$value]=(string)$label;
            }
            $out[$key]=['choices'=>$choices,'cardinality'=>in_array($format,['single','multi'],true)?$format:'unknown','label'=>luit_cco_pods_get($field,'label',$key),'kind'=>$kind,'sort'=>$storage==='meta'&&in_array($kind,['text','number','currency','date','datetime','time','boolean'],true),'storage'=>$storage,'inline_blocked'=>luit_cco_pods_inline_blocked($field),'currency_code'=>luit_cco_pods_get($field,'currency_sign',luit_cco_pods_get(luit_cco_pods_get($field,'options',[]),'currency_sign','')),'pick_object'=>$pick_object,'pick_val'=>luit_cco_pods_get($field,'pick_val','')];
        }
    } catch(Throwable $e){ /* Optional integration: native metadata remains available. */ }
    return $out;
}
function luit_cco_canonical_id($id,$fields){
    if(is_string($id)&&str_starts_with($id,'meta:'))foreach(['pods:','acf:'] as $prefix)if(isset($fields[$prefix.substr($id,5)]))return $prefix.substr($id,5);
    return $id;
}
function luit_cco_duplicate_fields($rows,$fields){
    $seen=[];$duplicates=[];
    foreach($rows as $r){$id=luit_cco_canonical_id($r['id']??'',$fields);if(isset($seen[$id]))$duplicates[$id]=$fields[$id]['label']??$id;$seen[$id]=true;}
    return array_values($duplicates);
}
function luit_cco_normalize_layout($layout,$fields){
    if(!isset($layout['rows'])||!is_array($layout['rows']))return $layout;
    $canonical=function($id)use($fields){if(is_string($id)&&str_starts_with($id,'meta:'))foreach(['pods:','acf:'] as $prefix)if(isset($fields[$prefix.substr($id,5)]))return $prefix.substr($id,5);return $id;};
    $rows=[];$seen=[];
    foreach($layout['rows'] as $r){$r['id']=$canonical($r['id']);if(isset($seen[$r['id']]))continue;$seen[$r['id']]=true;$rows[]=$r;}
    $layout['rows']=$rows;$layout['sort']=$canonical($layout['sort']??'');return $layout;
}

// Keep the public list layout unchanged; inactive settings are stored separately.
function luit_cco_editor_rows($rows,$hidden,$fields){
    $out=[];$seen=[];
    foreach([[$rows,true],[$hidden,false]] as [$items,$visible]){
        foreach($items as $r){$id=$r['id'];if(!luit_cco_descriptor($id,$fields))continue;if(str_starts_with($id,'meta:'))foreach(['pods:','acf:'] as $prefix)if(isset($fields[$prefix.substr($id,5)])){$id=$prefix.substr($id,5);break;}if(isset($seen[$id]))continue;$seen[$id]=true;$r['id']=$id;$r['visible']=$visible||$id==='wp:title';$out[]=$r;}
    }
    foreach($fields as $id=>$field){if(!isset($seen[$id]))$out[]=['id'=>$id,'label'=>'','width'=>0,'visible'=>$id==='wp:title'];}
    return $out;
}
