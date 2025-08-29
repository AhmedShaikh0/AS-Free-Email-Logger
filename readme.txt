=== AS Free Email Logger ===
Contributors: ahmedshaikh0
Tags: email, log, debug
Requires at least: 5.0
Tested up to: 6.8
Stable tag: 1.0.0
License: GPLv2 or later
License URI: http://www.gnu.org/licenses/gpl-2.0.html

Logs all emails sent from WordPress for debugging and monitoring purposes.

== Description =

AS Free Email Logger is a simple plugin that captures and stores all emails sent from your WordPress site. This is useful for debugging email issues, monitoring outgoing emails, and ensuring your site's email functionality is working correctly.

Features:
* Logs all emails sent through WordPress's wp_mail() function
* Stores email recipients, subject, message content, headers, and attachments
* Provides an easy-to-use interface in the WordPress admin to view logged emails
* Allows deletion of all logs when no longer needed

== Installation ==

1. Upload the plugin files to the `/wp-content/plugins/as-free-email-logger` directory, or install the plugin through the WordPress plugins screen directly.
2. Activate the plugin through the 'Plugins' screen in WordPress
3. View the email logs by going to AS Email Logger in the WordPress admin menu

== Frequently Asked Questions ==

= Does this plugin store sensitive information? =

The plugin stores the content of all emails sent from your site, which may include sensitive information. It's recommended to delete logs regularly and only use this plugin for debugging purposes.

= How long are emails stored? =

Emails are stored indefinitely until manually deleted through the admin interface.

== Changelog ==

= 1.0.0 =
* Initial release