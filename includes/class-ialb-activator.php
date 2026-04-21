<?php
if ( ! defined( 'ABSPATH' ) ) exit;

class IALB_Activator {

    public static function activate() {
        global $wpdb;
        require_once ABSPATH . 'wp-admin/includes/upgrade.php';
        $charset = $wpdb->get_charset_collate();
        $p = $wpdb->prefix;

        dbDelta( "CREATE TABLE {$p}ialb_floor_plans (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            building varchar(200) NOT NULL DEFAULT '',
            floor varchar(50) NOT NULL DEFAULT '',
            attachment_id bigint(20) unsigned NOT NULL DEFAULT 0,
            created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY  (id)
        ) $charset;" );

        dbDelta( "CREATE TABLE {$p}ialb_rooms (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            name varchar(200) NOT NULL,
            building varchar(200) NOT NULL DEFAULT '',
            floor varchar(50) NOT NULL DEFAULT '',
            description varchar(500) NOT NULL DEFAULT '',
            floor_plan_id bigint(20) unsigned DEFAULT NULL,
            pin_x float DEFAULT NULL,
            pin_y float DEFAULT NULL,
            created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY  (id),
            KEY floor_plan_id (floor_plan_id)
        ) $charset;" );

        dbDelta( "CREATE TABLE {$p}ialb_categories (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            name varchar(200) NOT NULL,
            icon varchar(50) NOT NULL DEFAULT 'monitor',
            description varchar(500) NOT NULL DEFAULT '',
            created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY  (id)
        ) $charset;" );

        dbDelta( "CREATE TABLE {$p}ialb_custom_fields (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            category_id bigint(20) unsigned NOT NULL,
            name varchar(200) NOT NULL,
            field_type varchar(50) NOT NULL DEFAULT 'text',
            required tinyint(1) NOT NULL DEFAULT 0,
            options text,
            PRIMARY KEY  (id),
            KEY category_id (category_id)
        ) $charset;" );

        dbDelta( "CREATE TABLE {$p}ialb_assets (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            room_id bigint(20) unsigned NOT NULL,
            category_id bigint(20) unsigned NOT NULL,
            inventory_number varchar(100) NOT NULL DEFAULT '',
            serial_number varchar(200) NOT NULL DEFAULT '',
            manufacturer varchar(200) NOT NULL DEFAULT '',
            model varchar(200) NOT NULL DEFAULT '',
            status varchar(50) NOT NULL DEFAULT 'active',
            notes text,
            attachment_id bigint(20) unsigned NOT NULL DEFAULT 0,
            created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY  (id),
            KEY room_id (room_id),
            KEY category_id (category_id)
        ) $charset;" );

        dbDelta( "CREATE TABLE {$p}ialb_asset_field_values (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            asset_id bigint(20) unsigned NOT NULL,
            custom_field_id bigint(20) unsigned NOT NULL,
            value varchar(500) NOT NULL DEFAULT '',
            PRIMARY KEY  (id),
            KEY asset_id (asset_id),
            KEY custom_field_id (custom_field_id)
        ) $charset;" );

        update_option( 'ialb_db_version', IALB_VERSION );
    }
}
