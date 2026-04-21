<?php
if ( ! defined( 'ABSPATH' ) ) exit;

class IALB_Admin {

    public static function init() {
        add_action( 'admin_menu', array( __CLASS__, 'add_menu' ) );
        add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue' ) );
    }

    public static function enqueue( $hook ) {
        if ( strpos( $hook, 'ialb' ) === false ) return;
        wp_enqueue_media();
        wp_enqueue_style( 'ialb-admin', IALB_PLUGIN_URL . 'assets/css/admin.css', array(), IALB_VERSION );
        wp_enqueue_script( 'ialb-admin', IALB_PLUGIN_URL . 'assets/js/admin.js', array( 'jquery' ), IALB_VERSION, true );
        wp_localize_script( 'ialb-admin', 'IALB', array(
            'ajax_url' => admin_url( 'admin-ajax.php' ),
            'nonce'    => wp_create_nonce( 'ialb_nonce' ),
        ) );
    }

    public static function add_menu() {
        add_menu_page(
            'Asset Board',
            'Asset Board',
            'manage_options',
            'ialb_dashboard',
            array( __CLASS__, 'page_dashboard' ),
            'dashicons-grid-view',
            30
        );
        add_submenu_page( 'ialb_dashboard', 'Dashboard', 'Dashboard', 'manage_options', 'ialb_dashboard', array( __CLASS__, 'page_dashboard' ) );
        add_submenu_page( 'ialb_dashboard', 'Räume', 'Räume', 'manage_options', 'ialb_rooms', array( __CLASS__, 'page_rooms' ) );
        add_submenu_page( 'ialb_dashboard', 'Kategorien', 'Kategorien', 'manage_options', 'ialb_categories', array( __CLASS__, 'page_categories' ) );
        add_submenu_page( 'ialb_dashboard', 'Felder', 'Felder', 'manage_options', 'ialb_fields', array( __CLASS__, 'page_fields' ) );
        add_submenu_page( 'ialb_dashboard', 'Geräte', 'Geräte', 'manage_options', 'ialb_assets', array( __CLASS__, 'page_assets' ) );
    }

    public static function page_dashboard() {
        include IALB_PLUGIN_DIR . 'admin/views/dashboard.php';
    }
    public static function page_rooms() {
        include IALB_PLUGIN_DIR . 'admin/views/rooms.php';
    }
    public static function page_categories() {
        include IALB_PLUGIN_DIR . 'admin/views/categories.php';
    }
    public static function page_fields() {
        include IALB_PLUGIN_DIR . 'admin/views/fields.php';
    }
    public static function page_assets() {
        include IALB_PLUGIN_DIR . 'admin/views/assets.php';
    }
}
