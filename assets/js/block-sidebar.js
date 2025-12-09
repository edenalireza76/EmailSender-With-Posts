( function( wp ) {
    const { registerPlugin } = wp.plugins;
    const { PluginDocumentSettingPanel } = wp.editPost;
    const { TextControl, Button } = wp.components;
    const { withSelect } = wp.data;
    const { useState } = wp.element;
    const { __ } = wp.i18n;
    const Sidebar = ( props ) => {
        const postId = wp.data.select('core/editor').getCurrentPostId();
        const [ emails, setEmails ] = useState('');
        const [ status, setStatus ] = useState('');
        const send = () => {
            if ( ! emails.trim() ) { setStatus('لطفاً ایمیل وارد کنید'); return; }
            setStatus('در حال ارسال...');
            const fd = new FormData();
            fd.append('action','cesv3_send_post');
            fd.append('post_id', postId);
            fd.append('emails', emails);
            fd.append('nonce', cesv3_meta_obj.nonce);
            fetch(cesv3_meta_obj.ajax_url, { method:'POST', credentials:'same-origin', body:fd })
            .then(r=>r.json()).then(data=>{
                if ( data.success ) setStatus(data.data.message + (data.data.sent ? (' — ارسال شد: '+data.data.sent.join(', ')) : ''));
                else setStatus('خطا: '+(data.data && data.data.message ? data.data.message : data.message));
            }).catch(e=>setStatus('خطا در ارتباط'));
        };
        return wp.element.createElement( PluginDocumentSettingPanel, { name: 'cesv3-sidebar', title: __('ارسال پست با ایمیل'), className: 'cesv3-sidebar' }, wp.element.createElement( 'p', null, wp.element.createElement('strong', null, __('گیرندگان (با کاما جدا کنید)')) ), wp.element.createElement( TextControl, { value: emails, onChange: setEmails, placeholder: 'user1@example.com, user2@example.com' } ), wp.element.createElement( Button, { isPrimary:true, onClick: send }, __('ارسال با Gmail') ), wp.element.createElement( 'div', { style:{marginTop:8} }, status ) ); };
    const SidebarWithSelect = withSelect( ( select ) => { return {}; } )( Sidebar );
    registerPlugin( 'cesv3-sidebar-plugin', { render: SidebarWithSelect } );
} )( window.wp );