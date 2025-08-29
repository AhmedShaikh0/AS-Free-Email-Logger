# AS Free Email Logger

A WordPress plugin that logs all emails sent from your site for debugging and monitoring purposes.

## Description

AS Free Email Logger is a simple yet powerful plugin that captures and stores all emails sent from your WordPress site. This is particularly useful for:

- Debugging email delivery issues
- Monitoring outgoing emails
- Ensuring your site's email functionality is working correctly
- Keeping a record of all emails sent from your site

## Features

- Automatically logs all emails sent through WordPress's `wp_mail()` function
- Stores email recipients, subject, message content, headers, and attachments
- Provides an easy-to-use interface in the WordPress admin to view logged emails
- Allows deletion of all logs when no longer needed
- Clean and intuitive user interface

## Installation

1. Upload the plugin files to the `/wp-content/plugins/as-free-email-logger` directory, or install the plugin through the WordPress plugins screen directly.
2. Activate the plugin through the 'Plugins' screen in WordPress
3. View the email logs by going to Email Logger in the WordPress admin menu

## Frequently Asked Questions

### Does this plugin store sensitive information?

The plugin stores the content of all emails sent from your site, which may include sensitive information. It's recommended to delete logs regularly and only use this plugin for debugging purposes.

### How long are emails stored?

Emails are stored indefinitely until manually deleted through the admin interface.

### Can I export the email logs?

Currently, the plugin doesn't have an export feature, but this may be added in a future version.

## Changelog

### 1.0.0
* Initial release

## Upgrade Notice

### 1.0.0
Initial release of AS Free Email Logger.