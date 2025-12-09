<?php
if ( ! defined('ABSPATH') ) exit;

add_action('admin_menu', function(){
    add_menu_page('Email Sender','Email Sender','manage_options','cesv3-settings','cesv3_render_settings','dashicons-email-alt',59);
});

add_action('admin_enqueue_scripts', function($hook){
    if ( strpos($hook,'cesv3-settings') !== false ) {
        wp_enqueue_style('cesv3-admin-css', plugin_dir_url(__FILE__).'../assets/css/admin.css', array(), '3.0');
        wp_enqueue_script('cesv3-admin-js', plugin_dir_url(__FILE__).'../assets/js/admin.js', array('jquery','wp-color-picker'), '3.0', true);
        wp_enqueue_style('wp-color-picker');
        wp_localize_script('cesv3-admin-js','cesv3_obj', array('ajax_url'=>admin_url('admin-ajax.php'),'nonce'=>wp_create_nonce('cesv3_admin_nonce')));
    }
});

function cesv3_render_settings(){
    if ( ! current_user_can('manage_options') ) return;
    if ( isset($_POST['cesv3_save_general']) && check_admin_referer('cesv3_save_general','cesv3_nonce') ) {
        update_option('cesv3_from_name', sanitize_text_field($_POST['cesv3_from_name']));
        update_option('cesv3_from_email', sanitize_email($_POST['cesv3_from_email']));
        update_option('cesv3_admin_notify', isset($_POST['cesv3_admin_notify']) ? 'yes' : 'no');
        update_option('cesv3_admin_email', sanitize_email($_POST['cesv3_admin_email']));
        echo '<div class="updated"><p>تنظیمات عمومی ذخیره شد.</p></div>';
    }
    if ( isset($_POST['cesv3_save_template']) && check_admin_referer('cesv3_save_template','cesv3_nonce') ) {
        update_option('cesv3_template', wp_kses_post($_POST['cesv3_template']));
        echo '<div class="updated"><p>قالب ذخیره شد.</p></div>';
    }
    if ( isset($_POST['cesv3_save_gmail']) && check_admin_referer('cesv3_save_gmail','cesv3_nonce') ) {
        update_option('cesv3_gmail_client_id', sanitize_text_field($_POST['cesv3_gmail_client_id']));
        update_option('cesv3_gmail_client_secret', sanitize_text_field($_POST['cesv3_gmail_client_secret']));
        update_option('cesv3_gmail_redirect', esc_url_raw($_POST['cesv3_gmail_redirect']));
       echo '<div class="updated"><p>تنظیمات Gmail ذخیره شد.</p></div>';

    }

    $from_name = get_option('cesv3_from_name', get_bloginfo('name'));
    $from_email = get_option('cesv3_from_email', get_bloginfo('admin_email'));
    $template = get_option('cesv3_template', file_get_contents(CESV3_DIR.'templates/default-template.html'));
    $client_id = get_option('cesv3_gmail_client_id','');
    $tokens = get_option('cesv3_gmail_tokens', array());
    $connected = !empty($tokens) && !empty($tokens['access_token']);
    ?>
    <div class="wrap cesv3-wrap">
        <h1>Custom Email Sender — تنظیمات</h1>
        <h2 class="nav-tab-wrapper">
            <a class="nav-tab nav-tab-active" href="#general">عمومی</a>
            <a class="nav-tab" href="#template">قالب ایمیل</a>
            <a class="nav-tab" href="#gmail">Gmail API</a>
            <a class="nav-tab" href="#logs">لاگ‌ها</a>
        </h2>
        <div id="tab-general" class="ces-tab">
            <form method="post">
                <?php wp_nonce_field('cesv3_save_general','cesv3_nonce'); ?>
                <table class="form-table">
                    <tr><th>From name</th><td><input type="text" name="cesv3_from_name" value="<?php echo esc_attr($from_name);?>" class="regular-text" /></td></tr>
                    <tr><th>From email</th><td><input type="email" name="cesv3_from_email" value="<?php echo esc_attr($from_email);?>" class="regular-text" /></td></tr>
                    <tr><th>اطلاع به مدیر</th><td><label><input type="checkbox" name="cesv3_admin_notify" <?php checked(get_option('cesv3_admin_notify','no'),'yes');?> /> ارسال ایمیل اطلاع به مدیر</label><br><input type="email" name="cesv3_admin_email" value="<?php echo esc_attr(get_option('cesv3_admin_email', get_bloginfo('admin_email')));?>" class="regular-text" /></td></tr>
                </table>
                <p><button class="button button-primary" type="submit" name="cesv3_save_general">ذخیره تنظیمات</button></p>
                <p><button class="button" id="cesv3_send_test">ارسال ایمیل تست</button> <small id="cesv3_test_status"></small></p>
            </form>
        </div>
        <div id="tab-template" class="ces-tab" style="display:none;">
            <form method="post">
                <?php wp_nonce_field('cesv3_save_template','cesv3_nonce'); ?>
                <p><strong>Template HTML</strong></p>
                <textarea name="cesv3_template" style="width:100%;height:320px;font-family:monospace;"><?php echo esc_textarea($template);?></textarea>
                <p><button class="button button-primary" type="submit" name="cesv3_save_template">ذخیره قالب</button></p>
                <p>تگ‌های قابل استفاده: <code>{{title}}</code> <code>{{excerpt}}</code> <code>{{url}}</code> <code>{{content}}</code></p>
            </form>
            <h3>پیش‌نمایش</h3>
            <div style="border:1px solid #ddd;padding:10px;background:#fff;">
                <?php $sample = array('title'=>'نمونه عنوان','excerpt'=>'نمونه خلاصه','url'=>home_url('/'),'content'=>'<p>متن نمونه</p>'); echo cesv3_render_template($template,$sample); ?>
            </div>
        </div>
        <div id="tab-gmail" class="ces-tab" style="display:none;">
            <h3>Gmail API</h3>
            <form method="post">
                <?php wp_nonce_field('cesv3_save_gmail','cesv3_nonce'); ?>
                <table class="form-table">
                    <tr><th>Client ID</th><td><input type="text" name="cesv3_gmail_client_id" value="<?php echo esc_attr($client_id);?>" class="regular-text" /></td></tr>
                    <tr><th>Client Secret</th><td><input type="text" name="cesv3_gmail_client_secret" value="<?php echo esc_attr(get_option('cesv3_gmail_client_secret',''));?>" class="regular-text" /></td></tr>
                    <tr><th>Redirect URI</th><td><input type="text" name="cesv3_gmail_redirect" value="<?php echo esc_attr(get_option('cesv3_gmail_redirect', admin_url('admin-post.php?action=cesv3_gmail_callback')));?>" class="regular-text" /></td></tr>
                </table>
                <p><button class="button button-primary" type="submit" name="cesv3_save_gmail">ذخیره</button></p>
            </form>
            <p>
                <?php if ( $connected ) { echo '<strong style="color:green;">Connected ✅</strong> <a class="button" href="'.esc_url(admin_url('admin-post.php?action=cesv3_gmail_disconnect')).'">Disconnect</a>'; } else { $auth = cesv3_gmail_get_auth_url(); if ( $auth ) echo '<a class="button button-primary" href="'.esc_url($auth).'">Connect with Google</a>'; else echo 'لطفاً Client ID/Secret را ذخیره کنید.'; } ?>
            </p>
        </div>
        <div id="tab-logs" class="ces-tab" style="display:none;">
            <h3>لاگ‌ها</h3>
            <p><a class="button" href="<?php echo admin_url('admin-post.php?action=cesv3_export_logs_csv'); ?>">دانلود CSV</a></p>
            <div style="max-height:320px;overflow:auto;background:#fff;border:1px solid #eee;padding:10px;">
                <?php
                global $wpdb;
                $table = $wpdb->prefix . 'ces_email_logs';
                $rows = $wpdb->get_results("SELECT * FROM {$table} ORDER BY id DESC LIMIT 200", ARRAY_A);
                if ( empty($rows) ) echo '<p>لاگی ثبت نشده.</p>';
                else {
                    echo '<table class="widefat"><thead><tr><th>زمان</th><th>پست</th><th>گیرندگان</th><th>نتیجه</th></tr></thead><tbody>';
                    foreach($rows as $r){
                        echo '<tr>';
                        echo '<td>'.esc_html($r['time']).'</td>';
                        echo '<td>'.esc_html($r['post_title']).'</td>';
                        echo '<td>'.esc_html($r['recipients']).'</td>';
                        echo '<td>'.esc_html($r['result']).'</td>';
                        echo '</tr>';
                    }
                    echo '</tbody></table>';
                }
                ?>
            </div>
        </div>
    </div>
    <script>
    (function(){
        const tabs = document.querySelectorAll('.nav-tab');
        const panes = document.querySelectorAll('.ces-tab');
        tabs.forEach((t,i)=> t.addEventListener('click', function(e){ e.preventDefault(); tabs.forEach(x=>x.classList.remove('nav-tab-active')); panes.forEach(p=>p.style.display='none'); t.classList.add('nav-tab-active'); panes[i].style.display='block'; }));
    })();
    </script>
    <?php
}
