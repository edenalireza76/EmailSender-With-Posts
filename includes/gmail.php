<?php
if ( ! defined('ABSPATH') ) exit;

/**
 * ایجاد URL برای اتصال به Google OAuth
 */
function cesv3_gmail_get_auth_url(){
    $client_id = get_option('cesv3_gmail_client_id', '');
    $redirect = get_option('cesv3_gmail_redirect', admin_url('admin-post.php?action=cesv3_gmail_callback'));

    if ( empty($client_id) ) return '';

    $params = array(
        'client_id'      => $client_id,
        'redirect_uri'   => $redirect,
        'response_type'  => 'code',
        'scope'          => 'https://www.googleapis.com/auth/gmail.send https://www.googleapis.com/auth/userinfo.email openid',
        'access_type'    => 'offline',
        'prompt'         => 'consent'
    );

    return 'https://accounts.google.com/o/oauth2/v2/auth?' . http_build_query($params);
}

/**
 * رفرش توکن
 */
function cesv3_gmail_refresh_token(){

    $tokens = get_option('cesv3_gmail_tokens', array());
    if ( empty($tokens['refresh_token']) ) return false;

    $client_id     = get_option('cesv3_gmail_client_id');
    $client_secret = get_option('cesv3_gmail_client_secret');

    $resp = wp_remote_post('https://oauth2.googleapis.com/token', array(
        'body' => array(
            'client_id'     => $client_id,
            'client_secret' => $client_secret,
            'refresh_token' => $tokens['refresh_token'],
            'grant_type'    => 'refresh_token',
        ),
        'timeout' => 20
    ));

    if ( is_wp_error($resp) ) return false;

    $body = json_decode(wp_remote_retrieve_body($resp), true);

    if ( isset($body['error']) ) return false;

    // ذخیره توکن جدید
    $tokens['access_token'] = $body['access_token'];
    $tokens['expires_at']   = time() + intval($body['expires_in']);

    update_option('cesv3_gmail_tokens', $tokens);

    return $tokens;
}

/**
 * گرفتن access token معتبر
 */
function cesv3_gmail_get_access_token(){

    $tokens = get_option('cesv3_gmail_tokens', array());
    if ( empty($tokens) ) return false;

    // اگر access token نزدیک به انقضاست
    if ( isset($tokens['expires_at']) && time() > $tokens['expires_at'] - 60 ) {
        $ref = cesv3_gmail_refresh_token();
        if ( $ref ) return $ref['access_token'];
        return false;
    }

    return $tokens['access_token'];
}

/**
 * Callback برگشتی گوگل پس از اتصال
 */
add_action('admin_post_cesv3_gmail_callback', 'cesv3_handle_gmail_callback');
function cesv3_handle_gmail_callback(){

    if ( ! isset($_GET['code']) ) {
        wp_die('No code received from Google (OAuth).');
    }

    $code = sanitize_text_field($_GET['code']);

    $client_id     = get_option('cesv3_gmail_client_id');
    $client_secret = get_option('cesv3_gmail_client_secret');
    $redirect      = get_option('cesv3_gmail_redirect', admin_url('admin-post.php?action=cesv3_gmail_callback'));

    if ( empty($client_id) || empty($client_secret) ) {
        wp_die('Client ID/Secret not configured');
    }

    $resp = wp_remote_post('https://oauth2.googleapis.com/token', array(
        'body' => array(
            'code'          => $code,
            'client_id'     => $client_id,
            'client_secret' => $client_secret,
            'redirect_uri'  => $redirect,
            'grant_type'    => 'authorization_code'
        ),
        'timeout' => 20
    ));

    if ( is_wp_error($resp) ) {
        wp_die('Request error: ' . $resp->get_error_message());
    }

    $body = json_decode(wp_remote_retrieve_body($resp), true);

    if ( isset($body['error']) ) {
        wp_die('OAuth error: ' . esc_html($body['error_description'] ?? $body['error']));
    }

    // ساخت آرایه توکن
    $tokens = array(
        'access_token' => $body['access_token'],
        'expires_at'   => time() + intval($body['expires_in']),
    );

    if ( isset($body['refresh_token']) ) {
        $tokens['refresh_token'] = $body['refresh_token'];
    }

    update_option('cesv3_gmail_tokens', $tokens);

    wp_redirect(admin_url('admin.php?page=cesv3-settings&tab=gmail&connected=1'));
    exit;
}

/**
 * قطع اتصال جیمیل
 */
add_action('admin_post_cesv3_gmail_disconnect', function(){
    if ( ! current_user_can('manage_options') ) wp_die('no');
    delete_option('cesv3_gmail_tokens');
    wp_redirect(admin_url('admin.php?page=cesv3-settings&tab=gmail'));
    exit;
});
