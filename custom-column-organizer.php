<?php
/**
 * Plugin Name: Custom Column Organizer
 * Description: Organize WordPress admin columns with native fields, custom fields, taxonomies, Pods and ACF.
 * Version: 1.1.1
 * Author: LUIT Consultancy
 * Author URI: https://luit.nl/
 * Requires at least: 6.0
 * Requires PHP: 8.0
 * License: GPL-2.0-or-later
 * Text Domain: custom-column-organizer
 * Domain Path: /languages
 */
if (!defined('ABSPATH')) exit;
define('LUIT_CCO_FILE', __FILE__);
define('LUIT_CCO_VERSION', get_file_data(LUIT_CCO_FILE, ['version' => 'Version'])['version']);
foreach (['pods','fields','edit','filters','profiles','render','lightbox','export','columns','preview','admin'] as $luit_cco_module) require __DIR__.'/includes/'.$luit_cco_module.'.php';

// Load bundled Dutch translations for standalone ZIP installations.
add_action( 'init', static function () {
    $locale = determine_locale();
    if ( in_array( $locale, ['nl_NL', 'nl_BE'], true ) ) {
        load_textdomain( 'custom-column-organizer', __DIR__ . '/languages/custom-column-organizer-' . $locale . '.mo', $locale );
    }
} );
