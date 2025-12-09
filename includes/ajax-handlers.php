<?php
if ( ! defined('ABSPATH') ) exit;

// Test send (ajax) - uses cesv3_send_simple defined in mailer if available
add_action('wp_ajax_cesv3_send_test', function(){
    if ( empty($_POST['nonce']) || ! wp_verify_nonce(sanitize_text_field($_POST['nonce']),'cesv3_admin_nonce') ) wp_send_json_error(array('message'=>'nonce fail'),400);
    if ( ! current_user_can('manage_options') ) wp_send_json_error(array('message'=>'no permission'),403);
    $to = get_option('cesv3_from_email', get_bloginfo('admin_email'));
    $subject = '[CES Test] Test email from CES v3';
    $body = 'This is a test email to verify Gmail API connectivity.';
    if ( function_exists('cesv3_send_post_via_gmail') ) {
        $res = cesv3_send_simple($to,$subject,$body);
        if ( $res ) wp_send_json_success(array('message'=>'test sent'));
    }
    wp_send_json_error(array('message'=>'test failed'));
});