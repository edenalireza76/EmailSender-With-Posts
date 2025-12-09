<?php
if ( ! defined('ABSPATH') ) exit;

add_action('admin_enqueue_scripts', function($hook){
    if ( in_array($hook, array('post.php','post-new.php'), true) ) {
        wp_enqueue_script('cesv3-metabox-js', plugin_dir_url(__FILE__).'../assets/js/metabox.js', array('jquery'), '3.0', true);
        wp_localize_script('cesv3-metabox-js','cesv3_meta_obj', array('ajax_url'=>admin_url('admin-ajax.php'),'nonce'=>wp_create_nonce('cesv3_meta_nonce')));
        wp_enqueue_style('cesv3-admin-css', plugin_dir_url(__FILE__).'../assets/css/admin.css', array(), '3.0');
    }
});

add_action('add_meta_boxes', function(){
    $pts = apply_filters('cesv3_post_types', array('post'));
    foreach($pts as $pt) add_meta_box('cesv3_box','ارسال پست با ایمیل','cesv3_box_render',$pt,'side','high');
});

function cesv3_box_render($post){
    if ( ! current_user_can('edit_post',$post->ID) ) { echo '<p>عدم دسترسی</p>'; return; }
    $excerpt = get_post_meta($post->ID,'_cesv3_custom_excerpt',true);
    if ( empty($excerpt) ) $excerpt = wp_trim_words(wp_strip_all_tags($post->post_content),30);
    ?>
    <div class="cesv3-box">
        <p><strong>خلاصه</strong></p>
        <div class="cesv3-excerpt"><?php echo esc_html($excerpt);?></div>
        <p><a href="<?php echo esc_url(get_permalink($post->ID)); ?>" target="_blank" class="button">مشاهده در سایت</a></p>
        <p><strong>گیرندگان (با کاما جدا کنید)</strong></p>
        <textarea id="cesv3_emails" style="width:100%;height:80px;"></textarea>
        <p><button id="cesv3_send_btn" class="button button-primary">ارسال با Gmail</button></p>
        <div id="cesv3_meta_status" aria-live="polite"></div>
    </div>
    <?php
}

add_action('wp_ajax_cesv3_send_post', function(){
    if ( empty($_POST['nonce']) || ! wp_verify_nonce(sanitize_text_field($_POST['nonce']),'cesv3_meta_nonce') ) wp_send_json_error(array('message'=>'nonce fail'),400);
    $post_id = isset($_POST['post_id']) ? intval($_POST['post_id']) : 0;
    $emails = isset($_POST['emails']) ? sanitize_text_field($_POST['emails']) : '';
    if ( ! $post_id || ! current_user_can('edit_post',$post_id) ) wp_send_json_error(array('message'=>'invalid post'),403);
    if ( empty($emails) ) wp_send_json_error(array('message'=>'no emails'),422);
    $list = array_filter(array_map('trim',explode(',',$emails)));
    $valid = array();
    foreach($list as $e) if ( is_email($e) ) $valid[] = $e;
    if ( empty($valid) ) wp_send_json_error(array('message'=>'no valid emails'),422);

    $res = cesv3_send_post_via_gmail($post_id,$valid);
    if ( $res['success'] ) wp_send_json_success(array('message'=>$res['message'],'sent'=>$res['sent'],'failed'=>$res['failed']));
    else wp_send_json_error(array('message'=>$res['message'],'sent'=>$res['sent'],'failed'=>$res['failed']),500);
});
