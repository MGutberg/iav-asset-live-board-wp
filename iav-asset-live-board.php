<?php
/**
 * Plugin Name: IAV Asset Live Board
 * Description: Inventarverwaltung für IT-Geräte mit Grundriss-Ansicht und OCR-Erkennung aus Fotos.
 * Version: 1.0.2
 * Author: MGutberg
 * Text Domain: iav-asset-live-board
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

define( 'IALB_VERSION', '1.0.2' );
define( 'IALB_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'IALB_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'IALB_PLUGIN_FILE', __FILE__ );

require_once IALB_PLUGIN_DIR . 'includes/class-ialb-db.php';
require_once IALB_PLUGIN_DIR . 'includes/class-ialb-activator.php';
require_once IALB_PLUGIN_DIR . 'includes/class-ialb-admin.php';
require_once IALB_PLUGIN_DIR . 'includes/class-ialb-ajax.php';
require_once IALB_PLUGIN_DIR . 'includes/class-ialb-shortcodes.php';

register_activation_hook( __FILE__, array( 'IALB_Activator', 'activate' ) );

add_action( 'plugins_loaded', function() {
    IALB_Admin::init();
    IALB_Ajax::init();
    IALB_Shortcodes::init();
});
