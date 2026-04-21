<?php
if ( ! defined( 'ABSPATH' ) ) exit;

class IALB_DB {

    public static function t( $name ) {
        global $wpdb;
        return $wpdb->prefix . 'ialb_' . $name;
    }

    public static function attachment_url( $id ) {
        if ( ! $id ) return '';
        return wp_get_attachment_url( $id ) ?: '';
    }

    // Floor Plans
    public static function get_floor_plans() {
        global $wpdb;
        $t = self::t( 'floor_plans' );
        $rows = $wpdb->get_results( "SELECT * FROM $t ORDER BY building, floor" );
        foreach ( $rows as $r ) {
            $r->image_url = self::attachment_url( $r->attachment_id );
        }
        return $rows;
    }

    public static function create_floor_plan( $building, $floor, $attachment_id ) {
        global $wpdb;
        $wpdb->insert( self::t( 'floor_plans' ), array(
            'building' => $building,
            'floor' => $floor,
            'attachment_id' => intval( $attachment_id ),
        ) );
        return $wpdb->insert_id;
    }

    public static function delete_floor_plan( $id ) {
        global $wpdb;
        $row = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM " . self::t( 'floor_plans' ) . " WHERE id=%d", $id ) );
        if ( $row && $row->attachment_id ) {
            wp_delete_attachment( $row->attachment_id, true );
        }
        $wpdb->update( self::t( 'rooms' ), array( 'floor_plan_id' => null, 'pin_x' => null, 'pin_y' => null ), array( 'floor_plan_id' => $id ) );
        return $wpdb->delete( self::t( 'floor_plans' ), array( 'id' => $id ) );
    }

    // Rooms
    public static function get_rooms() {
        global $wpdb;
        $tr = self::t( 'rooms' );
        $ta = self::t( 'assets' );
        $tf = self::t( 'floor_plans' );
        $rows = $wpdb->get_results( "
            SELECT r.*,
                   (SELECT COUNT(*) FROM $ta a WHERE a.room_id = r.id) AS asset_count,
                   f.attachment_id AS fp_attachment_id
            FROM $tr r LEFT JOIN $tf f ON r.floor_plan_id = f.id
            ORDER BY r.name
        " );
        foreach ( $rows as $r ) {
            $r->floor_plan_image = self::attachment_url( $r->fp_attachment_id );
        }
        return $rows;
    }

    public static function get_room( $id ) {
        global $wpdb;
        $tr = self::t( 'rooms' );
        $ta = self::t( 'assets' );
        $tf = self::t( 'floor_plans' );
        $r = $wpdb->get_row( $wpdb->prepare( "
            SELECT r.*,
                   (SELECT COUNT(*) FROM $ta a WHERE a.room_id = r.id) AS asset_count,
                   f.attachment_id AS fp_attachment_id
            FROM $tr r LEFT JOIN $tf f ON r.floor_plan_id = f.id
            WHERE r.id = %d
        ", $id ) );
        if ( $r ) {
            $r->floor_plan_image = self::attachment_url( $r->fp_attachment_id );
        }
        return $r;
    }

    public static function save_room( $data, $id = 0 ) {
        global $wpdb;
        $fields = array(
            'name' => sanitize_text_field( $data['name'] ?? '' ),
            'building' => sanitize_text_field( $data['building'] ?? '' ),
            'floor' => sanitize_text_field( $data['floor'] ?? '' ),
            'description' => sanitize_text_field( $data['description'] ?? '' ),
            'floor_plan_id' => isset( $data['floor_plan_id'] ) && $data['floor_plan_id'] ? intval( $data['floor_plan_id'] ) : null,
            'pin_x' => isset( $data['pin_x'] ) && $data['pin_x'] !== '' ? floatval( $data['pin_x'] ) : null,
            'pin_y' => isset( $data['pin_y'] ) && $data['pin_y'] !== '' ? floatval( $data['pin_y'] ) : null,
        );
        if ( $id ) {
            $wpdb->update( self::t( 'rooms' ), $fields, array( 'id' => $id ) );
            return $id;
        }
        $wpdb->insert( self::t( 'rooms' ), $fields );
        return $wpdb->insert_id;
    }

    public static function delete_room( $id ) {
        global $wpdb;
        $wpdb->delete( self::t( 'assets' ), array( 'room_id' => $id ) );
        return $wpdb->delete( self::t( 'rooms' ), array( 'id' => $id ) );
    }

    // Categories
    public static function get_categories() {
        global $wpdb;
        return $wpdb->get_results( "SELECT * FROM " . self::t( 'categories' ) . " ORDER BY name" );
    }

    public static function save_category( $data, $id = 0 ) {
        global $wpdb;
        $fields = array(
            'name' => sanitize_text_field( $data['name'] ?? '' ),
            'icon' => sanitize_text_field( $data['icon'] ?? 'monitor' ),
            'description' => sanitize_text_field( $data['description'] ?? '' ),
        );
        if ( $id ) {
            $wpdb->update( self::t( 'categories' ), $fields, array( 'id' => $id ) );
            return $id;
        }
        $wpdb->insert( self::t( 'categories' ), $fields );
        return $wpdb->insert_id;
    }

    public static function delete_category( $id ) {
        global $wpdb;
        $wpdb->delete( self::t( 'custom_fields' ), array( 'category_id' => $id ) );
        $wpdb->delete( self::t( 'assets' ), array( 'category_id' => $id ) );
        return $wpdb->delete( self::t( 'categories' ), array( 'id' => $id ) );
    }

    // Custom Fields
    public static function get_custom_fields( $category_id = 0 ) {
        global $wpdb;
        $t = self::t( 'custom_fields' );
        if ( $category_id ) {
            $rows = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM $t WHERE category_id = %d ORDER BY name", $category_id ) );
        } else {
            $rows = $wpdb->get_results( "SELECT * FROM $t ORDER BY name" );
        }
        foreach ( $rows as $r ) {
            $r->options_parsed = $r->options ? json_decode( $r->options, true ) : null;
        }
        return $rows;
    }

    public static function save_custom_field( $data, $id = 0 ) {
        global $wpdb;
        $fields = array(
            'category_id' => intval( $data['category_id'] ?? 0 ),
            'name' => sanitize_text_field( $data['name'] ?? '' ),
            'field_type' => sanitize_text_field( $data['field_type'] ?? 'text' ),
            'required' => ! empty( $data['required'] ) ? 1 : 0,
            'options' => isset( $data['options'] ) && $data['options'] ? wp_json_encode( $data['options'] ) : null,
        );
        if ( $id ) {
            $wpdb->update( self::t( 'custom_fields' ), $fields, array( 'id' => $id ) );
            return $id;
        }
        $wpdb->insert( self::t( 'custom_fields' ), $fields );
        return $wpdb->insert_id;
    }

    public static function delete_custom_field( $id ) {
        global $wpdb;
        $wpdb->delete( self::t( 'asset_field_values' ), array( 'custom_field_id' => $id ) );
        return $wpdb->delete( self::t( 'custom_fields' ), array( 'id' => $id ) );
    }

    // Assets
    public static function get_assets( $filters = array() ) {
        global $wpdb;
        $ta = self::t( 'assets' );
        $tr = self::t( 'rooms' );
        $tc = self::t( 'categories' );

        $where = array( '1=1' );
        $params = array();
        if ( ! empty( $filters['room_id'] ) ) {
            $where[] = 'a.room_id = %d';
            $params[] = intval( $filters['room_id'] );
        }
        if ( ! empty( $filters['category_id'] ) ) {
            $where[] = 'a.category_id = %d';
            $params[] = intval( $filters['category_id'] );
        }
        if ( ! empty( $filters['status'] ) ) {
            $where[] = 'a.status = %s';
            $params[] = $filters['status'];
        }
        if ( ! empty( $filters['search'] ) ) {
            $like = '%' . $wpdb->esc_like( $filters['search'] ) . '%';
            $where[] = '(a.serial_number LIKE %s OR a.inventory_number LIKE %s OR a.manufacturer LIKE %s OR a.model LIKE %s)';
            array_push( $params, $like, $like, $like, $like );
        }
        $where_sql = implode( ' AND ', $where );

        $sql = "SELECT a.*, r.name AS room_name, c.name AS category_name
                FROM $ta a
                LEFT JOIN $tr r ON a.room_id = r.id
                LEFT JOIN $tc c ON a.category_id = c.id
                WHERE $where_sql
                ORDER BY a.created_at DESC";

        $rows = $params ? $wpdb->get_results( $wpdb->prepare( $sql, $params ) ) : $wpdb->get_results( $sql );
        foreach ( $rows as $r ) {
            $r->image_url = self::attachment_url( $r->attachment_id );
            $r->field_values = self::get_asset_field_values( $r->id );
        }
        return $rows;
    }

    public static function get_asset( $id ) {
        $assets = self::get_assets();
        foreach ( $assets as $a ) {
            if ( $a->id == $id ) return $a;
        }
        return null;
    }

    public static function get_asset_field_values( $asset_id ) {
        global $wpdb;
        $tv = self::t( 'asset_field_values' );
        $tc = self::t( 'custom_fields' );
        return $wpdb->get_results( $wpdb->prepare( "
            SELECT v.*, c.name AS field_name
            FROM $tv v LEFT JOIN $tc c ON v.custom_field_id = c.id
            WHERE v.asset_id = %d
        ", $asset_id ) );
    }

    public static function save_asset( $data, $id = 0 ) {
        global $wpdb;
        $fields = array(
            'room_id' => intval( $data['room_id'] ?? 0 ),
            'category_id' => intval( $data['category_id'] ?? 0 ),
            'inventory_number' => sanitize_text_field( $data['inventory_number'] ?? '' ),
            'serial_number' => sanitize_text_field( $data['serial_number'] ?? '' ),
            'manufacturer' => sanitize_text_field( $data['manufacturer'] ?? '' ),
            'model' => sanitize_text_field( $data['model'] ?? '' ),
            'status' => sanitize_text_field( $data['status'] ?? 'active' ),
            'notes' => sanitize_textarea_field( $data['notes'] ?? '' ),
            'attachment_id' => intval( $data['attachment_id'] ?? 0 ),
        );
        if ( $id ) {
            $wpdb->update( self::t( 'assets' ), $fields, array( 'id' => $id ) );
            $wpdb->delete( self::t( 'asset_field_values' ), array( 'asset_id' => $id ) );
        } else {
            $wpdb->insert( self::t( 'assets' ), $fields );
            $id = $wpdb->insert_id;
        }
        if ( ! empty( $data['field_values'] ) && is_array( $data['field_values'] ) ) {
            foreach ( $data['field_values'] as $fv ) {
                $wpdb->insert( self::t( 'asset_field_values' ), array(
                    'asset_id' => $id,
                    'custom_field_id' => intval( $fv['custom_field_id'] ),
                    'value' => sanitize_text_field( $fv['value'] ),
                ) );
            }
        }
        return $id;
    }

    public static function delete_asset( $id ) {
        global $wpdb;
        $asset = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM " . self::t( 'assets' ) . " WHERE id=%d", $id ) );
        if ( $asset && $asset->attachment_id ) {
            wp_delete_attachment( $asset->attachment_id, true );
        }
        $wpdb->delete( self::t( 'asset_field_values' ), array( 'asset_id' => $id ) );
        return $wpdb->delete( self::t( 'assets' ), array( 'id' => $id ) );
    }
}
