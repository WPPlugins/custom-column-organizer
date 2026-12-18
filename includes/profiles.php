<?php
if (!defined('ABSPATH')) exit;
function luit_cco_profiles($type) {
    $all = get_option('luit_cco_profiles', []);
    return ['default'=>['name'=>__('Standard','custom-column-organizer')]] + array_filter((array)($all[$type] ?? []), static function($profile){ return empty($profile['trashed']); });
}
function luit_cco_profile_id($type) {
    $id = get_user_meta(get_current_user_id(), 'luit_cco_profile_'.$type, true);
    return isset(luit_cco_profiles($type)[$id]) ? $id : 'default';
}
function luit_cco_editor_profile_id($type) {
    $id = get_user_meta(get_current_user_id(), 'luit_cco_edit_profile_'.$type, true);
    return isset(luit_cco_profiles($type)[$id]) ? $id : luit_cco_profile_id($type);
}
function luit_cco_profile_url($type, $admin = false, $editing = false) {
    return admin_url($admin ? 'admin.php?page='.($editing?'luit-cco-edit':'luit-cco').'&type='.$type : ($type === 'attachment' ? 'upload.php?mode=list' : 'edit.php?post_type='.$type));
}
add_action('admin_post_luit_cco_profile', function() {
    check_admin_referer('luit_cco_profile');
    $type = sanitize_key(wp_unslash($_POST['type'] ?? ''));
    $obj = get_post_type_object($type);
    if (!$obj || !current_user_can($obj->cap->edit_posts)) wp_die(esc_html__('Access denied.','custom-column-organizer'));
    $op = sanitize_key(wp_unslash($_POST['operation'] ?? 'select'));
    $id = sanitize_key(wp_unslash($_POST['profile'] ?? 'default'));
    $profiles = luit_cco_profiles($type);
    if (!isset($profiles[$id]) && !in_array($op, ['restore','purge'], true)) $id = 'default';
    $admin = isset($_POST['settings']) && '1' === sanitize_key(wp_unslash($_POST['settings'])) && current_user_can('manage_options');
    $active = luit_cco_profile_id($type);
    $edit = $admin && in_array($op, ['edit','new'], true);
    if ($op === 'edit' && !$admin) wp_die(esc_html__('Access denied.','custom-column-organizer'));
    if ($op === 'view' && !$admin) wp_die(esc_html__('Access denied.','custom-column-organizer'));
    if (!in_array($op, ['select','edit','view'], true)) {
        if (!$admin) wp_die(esc_html__('Access denied.','custom-column-organizer'));
        $all = get_option('luit_cco_profiles', []);
        $name = sanitize_text_field(wp_unslash($_POST['profile_name'] ?? ''));
        if (in_array($op,['new','copy','rename'],true) && $name !== '' && !luit_cco_name_exists($profiles + (array)($all[$type] ?? []),$name)) {
            if ($op === 'rename' && $id !== 'default') $all[$type][$id]['name'] = $name;
            elseif ($op !== 'rename') {
                $layout = $op === 'copy' ? luit_cco_profile_layout($type,$id) : null;
                $id = 'p'.str_replace('-','',wp_generate_uuid4());
                $all[$type][$id] = ['name'=>$name,'layout'=>$layout];
                if ($op === 'copy') set_transient('luit_cco_copy_'.get_current_user_id(), $name, MINUTE_IN_SECONDS);
            }
        } elseif ($op === 'trash' && $id !== 'default' && isset($profiles[$id])) {
            $all[$type][$id]['trashed'] = true;
            if ($active === $id) update_user_meta(get_current_user_id(),'luit_cco_profile_'.$type,'default');
        } elseif ($id !== 'default' && !empty($all[$type][$id]['trashed'])) {
            if ($op === 'purge') unset($all[$type][$id]);
            if ($op === 'restore' && !luit_cco_name_exists($profiles,$all[$type][$id]['name'])) unset($all[$type][$id]['trashed']);
        }
        update_option('luit_cco_profiles',$all,false);
    }
    if (in_array($op, ['select','view'], true)) update_user_meta(get_current_user_id(),'luit_cco_profile_'.$type,$id);
    if ($edit) update_user_meta(get_current_user_id(),'luit_cco_edit_profile_'.$type,$id);
    wp_safe_redirect(luit_cco_profile_url($type,$admin && $op !== 'view',$edit)); exit;
});
function luit_cco_profile_layout($type,$id) {
    if ($id === 'default') { $all=luit_cco_configs(); return $all[$type] ?? null; }
    return luit_cco_profiles($type)[$id]['layout'] ?? null;
}
function luit_cco_fold_name($name){return function_exists('mb_strtolower')?mb_strtolower(trim($name),'UTF-8'):strtolower(trim($name));}
function luit_cco_name_exists($profiles,$name){
    foreach($profiles as $p) if(luit_cco_fold_name($p['name'])===luit_cco_fold_name($name)) return true;
    return false;
}
function luit_cco_profile_controls($type,$admin=false,$editing=false,$editor_id=null) {
    $profiles=luit_cco_profiles($type); $id=$editing ? ($editor_id ?? luit_cco_editor_profile_id($type)) : luit_cco_profile_id($type);
    if (!$admin && count($profiles)<2) return;
    ?>
    <?php if($admin && !$editing){ $fields=luit_cco_fields($type); $stored=get_option('luit_cco_profiles',[]); $trash=array_filter((array)($stored[$type]??[]),static function($p){return !empty($p['trashed']);}); ?>
    <div class="cco-overview-section cco-overview-heading"><h2><?php echo esc_html__('Column Layouts','custom-column-organizer'); ?></h2><button type="button" class="page-title-action" id="cco-profile-new" aria-expanded="false" aria-controls="cco-profile-panel"><?php echo esc_html__('New column layout','custom-column-organizer'); ?></button></div>
    <p><?php echo esc_html(sprintf(
/* translators: %s: Post type plural label. */
__('Activate, view or manage column layouts for %s.','custom-column-organizer'),get_post_type_object($type)->labels->name)); ?></p>
<div id="cco-profile-panel" hidden>    <h2 id="cco-profile-heading"><?php echo esc_html__('New column layout','custom-column-organizer'); ?></h2>
    <p id="cco-profile-description"><?php echo esc_html__('Create a new column layout and then choose which columns to display.','custom-column-organizer'); ?></p>
    <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" id="cco-profile-form">
    <?php wp_nonce_field('luit_cco_profile'); ?>
    <input type="hidden" name="action" value="luit_cco_profile"><input type="hidden" name="type" value="<?php echo esc_attr($type); ?>"><input type="hidden" name="settings" value="1"><input type="hidden" name="editing" value="1"><input type="hidden" name="operation" value="new"><input type="hidden" name="profile" value="default">
    <label for="cco-profile-name"><?php echo esc_html__('Layout name','custom-column-organizer'); ?></label><br><div class="cco-create-row"><input id="cco-profile-name" name="profile_name" class="regular-text" placeholder="<?php echo esc_attr__('For example: Contact details','custom-column-organizer'); ?>" maxlength="200">
    <button class="button button-primary" id="cco-profile-submit" disabled><?php echo esc_html__('Create column layout','custom-column-organizer'); ?></button> <button type="button" class="button" id="cco-profile-cancel" hidden><?php echo esc_html__('Cancel','custom-column-organizer'); ?></button></div><p id="cco-name-warning" class="description" hidden><?php echo esc_html__('This name already exists.','custom-column-organizer'); ?></p>
    </form></div>
    <table class="widefat striped cco-profile-table" style="width:100%"><thead><tr><th class="cco-profile-name"><?php echo esc_html__('Name','custom-column-organizer'); ?></th><th class="cco-profile-count"><?php echo esc_html__('Count','custom-column-organizer'); ?></th><th><?php echo esc_html__('Columns used','custom-column-organizer'); ?></th></tr></thead><tbody>
    <?php foreach($profiles as $key=>$p){ $layout=luit_cco_normalize_layout(luit_cco_profile_layout($type,$key)??[],$fields); $rows=$layout['rows']??luit_cco_native_rows($type,$fields);
        $labels=[];
        foreach($rows as $row){
            $field=luit_cco_descriptor($row['id'],$fields);
            if(!$field)continue;
            $labels[]=wp_strip_all_tags($row['label']?:$field['label']);
        }
        ?>
    <tr><td><strong><?php echo esc_html($p['name']); ?></strong><?php if($key===$id){ ?> <span class="description"><?php echo esc_html__('— Active','custom-column-organizer'); ?></span><?php } ?><div class="row-actions cco-profile-actions">
    <?php $first=true; foreach(($key!==$id?['select'=>__('Activate','custom-column-organizer')]:[]) + ['view'=>__('View','custom-column-organizer'),'edit'=>__('Edit','custom-column-organizer'),'copy'=>__('Duplicate','custom-column-organizer')] + ($key==='default'?[]:['rename'=>__('Rename','custom-column-organizer'),'trash'=>__('Trash','custom-column-organizer')]) as $op=>$label){ ?>
    <?php if(!$first) echo ' <span aria-hidden="true">|</span> '; $first=false; ?> <button type="button" class="button-link cco-profile-action <?php echo esc_attr($op==='trash'?'cco-delete':''); ?>" data-profile="<?php echo esc_attr($key); ?>" data-operation="<?php echo esc_attr($op); ?>" data-name="<?php echo esc_attr($p['name']); ?>"><?php echo esc_html($label); ?></button>
    <?php } ?></div></td><td><?php echo esc_html((string)count($labels)); ?></td><td class="cco-profile-columns"><?php echo esc_html(implode(' · ',$labels)); ?></td></tr>
    <?php } ?></tbody></table>
    <?php if($trash){ ?><details class="cco-trash"><summary><?php echo esc_html(sprintf(
/* translators: %s: Number of trashed column layouts. */
__('Trash (%s)','custom-column-organizer'),(string)count($trash))); ?></summary><table class="widefat striped cco-profile-table"><thead><tr><th><?php echo esc_html__('Name','custom-column-organizer'); ?></th></tr></thead><tbody>
    <?php foreach($trash as $key=>$p){ ?><tr><td><strong><?php echo esc_html($p['name']); ?></strong><div class="row-actions cco-profile-actions"><button type="button" class="button-link cco-profile-action" data-operation="restore" data-profile="<?php echo esc_attr($key); ?>" data-name="<?php echo esc_attr($p['name']); ?>"><?php echo esc_html__('Restore','custom-column-organizer'); ?></button> <span aria-hidden="true">|</span> <button type="button" class="button-link cco-profile-action cco-delete" data-operation="purge" data-profile="<?php echo esc_attr($key); ?>" data-name="<?php echo esc_attr($p['name']); ?>"><?php echo esc_html__('Delete permanently','custom-column-organizer'); ?></button></div></td></tr><?php } ?>
    </tbody></table></details><?php } ?>
<?php return; } ?>
    <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" <?php if($admin){ ?>id="cco-profile-form" style="margin:12px 0"<?php } ?>>
    <?php wp_nonce_field('luit_cco_profile'); ?>
    <input type="hidden" name="action" value="luit_cco_profile"><input type="hidden" name="type" value="<?php echo esc_attr($type); ?>"><input type="hidden" name="settings" value="<?php echo esc_attr($admin?'1':'0'); ?>">
    <?php if($admin){ ?><div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap"><?php } ?>
    <?php if($admin && $editing){ ?><input type="hidden" name="operation" value="edit"><?php } ?>
    <label for="cco-profile" <?php if($editing){ ?>class="screen-reader-text"<?php } ?>><?php echo esc_html__('Column layout','custom-column-organizer'); ?></label><select id="cco-profile" name="profile"><?php foreach($profiles as $key=>$p){ ?><option value="<?php echo esc_attr($key); ?>" <?php selected($id,$key); ?>><?php echo esc_html($p['name']); ?></option><?php } ?></select>
    <?php if($admin){ ?><input type="hidden" name="editing" value="<?php echo esc_attr($editing?'1':'0'); ?>"></div><?php if(!$editing){ ?><div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;margin-top:8px"><label for="cco-profile-name"><?php echo esc_html__('Layout name','custom-column-organizer'); ?></label><input id="cco-profile-name" name="profile_name" placeholder="<?php echo esc_attr__('For example: Contact details','custom-column-organizer'); ?>"><button class="button" name="operation" value="new" disabled><?php echo esc_html__('New','custom-column-organizer'); ?></button><button class="button" name="operation" value="copy" disabled><?php echo esc_html__('Duplicate','custom-column-organizer'); ?></button><?php if($id!=='default'){ ?><button class="button" name="operation" value="rename" disabled><?php echo esc_html__('Rename','custom-column-organizer'); ?></button><button class="button" name="operation" value="delete" onclick="return confirm(<?php echo esc_attr(wp_json_encode(__('Delete column layout?','custom-column-organizer'))); ?>)"><?php echo esc_html__('Delete','custom-column-organizer'); ?></button><?php } ?></div><p id="cco-name-warning" class="description" hidden><?php echo esc_html__('This name already exists.','custom-column-organizer'); ?></p><?php } ?><?php if(!$editing){ ?><p class="description"><?php echo esc_html__('Each layout displays its own selection of the same fields. Choose a layout to change the visible columns. A name is only an identifier; you choose the columns yourself.','custom-column-organizer'); ?></p><?php } } ?>
    </form><?php
}
