/**
 * Native Sitemap Customizer - Admin Notice Dismissal
 * 
 * Handles AJAX dismissal of admin notices with proper error handling
 * for compatibility with caching plugins (WP Rocket, SG Optimizer, etc.)
 */

jQuery(document).ready(function($) {
    
    // Check if our localized script object exists
    if (typeof nsmAdminNotices === 'undefined') {
        console.warn('Native Sitemap Customizer: Notice dismissal script not properly initialized');
        return;
    }
    
    // Handle notice dismissal clicks
    $(document).on('click', '.ayudawp-nsm-notice .notice-dismiss, .ayudawp-nsm-promo .notice-dismiss, [data-notice] .notice-dismiss', function(e) {
        var $notice = $(this).closest('.notice');
        var noticeType = $notice.data('notice');
        
        if (!noticeType) {
            return;
        }
        
        // Use the ajaxurl from our localized object for consistency
        var ajaxUrl = nsmAdminNotices.ajaxurl || ajaxurl;
        
        $.ajax({
            url: ajaxUrl,
            type: 'POST',
            data: {
                action: 'ayudawp_nsm_dismiss_notice',
                notice_type: noticeType,
                nonce: nsmAdminNotices.nonce
            },
            success: function(response) {
                if (response.success) {
                    // Mark notice as dismissed in DOM to prevent re-showing
                    $notice.addClass('ayudawp-nsm-dismissed').fadeOut(300, function() {
                        $(this).remove();
                    });
                    
                    // Store in sessionStorage as backup
                    try {
                        sessionStorage.setItem('ayudawp_nsm_dismissed_' + noticeType, '1');
                    } catch(e) {
                        // sessionStorage not available, ignore
                    }
                } else {
                    console.error('Native Sitemap Customizer: Failed to dismiss notice', response.data);
                }
            },
            error: function(xhr, status, error) {
                console.error('Native Sitemap Customizer: AJAX error dismissing notice', error);
                
                // Still hide the notice visually even if AJAX failed
                // This prevents user frustration, though it will reappear on reload
                $notice.fadeOut(300);
            }
        });
    });
    
    // Hide notices that were dismissed in this session (backup for caching issues)
    $('[data-notice]').each(function() {
        var noticeType = $(this).data('notice');
        try {
            if (sessionStorage.getItem('ayudawp_nsm_dismissed_' + noticeType) === '1') {
                $(this).hide();
            }
        } catch(e) {
            // sessionStorage not available, ignore
        }
    });
    
});