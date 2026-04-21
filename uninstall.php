<?php
if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) exit;

global $wpdb;
$p = $wpdb->prefix;
foreach ( array( 'ialb_asset_field_values', 'ialb_assets', 'ialb_custom_fields', 'ialb_categories', 'ialb_rooms', 'ialb_floor_plans' ) as $tbl ) {
    $wpdb->query( "DROP TABLE IF EXISTS {$p}{$tbl}" );
}
delete_option( 'ialb_db_version' );
