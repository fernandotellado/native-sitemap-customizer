<?php
/**
 * Admin notices handler
 * 
 * Uses options instead of transients for better compatibility with object cache
 * (Redis, Memcached) used by hosting providers like SiteGround.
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
     * Check if a notice has been dismissed
     * Uses options for better compatibility with object cache
     *
     * @param string $notice_type Notice type identifier.
     * @return bool True if dismissed, false otherwise.
     */
    public static function is_notice_dismissed( $notice_type ) {
        $dismissed = get_option( 'ayudawp_nsm_dismissed_notices', array() );
        
        if ( ! is_array( $dismissed ) ) {
            $dismissed = array();
        }
        
        if ( ! isset( $dismissed[ $notice_type ] ) ) {
            return false;
        }
        
        // Check if dismissal has expired
        $expiry = isset( $dismissed[ $notice_type ]['expiry'] ) ? $dismissed[ $notice_type ]['expiry'] : 0;
        
        if ( $expiry > 0 && time() > $expiry ) {
            // Expired, remove from dismissed list
            unset( $dismissed[ $notice_type ] );
            update_option( 'ayudawp_nsm_dismissed_notices', $dismissed );
            return false;
        }
        
        return true;
    }
    
    /**
     * Mark a notice as dismissed
     *
     * @param string $notice_type Notice type identifier.
     * @param int    $duration    Duration in seconds (0 = permanent).
     * @return bool True on success.
     */
    public static function dismiss_notice_type( $notice_type, $duration = 0 ) {
        $dismissed = get_option( 'ayudawp_nsm_dismissed_notices', array() );
        
        if ( ! is_array( $dismissed ) ) {
            $dismissed = array();
        }
        
        $dismissed[ $notice_type ] = array(
            'time'   => time(),
            'expiry' => $duration > 0 ? time() + $duration : 0,
        );
        
        return update_option( 'ayudawp_nsm_dismissed_notices', $dismissed );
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
        
        // Show noindex notice if not dismissed and indexing is disabled
        if ( ! self::is_notice_dismissed( 'noindex' ) && '0' === get_option( 'blog_public' ) ) {
            $this->show_noindex_notice();
        }
        
        // Show SEO plugin notice if not dismissed
        if ( ! self::is_notice_dismissed( 'seo_plugin' ) ) {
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
        <div class="notice notice-error is-dismissible ayudawp-nsm-notice" data-notice="noindex">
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
        <div class="notice notice-warning is-dismissible ayudawp-nsm-notice" data-notice="seo_plugin">
            <p>
                <strong><?php esc_html_e( 'Native Sitemap Customizer:', 'native-sitemap-customizer' ); ?></strong>
                <?php
                printf(
                    /* translators: %s: List of detected plugins */
                    esc_html__( 'We detected that you have %s active. Old sitemap URLs are automatically redirected to the native WordPress sitemap, but we recommend disabling their sitemap functionality to avoid unnecessary code execution, database queries, and potential redirect loops.', 'native-sitemap-customizer' ),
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
        // Verify nonce
        if ( ! check_ajax_referer( 'ayudawp_nsm_dismiss_notice', 'nonce', false ) ) {
            wp_send_json_error( array( 'message' => 'Invalid nonce' ) );
        }
        
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( array( 'message' => 'Permission denied' ) );
        }
        
        $notice_type = isset( $_POST['notice_type'] ) ? sanitize_key( $_POST['notice_type'] ) : '';
        
        if ( empty( $notice_type ) ) {
            wp_send_json_error( array( 'message' => 'No notice type provided' ) );
        }
        
        // Set duration based on notice type
        $duration = 0; // Permanent by default
        
        switch ( $notice_type ) {
            case 'noindex':
                $duration = WEEK_IN_SECONDS;
                break;
            case 'seo_plugin':
                $duration = YEAR_IN_SECONDS;
                break;
        }
        
        $result = self::dismiss_notice_type( $notice_type, $duration );
        
        if ( $result ) {
            wp_send_json_success( array( 'message' => 'Notice dismissed', 'type' => $notice_type ) );
        } else {
            wp_send_json_error( array( 'message' => 'Failed to save dismissal' ) );
        }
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
                'nonce'   => wp_create_nonce( 'ayudawp_nsm_dismiss_notice' ),
                'ajaxurl' => admin_url( 'admin-ajax.php' ),
            )
        );
    }
}