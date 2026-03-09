<?php
/**
 * Database setup for Nexus AI
 */

// If this file is called directly, abort.
if ( ! defined( 'WPINC' ) ) {
    die;
}

class Nexus_AI_DB {

    /**
     * Create the custom database tables required for the plugin.
     * We are expanding the original schema to include 'user_phone' for lead capture.
     */
    public static function create_tables() {
        global $wpdb;
        
        $table_name = $wpdb->prefix . 'nexus_ai_chat_logs';
        $charset_collate = $wpdb->get_charset_collate();

        // We use DEFAULT 0 for user_id so guests can chat without throwing DB errors
        $sql = "CREATE TABLE $table_name (
            id mediumint(9) NOT NULL AUTO_INCREMENT,
            user_id mediumint(9) DEFAULT 0 NOT NULL,
            user_email varchar(100) NOT NULL,
            user_name varchar(100) NOT NULL,
            user_phone varchar(50) DEFAULT '' NOT NULL,
            message text NOT NULL,
            response text NOT NULL,
            time datetime DEFAULT '0000-00-00 00:00:00' NOT NULL,
            PRIMARY KEY  (id)
        ) $charset_collate;";

        require_once( ABSPATH . 'wp-admin/includes/upgrade.php' );
        dbDelta( $sql );
    }
}