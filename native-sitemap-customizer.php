<?php
/**
 * Plugin Name: Native SEO Sitemap Customizer
 * Plugin URI: https://servicios.ayudawp.com
 * Description: Manage WordPress native XML sitemap (wp-sitemap.xml) settings with advanced control over post types, taxonomies, users, and exclusions. Part of the Native SEO Suite.
 * Version: 1.9.0
 * Author: Fernando Tellado
 * Author URI: https://ayudawp.com
 * Text Domain: native-sitemap-customizer
 * Requires at least: 5.5
 * Requires PHP: 7.4
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 */

// Exit if accessed directly
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// Define plugin constants
define( 'AYUDAWP_NSM_VERSION', '1.9.0' );
define( 'AYUDAWP_NSM_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'AYUDAWP_NSM_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'AYUDAWP_NSM_PLUGIN_BASENAME', plugin_basename( __FILE__ ) );

// Native SEO Core — shared library for the Native SEO family of plugins.
// Loads `NSEO_Core_Promo_Banner` and `NSEO_Core_Sibling_Detector`. First-
// loaded-wins: if a sibling plugin already loaded a copy of the core
// earlier in the request, this require returns silently and the existing
// classes remain in use.
require_once AYUDAWP_NSM_PLUGIN_DIR . 'native-seo-core/native-seo-core.php';

/**
 * Load plugin functionality
 */
class AyudaWP_Native_Sitemap_Manager {
    
    /**
     * Instance of this class
     */
    private static $instance = null;
    
    /**
     * Get instance
     */
    public static function get_instance() {
        if ( null === self::$instance ) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    /**
     * Constructor
     */
    private function __construct() {
        add_action( 'plugins_loaded', array( $this, 'init' ) );
        register_activation_hook( __FILE__, array( $this, 'activate' ) );
        register_deactivation_hook( __FILE__, array( $this, 'deactivate' ) );
    }
    
    /**
     * Initialize plugin
     */
    public function init() {
        // Load required files
        $this->load_dependencies();
        
        // Initialize admin functionality
        if ( is_admin() ) {
            AyudaWP_NSM_Notices::get_instance();
            AyudaWP_NSM_Settings_Page::get_instance();
            AyudaWP_NSM_Static_Sitemap_Detector::get_instance();
        }
        
        // Apply sitemap filters
        AyudaWP_NSM_Sitemap_Filters::get_instance();
        
        // Initialize sitemap redirects (handles old URLs from SEO plugins)
        AyudaWP_NSM_Sitemap_Redirects::get_instance();
    }
    
    /**
     * Load required files
     */
    private function load_dependencies() {
        require_once AYUDAWP_NSM_PLUGIN_DIR . 'includes/settings-register.php';
        require_once AYUDAWP_NSM_PLUGIN_DIR . 'includes/settings-page.php';
        require_once AYUDAWP_NSM_PLUGIN_DIR . 'includes/sitemap-filters.php';
        require_once AYUDAWP_NSM_PLUGIN_DIR . 'includes/notices.php';
        require_once AYUDAWP_NSM_PLUGIN_DIR . 'includes/plugin-detector.php';
        require_once AYUDAWP_NSM_PLUGIN_DIR . 'includes/seo-noindex-detector.php';
        require_once AYUDAWP_NSM_PLUGIN_DIR . 'includes/sitemap-redirects.php';
        require_once AYUDAWP_NSM_PLUGIN_DIR . 'includes/static-sitemap-detector.php';
    }
    
    /**
     * Plugin activation
     */
    public function activate() {
        // Set default options if not exist
        if ( false === get_option( 'ayudawp_nsm_settings' ) ) {
            $defaults = array(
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
            add_option( 'ayudawp_nsm_settings', $defaults );
        }

        // Add enable_lastmod to existing installations upgrading from < 1.5.0
        $settings = get_option( 'ayudawp_nsm_settings', array() );
        if ( ! isset( $settings['enable_lastmod'] ) ) {
            $settings['enable_lastmod'] = true;
            update_option( 'ayudawp_nsm_settings', $settings );
        }
        
        // Migrate old transients to new options system
        $this->migrate_transients_to_options();
        
        // Initialize dismissed notices option if not exists
        if ( false === get_option( 'ayudawp_nsm_dismissed_notices' ) ) {
            add_option( 'ayudawp_nsm_dismissed_notices', array() );
        }
        
        // Flush rewrite rules to ensure sitemap works correctly
        // This is necessary when switching from other sitemap plugins
        flush_rewrite_rules();
    }
    
    /**
     * Migrate old transients to options (for users updating from < 1.2.1)
     */
    private function migrate_transients_to_options() {
        $dismissed = get_option( 'ayudawp_nsm_dismissed_notices', array() );
        
        if ( ! is_array( $dismissed ) ) {
            $dismissed = array();
        }
        
        // Migrate SEO plugin dismissal
        if ( get_transient( 'ayudawp_nsm_seo_plugin_dismissed' ) ) {
            $dismissed['seo_plugin'] = array(
                'time'   => time(),
                'expiry' => time() + YEAR_IN_SECONDS,
            );
            delete_transient( 'ayudawp_nsm_seo_plugin_dismissed' );
        }
        
        // Clean up old transients
        delete_transient( 'ayudawp_nsm_promo_dismissed' );
        delete_transient( 'ayudawp_nsm_noindex_notice' );
        
        update_option( 'ayudawp_nsm_dismissed_notices', $dismissed );
    }
    
    /**
     * Plugin deactivation
     */
    public function deactivate() {
        // Clean up old transients (for backwards compatibility)
        delete_transient( 'ayudawp_nsm_noindex_notice' );
        delete_transient( 'ayudawp_nsm_seo_plugin_notice' );
        delete_transient( 'ayudawp_nsm_seo_plugin_dismissed' );
        delete_transient( 'ayudawp_nsm_promo_notice' );
        delete_transient( 'ayudawp_nsm_promo_dismissed' );
        
        // Note: We don't delete ayudawp_nsm_dismissed_notices option on deactivation
        // so user preferences are preserved if they reactivate the plugin
    }
}

// Initialize plugin
AyudaWP_Native_Sitemap_Manager::get_instance();