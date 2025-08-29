<?php
/**
 * AS Free Email Logger Activation
 *
 * @package ASFreeEmailLogger
 */

// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Create database table for storing email logs
 */
function as_email_logger_create_table() {
    global $wpdb;
    
    $table_name = $wpdb->prefix . 'email_logger';
    
    $charset_collate = $wpdb->get_charset_collate();
    
    // Check if table exists
    // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
    $existing_table = $wpdb->get_var($wpdb->prepare("SHOW TABLES LIKE %s", $table_name));
    
    if ($existing_table != $table_name) {
        // Table doesn't exist, create it with all fields
        $sql = "CREATE TABLE `" . esc_sql($table_name) . "` (
            id mediumint(9) NOT NULL AUTO_INCREMENT,
            to_email text NOT NULL,
            subject text NOT NULL,
            message longtext NOT NULL,
            headers text,
            attachments text,
            is_html tinyint(1) NOT NULL DEFAULT 0,
            status varchar(20) NOT NULL DEFAULT 'pending',
            error_message text,
            sent_date datetime DEFAULT '0000-00-00 00:00:00' NOT NULL,
            site_url varchar(255) NOT NULL,
            PRIMARY KEY  (id)
        ) {$charset_collate};";
        
        require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
        dbDelta($sql);
    } else {
        // Table exists, check if status column exists
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
        $status_column = $wpdb->get_var($wpdb->prepare("SHOW COLUMNS FROM `" . esc_sql($table_name) . "` LIKE %s", 'status'));
        
        // If status column doesn't exist, add it
        if (!$status_column) {
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange
            $wpdb->query("ALTER TABLE `" . esc_sql($table_name) . "` ADD COLUMN status varchar(20) NOT NULL DEFAULT 'pending'");
        }
        
        // Check if error_message column exists
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
        $error_message_column = $wpdb->get_var($wpdb->prepare("SHOW COLUMNS FROM `" . esc_sql($table_name) . "` LIKE %s", 'error_message'));
        
        // If error_message column doesn't exist, add it
        if (!$error_message_column) {
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange
            $wpdb->query("ALTER TABLE `" . esc_sql($table_name) . "` ADD COLUMN error_message text");
        }
    }
}

/**
 * Plugin activation hook
 */
function as_email_logger_activate() {
    as_email_logger_create_table();
}
register_activation_hook(__FILE__, 'as_email_logger_activate');