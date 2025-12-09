Custom Email Sender Pro v3
- Gmail API (OAuth) active by default.
- Install and activate plugin.
- Go to Admin > Email Sender to set From name/email, enter Client ID and Secret (from Google Cloud Console).
- In Google Console set Redirect URI to: https://your-site/wp-admin/admin-post.php?action=cesv3_gmail_callback
- Click Connect with Google in Gmail tab, authorize, then use Gutenberg sidebar or Classic meta box to send current post to recipients.
- Logs are stored in DB table wp_ces_email_logs (prefix depends on your WP installation). You can download CSV from settings.
