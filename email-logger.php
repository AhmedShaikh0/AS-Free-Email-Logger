<?php
/**
 * Plugin Name: AS Free Email Logger
 * Plugin URI: https://github.com/AhmedShaikh0/AS-Free-Email-Logger
 * Description: Logs all emails sent from WordPress for debugging and monitoring purposes.
 * Version: 1.0.0
 * Author: Ahmed Shaikh
 * Author URI: https://github.com/AhmedShaikh0
 * License: GPL v2 or later
 * Text Domain: as-free-email-logger
 */

// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit;
}

// Define plugin constants
define('AS_EMAIL_LOGGER_VERSION', '1.0.0');
define('AS_EMAIL_LOGGER_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('AS_EMAIL_LOGGER_PLUGIN_URL', plugin_dir_url(__FILE__));

// Include the activator
require_once AS_EMAIL_LOGGER_PLUGIN_DIR . 'includes/activator.php';

// Hook into WordPress email sending
add_filter('wp_mail', 'as_email_logger_capture_email', 10, 1);
add_action('wp_mail_failed', 'as_email_logger_capture_failed_email');

/**
 * Capture email data before it's sent
 *
 * @param array $mail Original mail data
 * @return array Unmodified mail data
 */
function as_email_logger_capture_email($mail) {
    // Log the email data
    as_email_logger_save_email($mail, true);
    return $mail;
}

/**
 * Capture failed email data
 *
 * @param WP_Error $wp_error The error object
 */
function as_email_logger_capture_failed_email($wp_error) {
    // Get the last email from the log (this is a simplification - in a real implementation,
    // you would need a more robust way to associate the error with the email)
    global $wpdb;
    $table_name = $wpdb->prefix . 'email_logger';
    
    // Update the last email as failed
    // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
    $wpdb->update(
        $table_name,
        array('status' => 'failed', 'error_message' => $wp_error->get_error_message()),
        array('id' => $wpdb->get_var("SELECT MAX(id) FROM `" . esc_sql($table_name) . "`")),
        array('%s', '%s'),
        array('%d')
    );
    
    // Clear cache
    wp_cache_delete('as_email_logger_logs', 'as_free_email_logger');
}

/**
 * Save email data to the database
 *
 * @param array $mail Mail data
 * @param bool $success Whether the email was sent successfully
 */
function as_email_logger_save_email($mail, $success = true) {
    // Create or update database table if needed
    as_email_logger_create_table();
    
    global $wpdb;
    $table_name = $wpdb->prefix . 'email_logger';
    
    // Check if content type is HTML
    $is_html = false;
    $headers = is_array($mail['headers']) ? $mail['headers'] : array($mail['headers']);
    
    foreach ($headers as $header) {
        if (is_string($header) && stripos($header, 'text/html') !== false) {
            $is_html = true;
            break;
        }
    }
    
    // Prepare data for insertion
    $data = array(
        'to_email' => is_array($mail['to']) ? implode(', ', $mail['to']) : $mail['to'],
        'subject' => $mail['subject'],
        'message' => $mail['message'],
        'headers' => is_array($mail['headers']) ? implode("\n", $mail['headers']) : $mail['headers'],
        'attachments' => !empty($mail['attachments']) ? implode(', ', $mail['attachments']) : '',
        'is_html' => $is_html ? 1 : 0,
        'status' => $success ? 'sent' : 'pending',
        'sent_date' => current_time('mysql'),
        'site_url' => get_site_url()
    );
    
    // Insert data into database
    // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
    $wpdb->insert($table_name, $data);
    
    // Clear cache
    wp_cache_delete('as_email_logger_logs', 'as_free_email_logger');
    
    // Trigger action for other plugins
    do_action('as_email_logger_email_saved');
}

/**
 * Add admin menu for viewing email logs
 */
function as_email_logger_admin_menu() {
    add_menu_page(
        esc_html__('AS Free Email Logger', 'as-free-email-logger'),
        esc_html__('AS Email Logger', 'as-free-email-logger'),
        'manage_options',
        'as-email-logger',
        'as_email_logger_admin_page',
        'dashicons-email',
        25
    );
}
add_action('admin_menu', 'as_email_logger_admin_menu');

/**
 * Get status label translation
 *
 * @param string $status Status value
 * @return string Translated status label
 */
function as_email_logger_get_status_label($status) {
    switch ($status) {
        case 'sent':
            return esc_html__('Sent', 'as-free-email-logger');
        case 'failed':
            return esc_html__('Failed', 'as-free-email-logger');
        case 'pending':
            return esc_html__('Pending', 'as-free-email-logger');
        case 'resent':
            return esc_html__('Resent', 'as-free-email-logger');
        default:
            // For unknown statuses, just return the status as is
            return esc_html($status);
    }
}

/**
 * Get status label for display in filter
 *
 * @param string $status Status value
 * @return string Translated status label
 */
function as_email_logger_get_filter_status_label($status) {
    switch ($status) {
        case 'all':
            return esc_html__('All', 'as-free-email-logger');
        case 'sent':
            return esc_html__('Sent', 'as-free-email-logger');
        case 'failed':
            return esc_html__('Failed', 'as-free-email-logger');
        case 'pending':
            return esc_html__('Pending', 'as-free-email-logger');
        case 'resent':
            return esc_html__('Resent', 'as-free-email-logger');
        default:
            // For unknown statuses, just return the status as is
            return esc_html($status);
    }
}

/**
 * Admin page for viewing email logs
 */
function as_email_logger_admin_page() {
    global $wpdb;
    
    $table_name = $wpdb->prefix . 'email_logger';
    
    // Handle actions
    if (isset($_GET['action']) && isset($_GET['id']) && isset($_GET['_wpnonce'])) {
        $action = sanitize_text_field(wp_unslash($_GET['action']));
        $id = intval($_GET['id']);
        
        switch ($action) {
            case 'delete':
                if (wp_verify_nonce(sanitize_text_field(wp_unslash($_GET['_wpnonce'])), 'delete_email_' . $id)) {
                    // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
                    $wpdb->delete($table_name, array('id' => $id), array('%d'));
                    // Clear cache
                    wp_cache_delete('as_email_logger_logs', 'as_free_email_logger');
                    
                    // Set success message
                    $success_message = esc_html__('Email log deleted successfully.', 'as-free-email-logger');
                    
                    // Redirect to prevent resubmission
                    $redirect_url = admin_url('admin.php?page=as-email-logger');
                    if (isset($_GET['status']) && !empty($_GET['status'])) {
                        $status = sanitize_text_field(wp_unslash($_GET['status']));
                        if ($status !== 'all') {
                            $redirect_url .= '&status=' . $status;
                        }
                    }
                    
                    // Store message in transient for display after redirect
                    set_transient('as_email_logger_message', $success_message, 60);
                    set_transient('as_email_logger_message_type', 'success', 60);
                    
                    wp_redirect($redirect_url);
                    exit;
                }
                break;
                
            case 'resend':
                if (wp_verify_nonce(sanitize_text_field(wp_unslash($_GET['_wpnonce'])), 'resend_email_' . $id)) {
                    // Get email data
                    // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
                    $email = $wpdb->get_row("SELECT * FROM `" . esc_sql($table_name) . "` WHERE id = " . intval($id));
                    
                    if ($email) {
                        // Prepare email data
                        $to = $email->to_email;
                        $subject = $email->subject;
                        $message = $email->message;
                        $headers = explode("\n", $email->headers);
                        $attachments = !empty($email->attachments) ? explode(', ', $email->attachments) : array();
                        
                        // Send email
                        $result = wp_mail($to, $subject, $message, $headers, $attachments);
                        
                        // Update status
                        $status = $result ? 'resent' : 'failed';
                        $error_message = $result ? '' : __('Failed to resend email', 'as-free-email-logger');
                        
                        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
                        $wpdb->update(
                            $table_name,
                            array(
                                'status' => $status,
                                'error_message' => $error_message,
                                'sent_date' => current_time('mysql')
                            ),
                            array('id' => $id),
                            array('%s', '%s', '%s'),
                            array('%d')
                        );
                        
                        // Clear cache
                        wp_cache_delete('as_email_logger_logs', 'as_free_email_logger');
                        
                        // Set success/error message
                        if ($result) {
                            $message = esc_html__('Email resent successfully.', 'as-free-email-logger');
                            $message_type = 'success';
                        } else {
                            $message = esc_html__('Failed to resend email.', 'as-free-email-logger');
                            $message_type = 'error';
                        }
                        
                        // Redirect to prevent resubmission
                        $redirect_url = admin_url('admin.php?page=as-email-logger');
                        if (isset($_GET['status']) && !empty($_GET['status'])) {
                            $status = sanitize_text_field(wp_unslash($_GET['status']));
                            if ($status !== 'all') {
                                $redirect_url .= '&status=' . $status;
                            }
                        }
                        
                        // Store message in transient for display after redirect
                        set_transient('as_email_logger_message', $message, 60);
                        set_transient('as_email_logger_message_type', $message_type, 60);
                        
                        wp_redirect($redirect_url);
                        exit;
                    }
                }
                break;
                
            case 'delete_all':
                if (wp_verify_nonce(sanitize_text_field(wp_unslash($_GET['_wpnonce'])), 'delete_all_logs')) {
                    // Use DELETE instead of TRUNCATE for better compatibility
                    // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
                    $wpdb->query("DELETE FROM `" . esc_sql($table_name) . "`");
                    // Clear cache
                    wp_cache_delete('as_email_logger_logs', 'as_free_email_logger');
                    
                    // Set success message
                    $success_message = esc_html__('All email logs have been deleted.', 'as-free-email-logger');
                    
                    // Redirect to prevent resubmission
                    $redirect_url = admin_url('admin.php?page=as-email-logger');
                    
                    // Store message in transient for display after redirect
                    set_transient('as_email_logger_message', $success_message, 60);
                    set_transient('as_email_logger_message_type', 'success', 60);
                    
                    wp_redirect($redirect_url);
                    exit;
                }
                break;
        }
    }
    
    // Display messages from transients
    $message = get_transient('as_email_logger_message');
    $message_type = get_transient('as_email_logger_message_type');
    
    if ($message) {
        echo '<div class="notice notice-' . esc_attr($message_type) . '"><p>' . esc_html($message) . '</p></div>';
        
        // Delete the transients
        delete_transient('as_email_logger_message');
        delete_transient('as_email_logger_message_type');
    }
    
    // Get filter parameters
    $status_filter = isset($_GET['status']) ? sanitize_text_field(wp_unslash($_GET['status'])) : '';
    
    // Get logs from database with caching
    $cache_key = 'as_email_logger_logs_' . $status_filter;
    $logs = wp_cache_get($cache_key, 'as_free_email_logger');
    if (false === $logs) {
        if (!empty($status_filter)) {
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
            $logs = $wpdb->get_results("SELECT * FROM `" . esc_sql($table_name) . "` WHERE status = '" . esc_sql($status_filter) . "' ORDER BY sent_date DESC LIMIT 100");
        } else {
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
            $logs = $wpdb->get_results("SELECT * FROM `" . esc_sql($table_name) . "` ORDER BY sent_date DESC LIMIT 100");
        }
        
        wp_cache_set($cache_key, $logs, 'as_free_email_logger', 300); // Cache for 5 minutes
    }
    
    // Get status counts
    // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
    $status_counts = $wpdb->get_results("SELECT status, COUNT(*) as count FROM `" . esc_sql($table_name) . "` GROUP BY status");
    $counts = array(
        'all' => 0,
        'sent' => 0,
        'failed' => 0,
        'pending' => 0,
        'resent' => 0
    );
    
    foreach ($status_counts as $row) {
        $counts[$row->status] = $row->count;
        $counts['all'] += $row->count;
    }
    
    // Display admin page
    echo '<div class="wrap">';
    echo '<h1>' . esc_html__('AS Free Email Logger', 'as-free-email-logger') . '</h1>';
    
    // Status filter
    echo '<ul class="subsubsub">';
    $statuses = array(
        'all' => 'all',
        'sent' => 'sent',
        'failed' => 'failed',
        'pending' => 'pending',
        'resent' => 'resent'
    );
    
    $current_status = !empty($status_filter) ? $status_filter : 'all';
    
    $i = 0;
    foreach ($statuses as $status => $value) {
        $count = isset($counts[$status]) ? $counts[$status] : 0;
        $class = ($value == $current_status) ? 'current' : '';
        $url = ($value == 'all') ? admin_url('admin.php?page=as-email-logger') : admin_url('admin.php?page=as-email-logger&status=' . $value);
        $label = as_email_logger_get_filter_status_label($status);
        
        echo '<li class="' . esc_attr($value) . '"><a href="' . esc_url($url) . '" class="' . esc_attr($class) . '">' . esc_html($label) . ' <span class="count">(' . esc_html($count) . ')</span></a>';
        if ($i < count($statuses) - 1) {
            echo ' |';
        }
        echo '</li>';
        $i++;
    }
    echo '</ul>';
    
    echo '<div class="tablenav top">';
    echo '<a href="' . esc_url(wp_nonce_url(admin_url('admin.php?page=as-email-logger&action=delete_all'), 'delete_all_logs')) . '" class="button" onclick="return confirm(\'' . esc_js(__('Are you sure you want to delete all email logs?', 'as-free-email-logger')) . '\')">' . esc_html__('Delete All Logs', 'as-free-email-logger') . '</a>';
    echo '</div>';
    
    if (count($logs) > 0) {
        echo '<table class="wp-list-table widefat fixed striped">';
        echo '<thead>';
        echo '<tr>';
        echo '<th>' . esc_html__('To', 'as-free-email-logger') . '</th>';
        echo '<th>' . esc_html__('Subject', 'as-free-email-logger') . '</th>';
        echo '<th>' . esc_html__('Date', 'as-free-email-logger') . '</th>';
        echo '<th>' . esc_html__('Type', 'as-free-email-logger') . '</th>';
        echo '<th>' . esc_html__('Status', 'as-free-email-logger') . '</th>';
        echo '<th>' . esc_html__('Actions', 'as-free-email-logger') . '</th>';
        echo '</tr>';
        echo '</thead>';
        echo '<tbody>';
        
        foreach ($logs as $log) {
            $type = $log->is_html ? esc_html__('HTML', 'as-free-email-logger') : esc_html__('Plain Text', 'as-free-email-logger');
            $status = as_email_logger_get_status_label($log->status);
            
            echo '<tr>';
            echo '<td>' . esc_html($log->to_email) . '</td>';
            echo '<td>' . esc_html($log->subject) . '</td>';
            echo '<td>' . esc_html($log->sent_date) . '</td>';
            echo '<td>' . esc_html($type) . '</td>';
            echo '<td>' . esc_html($status) . '</td>';
            echo '<td>';
            echo '<a href="#" class="as-email-logger-view" data-id="' . esc_attr($log->id) . '">' . esc_html__('View', 'as-free-email-logger') . '</a> | ';
            echo '<a href="' . esc_url(wp_nonce_url(admin_url('admin.php?page=as-email-logger&action=resend&id=' . $log->id . '&status=' . $current_status), 'resend_email_' . $log->id)) . '" onclick="return confirm(\'' . esc_js(__('Are you sure you want to resend this email?', 'as-free-email-logger')) . '\')">' . esc_html__('Resend', 'as-free-email-logger') . '</a> | ';
            echo '<a href="' . esc_url(wp_nonce_url(admin_url('admin.php?page=as-email-logger&action=delete&id=' . $log->id . '&status=' . $current_status), 'delete_email_' . $log->id)) . '" onclick="return confirm(\'' . esc_js(__('Are you sure you want to delete this email log?', 'as-free-email-logger')) . '\')">' . esc_html__('Delete', 'as-free-email-logger') . '</a>';
            echo '</td>';
            echo '</tr>';
        }
        
        echo '</tbody>';
        echo '</table>';
        
        // Modal for viewing email details
        echo '<div id="as-email-logger-modal" style="display:none;">
            <div id="as-email-logger-modal-content">
                <span class="as-email-logger-close">&times;</span>
                <div id="as-email-logger-modal-body"></div>
            </div>
        </div>';
    } else {
        echo '<p>' . esc_html__('No emails have been logged yet.', 'as-free-email-logger') . '</p>';
    }
    
    echo '</div>';
}

/**
 * Enqueue admin scripts and styles
 */
function as_email_logger_admin_scripts($hook) {
    if ($hook !== 'toplevel_page_as-email-logger') {
        return;
    }
    
    wp_enqueue_script('as-email-logger-admin', AS_EMAIL_LOGGER_PLUGIN_URL . 'admin.js', array('jquery'), AS_EMAIL_LOGGER_VERSION, true);
    wp_enqueue_style('as-email-logger-admin', AS_EMAIL_LOGGER_PLUGIN_URL . 'admin.css', array(), AS_EMAIL_LOGGER_VERSION);
}
add_action('admin_enqueue_scripts', 'as_email_logger_admin_scripts');

/**
 * Handle AJAX request to get email details
 */
function as_email_logger_get_email_details() {
    // Verify nonce
    check_ajax_referer('as_email_logger_nonce', 'nonce');
    
    // Check if ID is set and is numeric
    if (!isset($_POST['id']) || !is_numeric($_POST['id'])) {
        wp_die(esc_html__('Invalid request.', 'as-free-email-logger'));
    }
    
    global $wpdb;
    $table_name = $wpdb->prefix . 'email_logger';
    
    // Get email with caching
    $cache_key = 'as_email_logger_email_' . intval($_POST['id']);
    $email = wp_cache_get($cache_key, 'as_free_email_logger');
    if (false === $email) {
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
        $email = $wpdb->get_row("SELECT * FROM `" . esc_sql($table_name) . "` WHERE id = " . intval($_POST['id']));
        wp_cache_set($cache_key, $email, 'as_free_email_logger', 3600); // Cache for 1 hour
    }
    
    if ($email) {
        echo '<h2>' . esc_html__('Email Details', 'as-free-email-logger') . '</h2>';
        echo '<p><strong>' . esc_html__('To:', 'as-free-email-logger') . '</strong> ' . esc_html($email->to_email) . '</p>';
        echo '<p><strong>' . esc_html__('Subject:', 'as-free-email-logger') . '</strong> ' . esc_html($email->subject) . '</p>';
        echo '<p><strong>' . esc_html__('Date:', 'as-free-email-logger') . '</strong> ' . esc_html($email->sent_date) . '</p>';
        echo '<p><strong>' . esc_html__('Status:', 'as-free-email-logger') . '</strong> ' . esc_html(as_email_logger_get_status_label($email->status)) . '</p>';
        
        if (!empty($email->error_message)) {
            echo '<p><strong>' . esc_html__('Error Message:', 'as-free-email-logger') . '</strong> ' . esc_html($email->error_message) . '</p>';
        }
        
        // Clean headers - remove technical details
        if (!empty($email->headers)) {
            $clean_headers = array();
            $headers = explode("\n", $email->headers);
            
            foreach ($headers as $header) {
                // Skip content-type headers to hide technical info
                if (stripos($header, 'content-type:') === false) {
                    $clean_headers[] = $header;
                }
            }
            
            if (!empty($clean_headers)) {
                echo '<p><strong>' . esc_html__('Headers:', 'as-free-email-logger') . '</strong><br><pre>' . esc_html(implode("\n", $clean_headers)) . '</pre></p>';
            }
        }
        
        // Display message content
        echo '<p><strong>' . esc_html__('Message:', 'as-free-email-logger') . '</strong><br>';
        
        if ($email->is_html) {
            echo '<iframe id="as-email-message-preview" style="width:100%;height:400px;border:1px solid #ccc;"></iframe>';
            echo '<textarea id="as-email-message-content" style="display:none;">' . esc_textarea($email->message) . '</textarea>';
            echo '<script>
                document.addEventListener("DOMContentLoaded", function() {
                    var iframe = document.getElementById("as-email-message-preview");
                    var doc = iframe.contentDocument || iframe.contentWindow.document;
                    doc.open();
                    doc.write(document.getElementById("as-email-message-content").value);
                    doc.close();
                });
                // Fallback for cases where DOMContentLoaded doesn\'t fire
                setTimeout(function() {
                    var iframe = document.getElementById("as-email-message-preview");
                    if (iframe && !iframe.contentDocument.body.hasChildNodes()) {
                        var doc = iframe.contentDocument || iframe.contentWindow.document;
                        doc.open();
                        doc.write(document.getElementById("as-email-message-content").value);
                        doc.close();
                    }
                }, 100);
            </script>';
        } else {
            echo '<pre>' . esc_html($email->message) . '</pre>';
        }
        
        echo '</p>';
        
        if (!empty($email->attachments)) {
            echo '<p><strong>' . esc_html__('Attachments:', 'as-free-email-logger') . '</strong> ' . esc_html($email->attachments) . '</p>';
        }
    }
    
    wp_die();
}
add_action('wp_ajax_as_email_logger_get_email_details', 'as_email_logger_get_email_details');

/**
 * Enqueue nonce for AJAX requests
 */
function as_email_logger_enqueue_ajax_nonce() {
    $hook = get_current_screen()->id;
    if ($hook === 'toplevel_page_as-email-logger') {
        wp_localize_script('as-email-logger-admin', 'as_email_logger_ajax', array(
            'nonce' => wp_create_nonce('as_email_logger_nonce')
        ));
    }
}
add_action('admin_enqueue_scripts', 'as_email_logger_enqueue_ajax_nonce');

/**
 * Clear cache when a new email is logged
 */
function as_email_logger_clear_cache() {
    wp_cache_delete('as_email_logger_logs', 'as_free_email_logger');
    
    // Clear status-specific caches
    $statuses = array('all', 'sent', 'failed', 'pending', 'resent');
    foreach ($statuses as $status) {
        wp_cache_delete('as_email_logger_logs_' . $status, 'as_free_email_logger');
    }
}
add_action('as_email_logger_email_saved', 'as_email_logger_clear_cache');

/**
 * Plugin deactivation hook
 */
function as_email_logger_deactivate() {
    // Clear all caches
    wp_cache_delete('as_email_logger_logs', 'as_free_email_logger');
    
    // Clear status-specific caches
    $statuses = array('all', 'sent', 'failed', 'pending', 'resent');
    foreach ($statuses as $status) {
        wp_cache_delete('as_email_logger_logs_' . $status, 'as_free_email_logger');
    }
    
    // Nothing else to do here for now
}
register_deactivation_hook(__FILE__, 'as_email_logger_deactivate');