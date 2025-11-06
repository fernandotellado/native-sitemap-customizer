<?php
/**
 * Admin notices handler
 */

// Exit if accessed directly
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class AyudaWP_NSM_Notices {
    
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
        add_action( 'admin_notices', array( $this, 'show_admin_notices' ) );
        add_action( 'wp_ajax_ayudawp_nsm_dismiss_notice', array( $this, 'dismiss_notice' ) );
        add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_dismiss_script' ) );
    }
    
    /**
     * Show admin notices
     */
    public function show_admin_notices() {
        $screen = get_current_screen();
        
        // Don't show on plugin settings page (handled separately there)
        if ( isset( $screen->id ) && 'settings_page_native-sitemap-customizer' === $screen->id ) {
            return;
        }
        
        // Show noindex notice if not dismissed
        if ( get_transient( 'ayudawp_nsm_noindex_notice' ) && '0' === get_option( 'blog_public' ) ) {
            $this->show_noindex_notice();
        }
        
        // Show SEO plugin notice if not dismissed
        if ( ! get_transient( 'ayudawp_nsm_seo_plugin_dismissed' ) ) {
            $detected_plugins = AyudaWP_NSM_Plugin_Detector::detect_seo_plugins();
            if ( ! empty( $detected_plugins ) ) {
                $this->show_seo_plugin_notice( $detected_plugins );
            }
        }
    }
    
    /**
     * Show noindex warning notice
     */
    private function show_noindex_notice() {
        $reading_url = admin_url( 'options-reading.php' );
        ?>
        <div class="notice notice-warning is-dismissible" data-notice="noindex">
            <p>
                <strong><?php esc_html_e( 'Native Sitemap Customizer:', 'native-sitemap-customizer' ); ?></strong>
                <?php
                printf(
                    /* translators: %s: URL to reading settings */
                    esc_html__( 'Search engine indexing is currently disabled in your %s. Your sitemap configuration will have no effect until you enable indexing.', 'native-sitemap-customizer' ),
                    '<a href="' . esc_url( $reading_url ) . '">' . esc_html__( 'Reading Settings', 'native-sitemap-customizer' ) . '</a>'
                );
                ?>
            </p>
        </div>
        <?php
    }
    
    /**
     * Show SEO plugin detected notice
     */
    private function show_seo_plugin_notice( $plugins ) {
        ?>
        <div class="notice notice-warning is-dismissible" data-notice="seo_plugin">
            <p>
                <strong><?php esc_html_e( 'Native Sitemap Customizer:', 'native-sitemap-customizer' ); ?></strong>
                <?php
                printf(
                    /* translators: %s: List of detected plugins */
                    esc_html__( 'We detected that you have %s active. We recommend disabling their sitemap functionality to avoid conflicts.', 'native-sitemap-customizer' ),
                    '<strong>' . esc_html( implode( ', ', $plugins ) ) . '</strong>'
                );
                ?>
            </p>
        </div>
        <?php
    }
    
    /**
     * Handle notice dismissal via AJAX
     */
    public function dismiss_notice() {
        check_ajax_referer( 'ayudawp_nsm_dismiss_notice', 'nonce' );
        
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error();
        }
        
        $notice_type = isset( $_POST['notice_type'] ) ? sanitize_key( $_POST['notice_type'] ) : '';
        
        if ( 'noindex' === $notice_type ) {
            delete_transient( 'ayudawp_nsm_noindex_notice' );
        } elseif ( 'seo_plugin' === $notice_type ) {
            set_transient( 'ayudawp_nsm_seo_plugin_dismissed', 1, YEAR_IN_SECONDS );
        } elseif ( 'promo' === $notice_type ) {
            set_transient( 'ayudawp_nsm_promo_dismissed', 1, MONTH_IN_SECONDS );
        }
        
        wp_send_json_success();
    }
    
    /**
     * Enqueue dismiss script
     */
    public function enqueue_dismiss_script() {
        wp_enqueue_script(
            'ayudawp-nsm-admin-dismiss-notices',
            AYUDAWP_NSM_PLUGIN_URL . 'assets/js/admin-dismiss-notices.js',
            array( 'jquery' ),
            AYUDAWP_NSM_VERSION,
            true
        );
        
        wp_localize_script(
            'ayudawp-nsm-admin-dismiss-notices',
            'nsmAdminNotices',
            array(
                'nonce' => wp_create_nonce( 'ayudawp_nsm_dismiss_notice' ),
            )
        );
    }
}