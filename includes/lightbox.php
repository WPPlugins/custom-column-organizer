<?php
if (!defined('ABSPATH')) exit;
function luit_cco_enqueue_lightbox(){
    wp_enqueue_style('luit-cco-lightbox',plugins_url('assets/lightbox.css',LUIT_CCO_FILE),[],LUIT_CCO_VERSION);
    wp_enqueue_script('luit-cco-lightbox',plugins_url('assets/lightbox.js',LUIT_CCO_FILE),[],LUIT_CCO_VERSION,true);
    wp_localize_script('luit-cco-lightbox','luitCCOLightbox',[
        'title'=>__('Image preview','custom-column-organizer'),
        'close'=>__('Close','custom-column-organizer'),
        'previous'=>__('Previous image','custom-column-organizer'),
        'next'=>__('Next image','custom-column-organizer'),
        'error'=>__('The image could not be loaded.','custom-column-organizer'),
    ]);
}
