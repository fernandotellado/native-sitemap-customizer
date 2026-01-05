/**
 * Native Sitemap Customizer - Admin Scripts
 */

(function($) {
    'use strict';
    
    $(document).ready(function() {
        
        // Confirm before resetting settings
        $('#reset-form').on('submit', function(e) {
            if (!confirm(nsmAdmin.resetConfirm)) {
                e.preventDefault();
                return false;
            }
        });
        
        // Add visual feedback when saving
        $('form[action="options.php"]').on('submit', function() {
            var $submitButton = $(this).find('input[type="submit"]');
            $submitButton.prop('disabled', true).addClass('disabled');
            
            // Re-enable after a delay (form will submit/redirect anyway)
            setTimeout(function() {
                $submitButton.prop('disabled', false).removeClass('disabled');
            }, 3000);
        });
        
        // Character counter for textareas (optional enhancement)
        $('.ayudawp-nsm-section textarea').each(function() {
            var $textarea = $(this);
            var $counter = $('<div class="character-counter" style="font-size: 12px; color: #646970; margin-top: 5px;"></div>');
            
            function updateCounter() {
                var lines = $textarea.val().split('\n').filter(function(line) {
                    return line.trim() !== '';
                }).length;
                
                if (lines > 0) {
                    $counter.text(lines + ' ' + (lines === 1 ? nsmAdmin.entry : nsmAdmin.entries));
                } else {
                    $counter.text('');
                }
            }
            
            $textarea.after($counter);
            updateCounter();
            
            $textarea.on('input', updateCounter);
        });
        
        // Highlight section on focus
        $('.ayudawp-nsm-section').on('focusin', 'input, textarea, select', function() {
            $(this).closest('.ayudawp-nsm-section').addClass('focused');
        }).on('focusout', 'input, textarea, select', function() {
            $(this).closest('.ayudawp-nsm-section').removeClass('focused');
        });
        
    });
    
})(jQuery);