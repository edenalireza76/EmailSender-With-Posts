jQuery(function($){
    $('#cesv3_send_test').on('click', function(e){
        e.preventDefault();
        $('#cesv3_test_status').text('در حال ارسال...');
        var data = { action: 'cesv3_send_test', nonce: cesv3_obj.nonce };
        $.post(cesv3_obj.ajax_url, data, function(resp){
            if ( resp.success ) $('#cesv3_test_status').text('ایمیل تست ارسال شد.');
            else $('#cesv3_test_status').text('خطا: ' + (resp.data && resp.data.message ? resp.data.message : 'خطا'));
        }).fail(function(){ $('#cesv3_test_status').text('خطا در ارتباط'); });
    });
});