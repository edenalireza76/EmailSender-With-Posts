jQuery(function($){
    $('#cesv3_send_btn').on('click', function(e){
        e.preventDefault();
        var emails = $('#cesv3_emails').val();
        var post_id = $('#post_ID').val() || (window.wp && wp.data ? wp.data.select('core/editor').getCurrentPostId() : 0);
        $('#cesv3_meta_status').text('');
        if (!emails || !emails.trim()) { $('#cesv3_meta_status').css('color','red').text('ایمیل وارد کنید'); return; }
        var data = { action:'cesv3_send_post', post_id:post_id, emails:emails, nonce:cesv3_meta_obj.nonce };
        $('#cesv3_send_btn').prop('disabled',true).text('در حال ارسال...');
        $.post(cesv3_meta_obj.ajax_url, data, function(resp){
            if ( resp.success ) {
                $('#cesv3_meta_status').css('color','green').html(resp.data.message + '<br/>ارسال شده: ' + (resp.data.sent ? resp.data.sent.join(', ') : '') );
            } else {
                $('#cesv3_meta_status').css('color','red').text('خطا: ' + (resp.data && resp.data.message ? resp.data.message : resp.data));
            }
        }).fail(function(){ $('#cesv3_meta_status').css('color','red').text('خطا در ارتباط'); })
        .always(function(){ $('#cesv3_send_btn').prop('disabled',false).text('ارسال با Gmail'); });
    });
});