<?php
/**
 * Detect SEO plugins that may conflict with sitemap functionality
 */

// Exit if accessed directly
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class AyudaWP_NSM_Plugin_Detector {
    
    /**
     * List of SEO plugins to detect
     */
    private static $seo_plugins = array(
        'wordpress-seo/wp-seo.php'                    => 'Yoast SEO',
        'wordpress-seo-premium/wp-seo-premium.php'    => 'Yoast SEO Premium',
        'seo-by-rank-math/rank-math.php'              => 'Rank Math',
        'seo-by-rank-math-pro/rank-math-pro.php'      => 'Rank Math Pro',
        'all-in-one-seo-pack/all_in_one_seo_pack.php' => 'All in One SEO',
        'all-in-one-seo-pack-pro/all_in_one_seo_pack.php' => 'All in One SEO Pro',
        'wp-seopress/seopress.php'                    => 'SEOPress',
        'wp-seopress-pro/seopress-pro.php'            => 'SEOPress Pro',
        'autodescription/autodescription.php'         => 'The SEO Framework',
        'google-sitemap-generator/sitemap.php'        => 'Google XML Sitemaps',
        'xml-sitemap-feed/xml-sitemap.php' => 'XML Sitemap & Google News',
    );
    
    /**
     * Detect active SEO plugins
     *
     * @return array List of detected plugin names
     */
    public static function detect_seo_plugins() {
        $detected = array();
        
        if ( ! function_exists( 'is_plugin_active' ) ) {
            require_once ABSPATH . 'wp-admin/includes/plugin.php';
        }
        
        foreach ( self::$seo_plugins as $plugin_file => $plugin_name ) {
            if ( is_plugin_active( $plugin_file ) ) {
                $detected[] = $plugin_name;
            }
        }
        
        return $detected;
    }
    
    /**
     * Check if any SEO plugin is active
     *
     * @return bool
     */
    public static function has_seo_plugin() {
        return ! empty( self::detect_seo_plugins() );
    }
}