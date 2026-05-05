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
     * List of SEO and sitemap-generating plugins to detect
     *
     * @since 1.0.0
     * @since 1.7.0 Added Slim SEO, SureRank, Dynamic XML Sitemaps Generator for Google
     *              and Sitemap by BestWebSoft. Jetpack is detected separately because
     *              it only conflicts when the sitemap module is active.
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
        'slim-seo/slim-seo.php'                       => 'Slim SEO',
        'surerank/surerank.php'                       => 'SureRank',
        'google-sitemap-generator/sitemap.php'        => 'Google XML Sitemaps',
        'xml-sitemap-feed/xml-sitemap.php'            => 'XML Sitemap & Google News',
        'xml-sitemap-generator-for-google/xml-sitemap-generator-for-google.php' => 'Dynamic XML Sitemaps Generator for Google',
        'google-sitemap-plugin/google-sitemap-plugin.php' => 'Sitemap by BestWebSoft',
    );

    /**
     * Detect active SEO and sitemap plugins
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

        // Jetpack is only flagged when its sitemap module is active,
        // since the plugin itself does not generate sitemaps by default.
        if ( self::is_jetpack_sitemap_active() ) {
            $detected[] = 'Jetpack (Sitemaps module)';
        }

        return $detected;
    }

    /**
     * Check if Jetpack is active AND its sitemap module is enabled
     *
     * @since 1.7.0
     * @return bool
     */
    private static function is_jetpack_sitemap_active() {
        if ( ! class_exists( 'Jetpack' ) ) {
            return false;
        }

        if ( method_exists( 'Jetpack', 'is_module_active' ) ) {
            return (bool) Jetpack::is_module_active( 'sitemaps' );
        }

        // Fallback: read the active modules option directly
        $active_modules = get_option( 'jetpack_active_modules', array() );
        return is_array( $active_modules ) && in_array( 'sitemaps', $active_modules, true );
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