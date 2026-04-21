<?php
if ( ! defined( 'ABSPATH' ) ) exit;

class IALB_Shortcodes {

    public static function init() {
        add_shortcode( 'asset_live_board', array( __CLASS__, 'render' ) );
        add_action( 'wp_enqueue_scripts', array( __CLASS__, 'enqueue' ) );
    }

    public static function enqueue() {
        wp_register_style( 'ialb-frontend', IALB_PLUGIN_URL . 'assets/css/frontend.css', array(), IALB_VERSION );
        wp_register_script( 'tesseract-js', 'https://cdn.jsdelivr.net/npm/tesseract.js@5/dist/tesseract.min.js', array(), '5', true );
        wp_register_script( 'ialb-frontend', IALB_PLUGIN_URL . 'assets/js/frontend.js', array( 'jquery', 'tesseract-js' ), IALB_VERSION, true );
        wp_localize_script( 'ialb-frontend', 'IALB', array(
            'ajax_url' => admin_url( 'admin-ajax.php' ),
            'nonce'    => wp_create_nonce( 'ialb_nonce' ),
            'plugin_url' => IALB_PLUGIN_URL,
        ) );
    }

    public static function render( $atts ) {
        wp_enqueue_style( 'ialb-frontend' );
        wp_enqueue_script( 'ialb-frontend' );
        ob_start();
        include IALB_PLUGIN_DIR . 'public/views/app.php';
        return ob_get_clean();
    }
}
