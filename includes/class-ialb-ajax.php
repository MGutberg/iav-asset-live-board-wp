<?php
if ( ! defined( 'ABSPATH' ) ) exit;

class IALB_Ajax {

    public static function init() {
        $actions = array(
            'rooms_list', 'rooms_save', 'rooms_delete', 'rooms_get',
            'categories_list', 'categories_save', 'categories_delete',
            'fields_list', 'fields_save', 'fields_delete',
            'assets_list', 'assets_save', 'assets_delete', 'assets_get',
            'floorplans_list', 'floorplans_save', 'floorplans_delete',
        );
        foreach ( $actions as $a ) {
            add_action( 'wp_ajax_ialb_' . $a, array( __CLASS__, 'handle_' . $a ) );
            // Frontend (angemeldet UND nicht)
            add_action( 'wp_ajax_nopriv_ialb_' . $a, array( __CLASS__, 'handle_' . $a ) );
        }
    }

    private static function check() {
        check_ajax_referer( 'ialb_nonce', 'nonce' );
    }

    private static function json( $data ) {
        wp_send_json( $data );
    }

    // Floor Plans
    public static function handle_floorplans_list() {
        self::check();
        self::json( IALB_DB::get_floor_plans() );
    }
    public static function handle_floorplans_save() {
        self::check();
        if ( ! current_user_can( 'manage_options' ) ) wp_send_json_error( 'Permission denied', 403 );
        $building = sanitize_text_field( $_POST['building'] ?? '' );
        $floor = sanitize_text_field( $_POST['floor'] ?? '' );
        $attachment_id = intval( $_POST['attachment_id'] ?? 0 );
        if ( ! $building || ! $floor || ! $attachment_id ) wp_send_json_error( 'Missing fields' );
        $id = IALB_DB::create_floor_plan( $building, $floor, $attachment_id );
        self::json( array( 'id' => $id ) );
    }
    public static function handle_floorplans_delete() {
        self::check();
        if ( ! current_user_can( 'manage_options' ) ) wp_send_json_error( 'Permission denied', 403 );
        $id = intval( $_POST['id'] ?? 0 );
        IALB_DB::delete_floor_plan( $id );
        self::json( array( 'ok' => true ) );
    }

    // Rooms
    public static function handle_rooms_list() {
        self::check();
        self::json( IALB_DB::get_rooms() );
    }
    public static function handle_rooms_get() {
        self::check();
        self::json( IALB_DB::get_room( intval( $_POST['id'] ?? 0 ) ) );
    }
    public static function handle_rooms_save() {
        self::check();
        if ( ! current_user_can( 'manage_options' ) ) wp_send_json_error( 'Permission denied', 403 );
        $data = $_POST;
        $id = intval( $data['id'] ?? 0 );
        $new_id = IALB_DB::save_room( $data, $id );
        self::json( array( 'id' => $new_id ) );
    }
    public static function handle_rooms_delete() {
        self::check();
        if ( ! current_user_can( 'manage_options' ) ) wp_send_json_error( 'Permission denied', 403 );
        IALB_DB::delete_room( intval( $_POST['id'] ?? 0 ) );
        self::json( array( 'ok' => true ) );
    }

    // Categories
    public static function handle_categories_list() {
        self::check();
        self::json( IALB_DB::get_categories() );
    }
    public static function handle_categories_save() {
        self::check();
        if ( ! current_user_can( 'manage_options' ) ) wp_send_json_error( 'Permission denied', 403 );
        $id = intval( $_POST['id'] ?? 0 );
        $new_id = IALB_DB::save_category( $_POST, $id );
        self::json( array( 'id' => $new_id ) );
    }
    public static function handle_categories_delete() {
        self::check();
        if ( ! current_user_can( 'manage_options' ) ) wp_send_json_error( 'Permission denied', 403 );
        IALB_DB::delete_category( intval( $_POST['id'] ?? 0 ) );
        self::json( array( 'ok' => true ) );
    }

    // Custom Fields
    public static function handle_fields_list() {
        self::check();
        $cat_id = intval( $_POST['category_id'] ?? 0 );
        self::json( IALB_DB::get_custom_fields( $cat_id ) );
    }
    public static function handle_fields_save() {
        self::check();
        if ( ! current_user_can( 'manage_options' ) ) wp_send_json_error( 'Permission denied', 403 );
        $data = $_POST;
        if ( ! empty( $data['options_text'] ) ) {
            $choices = array_filter( array_map( 'trim', explode( ',', $data['options_text'] ) ) );
            $data['options'] = array( 'choices' => array_values( $choices ) );
        }
        $id = intval( $data['id'] ?? 0 );
        $new_id = IALB_DB::save_custom_field( $data, $id );
        self::json( array( 'id' => $new_id ) );
    }
    public static function handle_fields_delete() {
        self::check();
        if ( ! current_user_can( 'manage_options' ) ) wp_send_json_error( 'Permission denied', 403 );
        IALB_DB::delete_custom_field( intval( $_POST['id'] ?? 0 ) );
        self::json( array( 'ok' => true ) );
    }

    // Assets
    public static function handle_assets_list() {
        self::check();
        $filters = array(
            'room_id' => $_POST['room_id'] ?? 0,
            'category_id' => $_POST['category_id'] ?? 0,
            'status' => sanitize_text_field( $_POST['status'] ?? '' ),
            'search' => sanitize_text_field( $_POST['search'] ?? '' ),
        );
        self::json( IALB_DB::get_assets( $filters ) );
    }
    public static function handle_assets_get() {
        self::check();
        self::json( IALB_DB::get_asset( intval( $_POST['id'] ?? 0 ) ) );
    }
    public static function handle_assets_save() {
        self::check();
        $data = $_POST;
        if ( ! empty( $data['field_values_json'] ) ) {
            $data['field_values'] = json_decode( stripslashes( $data['field_values_json'] ), true );
        }
        $id = intval( $data['id'] ?? 0 );
        $new_id = IALB_DB::save_asset( $data, $id );
        self::json( array( 'id' => $new_id ) );
    }
    public static function handle_assets_delete() {
        self::check();
        if ( ! current_user_can( 'manage_options' ) ) wp_send_json_error( 'Permission denied', 403 );
        IALB_DB::delete_asset( intval( $_POST['id'] ?? 0 ) );
        self::json( array( 'ok' => true ) );
    }
}
