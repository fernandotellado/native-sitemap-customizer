/**
 * Native Sitemap Customizer - Admin Notice Dismissal
 */

jQuery(document).ready(function($) {
    $(document).on('click', '.ayudawp-nsm-promo .notice-dismiss, [data-notice] .notice-dismiss', function(e) {
        var $notice = $(this).closest('.notice');
        var noticeType = $notice.data('notice');
        
        if (noticeType) {
            $.ajax({
                url: ajaxurl,
                type: 'POST',
                data: {
                    action: 'ayudawp_nsm_dismiss_notice',
                    notice_type: noticeType,
                    nonce: nsmAdminNotices.nonce
                }
            });
        }
    });
});
