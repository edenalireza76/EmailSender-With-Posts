<?php
if ( ! defined('ABSPATH') ) exit;
add_action('admin_post_cesv3_export_logs_csv', function(){
    if ( ! current_user_can('manage_options') ) wp_die('no');
    global $wpdb;
    $table = $wpdb->prefix . 'ces_email_logs';
    $rows = $wpdb->get_results("SELECT * FROM {$table} ORDER BY id DESC", ARRAY_A);
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="ces_email_logs_'.date('Ymd_His').'.csv"');
    $out = fopen('php://output','w');
    fputcsv($out, array('id','time','post_id','post_title','recipients','sent','failed','result'));
    foreach($rows as $r) fputcsv($out, array($r['id'],$r['time'],$r['post_id'],$r['post_title'],$r['recipients'],$r['sent'],$r['failed'],$r['result']));
    fclose($out);
    exit;
});