<?php
/**
 * Settings registration and validation
 */

// Exit if accessed directly
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class AyudaWP_NSM_Settings_Register {
    
    /**
     * Get default settings
     */
    public static function get_defaults() {
        return array(
            'max_urls'              => 1000,
            'excluded_post_types'   => array(),
            'excluded_taxonomies'   => array(),
            'excluded_user_roles'   => array(),
            'excluded_user_ids'     => '',
            'excluded_post_ids'     => '',
            'excluded_slugs'        => '',
            'excluded_term_ids'     => '',
            'excluded_term_slugs'   => '',
            'disable_users_sitemap' => false,
            'exclude_seo_noindex'   => true,
            'enable_lastmod'        => true,
        );
    }
    
    /**
     * Register settings
     */
    public static function register_settings() {
        register_setting(
            'ayudawp_nsm_settings_group',
            'ayudawp_nsm_settings',
            array(
                'type'              => 'array',
                'sanitize_callback' => array( __CLASS__, 'sanitize_settings' ),
                'default'           => self::get_defaults(),
            )
        );
    }
    
    /**
     * Sanitize and validate settings
     */
    public static function sanitize_settings( $input ) {
        $sanitized = array();
        
        // Sanitize max URLs
        $sanitized['max_urls'] = isset( $input['max_urls'] ) 
            ? absint( $input['max_urls'] ) 
            : 1000;
        
        // Ensure max_urls is within valid range (1-50000)
        if ( $sanitized['max_urls'] < 1 ) {
            $sanitized['max_urls'] = 1;
        } elseif ( $sanitized['max_urls'] > 50000 ) {
            $sanitized['max_urls'] = 50000;
        }
        
        // Sanitize excluded post types
        $sanitized['excluded_post_types'] = isset( $input['excluded_post_types'] ) && is_array( $input['excluded_post_types'] )
            ? array_map( 'sanitize_key', $input['excluded_post_types'] )
            : array();
        
        // Sanitize excluded taxonomies
        $sanitized['excluded_taxonomies'] = isset( $input['excluded_taxonomies'] ) && is_array( $input['excluded_taxonomies'] )
            ? array_map( 'sanitize_key', $input['excluded_taxonomies'] )
            : array();
        
        // Sanitize excluded user roles
        $sanitized['excluded_user_roles'] = isset( $input['excluded_user_roles'] ) && is_array( $input['excluded_user_roles'] )
            ? array_map( 'sanitize_key', $input['excluded_user_roles'] )
            : array();
        
        // Sanitize excluded user IDs
        $sanitized['excluded_user_ids'] = isset( $input['excluded_user_ids'] )
            ? sanitize_textarea_field( $input['excluded_user_ids'] )
            : '';
        
        // Sanitize excluded post IDs
        $sanitized['excluded_post_ids'] = isset( $input['excluded_post_ids'] )
            ? sanitize_textarea_field( $input['excluded_post_ids'] )
            : '';
        
        // Sanitize excluded slugs
        $sanitized['excluded_slugs'] = isset( $input['excluded_slugs'] )
            ? sanitize_textarea_field( $input['excluded_slugs'] )
            : '';
        
        // Sanitize excluded term IDs
        $sanitized['excluded_term_ids'] = isset( $input['excluded_term_ids'] )
            ? sanitize_textarea_field( $input['excluded_term_ids'] )
            : '';
        
        // Sanitize excluded term slugs
        $sanitized['excluded_term_slugs'] = isset( $input['excluded_term_slugs'] )
            ? sanitize_textarea_field( $input['excluded_term_slugs'] )
            : '';
        
        // Sanitize disable users sitemap
        $sanitized['disable_users_sitemap'] = isset( $input['disable_users_sitemap'] ) && $input['disable_users_sitemap'];
        
        // Sanitize exclude SEO noindex
        $sanitized['exclude_seo_noindex'] = isset( $input['exclude_seo_noindex'] ) && $input['exclude_seo_noindex'];
        
        // Sanitize enable lastmod
        $sanitized['enable_lastmod'] = isset( $input['enable_lastmod'] ) && $input['enable_lastmod'];
        
        // Flush rewrite rules to ensure sitemap works correctly
        // This is necessary when switching from other sitemap plugins or when
        // SEO/WooCommerce/LMS plugins are activated/deactivated
        add_action( 'shutdown', 'flush_rewrite_rules' );
        
        return $sanitized;
    }
    
    /**
     * Reset settings to defaults
     */
    public static function reset_to_defaults() {
        update_option( 'ayudawp_nsm_settings', self::get_defaults() );
    }
}