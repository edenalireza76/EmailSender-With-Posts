<?php
if ( ! defined('ABSPATH') ) exit;

function cesv3_send_post_via_gmail($post_id, $recipients = array()){
    $access = cesv3_gmail_get_access_token();
    if ( ! $access ) return array('success'=>false,'message'=>'No Gmail access token. Connect Gmail in settings.','sent'=>array(),'failed'=>$recipients);

    $post = get_post($post_id);
    if ( ! $post ) return array('success'=>false,'message'=>'Post not found','sent'=>array(),'failed'=>$recipients);

    $from_name = get_option('cesv3_from_name', get_bloginfo('name'));
    $from_email = get_option('cesv3_from_email', get_bloginfo('admin_email'));
    $title = get_the_title($post);
    $excerpt = get_post_meta($post_id,'_cesv3_custom_excerpt',true);
    if ( empty($excerpt) ) $excerpt = wp_trim_words(wp_strip_all_tags($post->post_content),30);
    $url = get_permalink($post);
    $content = apply_filters('the_content', $post->post_content);
    $template = get_option('cesv3_template', file_get_contents(CESV3_DIR.'templates/default-template.html'));
    $message_html = cesv3_render_template($template, array('title'=>$title,'excerpt'=>$excerpt,'url'=>$url,'content'=>$content));
    $subject = sprintf('%s - %s', get_bloginfo('name'), $title);

    $sent = array(); $failed = array();

    foreach($recipients as $to){
        $to = sanitize_email($to);
        if ( ! is_email($to) ) { $failed[] = $to; continue; }

        $raw = "From: {$from_name} <{$from_email}>
";
        $raw .= "To: {$to}
";
        $raw .= "Subject: {$subject}
";
        $raw .= "MIME-Version: 1.0
";
        $raw .= "Content-Type: text/html; charset=UTF-8

";
        $raw .= $message_html;

        $b64 = rtrim(strtr(base64_encode($raw), '+/', '-_'), '=');

        $resp = wp_remote_post('https://gmail.googleapis.com/gmail/v1/users/me/messages/send', array(
            'headers'=>array('Authorization'=>'Bearer '.$access,'Content-Type'=>'application/json'),
            'body'=>json_encode(array('raw'=>$b64)),
            'timeout'=>20,
        ));

        if ( is_wp_error($resp) ) { $failed[] = $to; cesv3_log_to_db($post_id,$title,array($to),array(),'error: '.$resp->get_error_message()); continue; }
        $code = wp_remote_retrieve_response_code($resp);
        $body = json_decode(wp_remote_retrieve_body($resp), true);
        if ( $code >=200 && $code <300 ) { $sent[] = $to; cesv3_log_to_db($post_id,$title,array($to),array($to),array()); }
        else { $failed[] = $to; cesv3_log_to_db($post_id,$title,array($to),array(),array($body['error']['message'] ?? wp_remote_retrieve_body($resp))); }
    }

    if ( get_option('cesv3_admin_notify','no') === 'yes' ){
        $admin = get_option('cesv3_admin_email', get_bloginfo('admin_email'));
        if ( is_email($admin) ){
            $admin_sub = "[اطلاع] ایمیل پست ارسال شد: ".$title;
            $admin_body = "پست: {$title}
ارسال شده: ".implode(',',$sent)."
ناموفق: ".implode(',',$failed)."
لینک: {$url}";
            cesv3_send_raw_admin_notify($admin,$admin_sub,$admin_body);
        }
    }

    $result = empty($failed) ? 'all_sent' : ( empty($sent) ? 'all_failed' : 'partial' );
    cesv3_log_to_db($post_id,$title,$recipients,$sent,$failed,$result);

    if ( empty($failed) ) return array('success'=>true,'message'=>'ایمیل با موفقیت ارسال شد.','sent'=>$sent,'failed'=>$failed);
    if ( ! empty($sent) ) return array('success'=>false,'message'=>'برخی ارسال‌ها ناموفق بود.','sent'=>$sent,'failed'=>$failed);
    return array('success'=>false,'message'=>'هیچ ایمیلی ارسال نشد.','sent'=>$sent,'failed'=>$failed);
}

function cesv3_send_raw_admin_notify($admin,$subject,$body){
    $access = cesv3_gmail_get_access_token();
    if ( ! $access ) return false;
    $from_name = get_option('cesv3_from_name', get_bloginfo('name'));
    $from_email = get_option('cesv3_from_email', get_bloginfo('admin_email'));
    $raw = "From: {$from_name} <{$from_email}>
To: {$admin}
Subject: {$subject}
MIME-Version: 1.0
Content-Type: text/html; charset=UTF-8

".nl2br(esc_html($body));
    $b64 = rtrim(strtr(base64_encode($raw), '+/', '-_'), '=');
    wp_remote_post('https://gmail.googleapis.com/gmail/v1/users/me/messages/send', array('headers'=>array('Authorization'=>'Bearer '.$access,'Content-Type'=>'application/json'),'body'=>json_encode(array('raw'=>$b64)),'timeout'=>15));
}

function cesv3_log_to_db($post_id,$post_title,$recipients=array(),$sent=array(),$failed=array(),$result='') {
    global $wpdb;
    $table = $wpdb->prefix . 'ces_email_logs';
    $wpdb->insert($table, array(
        'time' => current_time('mysql'),
        'post_id' => intval($post_id),
        'post_title' => $post_title,
        'recipients' => is_array($recipients) ? implode(';',$recipients) : $recipients,
        'sent' => is_array($sent) ? implode(';',$sent) : $sent,
        'failed' => is_array($failed) ? implode(';',$failed) : $failed,
        'result' => $result,
    ));
}

function cesv3_send_simple($to,$subject,$body){
    $access = cesv3_gmail_get_access_token();
    if ( ! $access ) return false;
    $from_name = get_option('cesv3_from_name', get_bloginfo('name'));
    $from_email = get_option('cesv3_from_email', get_bloginfo('admin_email'));
    $raw = "From: {$from_name} <{$from_email}\r\nTo: {$to}\r\nSubject: {$subject}\r\nMIME-Version: 1.0\r\nContent-Type: text/html; charset=UTF-8\r\n\r\n".$body;
    $b64 = rtrim(strtr(base64_encode($raw), '+/', '-_'), '=');
    $resp = wp_remote_post('https://gmail.googleapis.com/gmail/v1/users/me/messages/send', array('headers'=>array('Authorization'=>'Bearer '.$access,'Content-Type'=>'application/json'),'body'=>json_encode(array('raw'=>$b64)),'timeout'=>20));
    if ( is_wp_error($resp) ) return false;
    $code = wp_remote_retrieve_response_code($resp);
    return ($code>=200 && $code<300);
}
