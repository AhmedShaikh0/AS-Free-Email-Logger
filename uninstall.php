<?php
/**
 * AS Free Email Logger Uninstall
 *
 * @package ASFreeEmailLogger
 */

// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit;
}

// Exit if not called by WordPress
if (!defined('WP_UNINSTALL_PLUGIN')) {
    exit;
}

// Delete database table
global $wpdb;
$table_name = $wpdb->prefix . 'email_logger';

// Use direct query for DROP TABLE with proper escaping
// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange
$wpdb->query("DROP TABLE IF EXISTS `" . esc_sql($table_name) . "`");

// Clear any cached data
wp_cache_delete('as_email_logger_logs', 'as_free_email_logger');