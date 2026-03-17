<?php
/**
 * Uninstall handler
 * 
 * Removes all plugin data from the database when the plugin is deleted
 * through the WordPress admin interface.
 * 
 * @since 1.5.0
 */

// Exit if not called by WordPress uninstall process
if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
    exit;
}

// Remove plugin settings
delete_option( 'ayudawp_nsm_settings' );

// Remove dismissed notices tracking
delete_option( 'ayudawp_nsm_dismissed_notices' );

// Clean up any remaining transients from older versions
delete_transient( 'ayudawp_nsm_noindex_notice' );
delete_transient( 'ayudawp_nsm_seo_plugin_notice' );
delete_transient( 'ayudawp_nsm_seo_plugin_dismissed' );
delete_transient( 'ayudawp_nsm_promo_notice' );
delete_transient( 'ayudawp_nsm_promo_dismissed' );
delete_transient( 'ayudawp_nsm_reset_success' );
