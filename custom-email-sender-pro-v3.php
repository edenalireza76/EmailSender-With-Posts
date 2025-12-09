<?php
/*
Plugin Name: Custom Email Sender Pro v3
Description: ارسال پست‌ها از طریق Gmail API (پیش‌فرض) با سایدبار گوتنبرگ، متاباکس کلاسیک، تنظیمات و لاگ در دیتابیس.
Version: 3.0
Author: Ravino Team
Text Domain: custom-email-sender-pro-v3
*/

if ( ! defined( 'ABSPATH' ) ) exit;

define( 'CESV3_DIR', plugin_dir_path( __FILE__ ) );
define( 'CESV3_URL', plugin_dir_url( __FILE__ ) );
define( 'CESV3_DB_VERSION', '1.0' );

require_once CESV3_DIR . 'admin/settings-page.php';
require_once CESV3_DIR . 'admin/meta-box.php';
require_once CESV3_DIR . 'includes/gmail.php';
require_once CESV3_DIR . 'includes/mailer.php';
require_once CESV3_DIR . 'includes/logger.php';
require_once CESV3_DIR . 'includes/template.php';
require_once CESV3_DIR . 'includes/ajax-handlers.php';

// Activation: create logs table and default options
register_activation_hook( __FILE__, function() {
    global $wpdb;
    $table = $wpdb->prefix . 'ces_email_logs';
    $charset_collate = $wpdb->get_charset_collate();
    $sql = "CREATE TABLE IF NOT EXISTS {$table} (
        id BIGINT(20) NOT NULL AUTO_INCREMENT,
        time DATETIME NOT NULL,
        post_id BIGINT(20) DEFAULT 0,
        post_title TEXT,
        recipients TEXT,
        sent TEXT,
        failed TEXT,
        result VARCHAR(50),
        PRIMARY KEY  (id)
    ) {$charset_collate};";
    require_once( ABSPATH . 'wp-admin/includes/upgrade.php' );
    dbDelta( $sql );
    add_option( 'cesv3_db_version', CESV3_DB_VERSION );
    if ( false === get_option('cesv3_template') ) {
        add_option('cesv3_template', file_get_contents(CESV3_DIR.'templates/default-template.html'));
    }
    if ( false === get_option('cesv3_from_name') ) add_option('cesv3_from_name', get_bloginfo('name'));
    if ( false === get_option('cesv3_from_email') ) add_option('cesv3_from_email', get_bloginfo('admin_email'));
} );

// Enqueue Gutenberg sidebar assets
add_action('enqueue_block_editor_assets', function(){
    wp_enqueue_script('cesv3-block', CESV3_URL . 'assets/js/block-sidebar.js', array('wp-plugins','wp-edit-post','wp-element','wp-components','wp-data','wp-i18n'), '3.0', true);
    wp_localize_script('cesv3-block','cesv3_meta_obj', array('ajax_url'=>admin_url('admin-ajax.php'),'nonce'=>wp_create_nonce('cesv3_meta_nonce')));
    wp_enqueue_style('cesv3-admin-css', CESV3_URL . 'assets/css/admin.css', array(), '3.0');
});
