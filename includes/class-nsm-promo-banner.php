<?php
/**
 * NSM Promotional Banner
 *
 * Rotative promotional banner for Native Sitemap Customizer plugin.
 * Shows 2 random plugins + 1 random service on each page load.
 *
 * @since 1.5.0
 */

// Prevent direct access.
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * NSM Promo Banner class
 * 
 * Uses unique class name to avoid conflicts when multiple AyudaWP plugins are active.
 */
class NSM_Promo_Banner {

    /**
     * Current plugin slug to exclude from recommendations.
     *
     * @var string
     */
    private $current_plugin_slug = 'native-sitemap-customizer';

    /**
     * Get plugins catalog.
     *
     * @return array
     */
    private function get_plugins_catalog() {
        return array(
            'vigilante' => array(
                'icon'        => 'dashicons-shield',
                'title'       => __( 'Complete WordPress security', 'native-sitemap-customizer' ),
                'description' => __( 'All-in-one security plugin: firewall, login protection, security headers, 2FA, file integrity monitoring, and activity logging.', 'native-sitemap-customizer' ),
                'button'      => __( 'Install Vigilante', 'native-sitemap-customizer' ),
            ),
            'gozer' => array(
                'icon'        => 'dashicons-admin-network',
                'title'       => __( 'Restrict site access', 'native-sitemap-customizer' ),
                'description' => __( 'Force visitors to log in before accessing your site with extensive exception controls for pages, posts, and user roles.', 'native-sitemap-customizer' ),
                'button'      => __( 'Install Gozer', 'native-sitemap-customizer' ),
            ),
            'vigia' => array(
                'icon'        => 'dashicons-visibility',
                'title'       => __( 'Monitor AI crawler activity', 'native-sitemap-customizer' ),
                'description' => __( 'Track which AI bots visit your site, analyze their behavior, and take control with blocking rules and robots.txt management.', 'native-sitemap-customizer' ),
                'button'      => __( 'Install VigIA', 'native-sitemap-customizer' ),
            ),
            'ai-share-summarize' => array(
                'icon'        => 'dashicons-share',
                'title'       => __( 'Boost your AI presence', 'native-sitemap-customizer' ),
                'description' => __( 'Add social sharing and AI summarize buttons. Help visitors share your content and let AIs learn from your site while getting backlinks.', 'native-sitemap-customizer' ),
                'button'      => __( 'Install AI Share & Summarize', 'native-sitemap-customizer' ),
            ),
            'ai-content-signals' => array(
                'icon'        => 'dashicons-flag',
                'title'       => __( 'Control AI content usage', 'native-sitemap-customizer' ),
                'description' => __( 'Cloudflare-endorsed plugin to define how AI systems can use your content: for training, search results, or both.', 'native-sitemap-customizer' ),
                'button'      => __( 'Install AI Content Signals', 'native-sitemap-customizer' ),
            ),
            'wpo-tweaks' => array(
                'icon'        => 'dashicons-performance',
                'title'       => __( 'Speed up your WordPress', 'native-sitemap-customizer' ),
                'description' => __( 'Comprehensive performance optimizations: critical CSS, lazy loading, cache rules, and 30+ tweaks with zero configuration.', 'native-sitemap-customizer' ),
                'button'      => __( 'Install Zero Config Performance', 'native-sitemap-customizer' ),
            ),
            'no-gutenberg' => array(
                'icon'        => 'dashicons-edit-page',
                'title'       => __( 'Back to Classic Editor', 'native-sitemap-customizer' ),
                'description' => __( 'Completely remove Gutenberg, FSE styles, and block widgets. Restore the classic editing experience with better performance.', 'native-sitemap-customizer' ),
                'button'      => __( 'Install No Gutenberg', 'native-sitemap-customizer' ),
            ),
            'anticache' => array(
                'icon'        => 'dashicons-hammer',
                'title'       => __( 'Development toolkit', 'native-sitemap-customizer' ),
                'description' => __( 'Bypass all caching during development. Auto-detects cache plugins, enables debug mode, and includes maintenance screen.', 'native-sitemap-customizer' ),
                'button'      => __( 'Install Anti-Cache Kit', 'native-sitemap-customizer' ),
            ),
            'auto-capitalize-names-ayudawp' => array(
                'icon'        => 'dashicons-editor-textcolor',
                'title'       => __( 'Fix customer names', 'native-sitemap-customizer' ),
                'description' => __( 'Auto-capitalize names and addresses in WordPress and WooCommerce. Keep invoices and reports professionally formatted.', 'native-sitemap-customizer' ),
                'button'      => __( 'Install Auto Capitalize', 'native-sitemap-customizer' ),
            ),
            'easy-actions-scheduler-cleaner-ayudawp' => array(
                'icon'        => 'dashicons-database-remove',
                'title'       => __( 'Clean Action Scheduler', 'native-sitemap-customizer' ),
                'description' => __( 'Remove millions of completed, failed, and old actions from WooCommerce Action Scheduler. Reduce database size instantly.', 'native-sitemap-customizer' ),
                'button'      => __( 'Install Scheduler Cleaner', 'native-sitemap-customizer' ),
            ),
            'post-visibility-control' => array(
                'icon'        => 'dashicons-hidden',
                'title'       => __( 'Control post visibility', 'native-sitemap-customizer' ),
                'description' => __( 'Hide posts from homepage, archives, feeds, or REST API while keeping them accessible via direct URL.', 'native-sitemap-customizer' ),
                'button'      => __( 'Install Post Visibility', 'native-sitemap-customizer' ),
            ),
            'widget-visibility-control' => array(
                'icon'        => 'dashicons-welcome-widgets-menus',
                'title'       => __( 'Smart widget display', 'native-sitemap-customizer' ),
                'description' => __( 'Show or hide widgets based on pages, post types, categories, user roles, and more. Works with any theme.', 'native-sitemap-customizer' ),
                'button'      => __( 'Install Widget Visibility', 'native-sitemap-customizer' ),
            ),
            'search-replace-text-blocks' => array(
                'icon'        => 'dashicons-search',
                'title'       => __( 'Search & replace in blocks', 'native-sitemap-customizer' ),
                'description' => __( 'Find and replace text across all your Gutenberg blocks. Bulk edit content without touching the database directly.', 'native-sitemap-customizer' ),
                'button'      => __( 'Install Search Replace Blocks', 'native-sitemap-customizer' ),
            ),
            'seo-read-more-buttons-ayudawp' => array(
                'icon'        => 'dashicons-admin-links',
                'title'       => __( 'Better read more links', 'native-sitemap-customizer' ),
                'description' => __( 'Customize excerpt "read more" links with buttons, custom text, and nofollow option. Improve CTR and SEO.', 'native-sitemap-customizer' ),
                'button'      => __( 'Install SEO Read More', 'native-sitemap-customizer' ),
            ),
            'show-only-lowest-prices-in-woocommerce-variable-products' => array(
                'icon'        => 'dashicons-tag',
                'title'       => __( 'Cleaner variable prices', 'native-sitemap-customizer' ),
                'description' => __( 'Display only the lowest price for WooCommerce variable products instead of confusing price ranges.', 'native-sitemap-customizer' ),
                'button'      => __( 'Install Lowest Price', 'native-sitemap-customizer' ),
            ),
            'multiple-sale-prices-scheduler' => array(
                'icon'        => 'dashicons-calendar-alt',
                'title'       => __( 'Schedule sale prices', 'native-sitemap-customizer' ),
                'description' => __( 'Set multiple future sale prices for WooCommerce products. Plan promotions in advance with start and end dates.', 'native-sitemap-customizer' ),
                'button'      => __( 'Install Sale Scheduler', 'native-sitemap-customizer' ),
            ),
            'easy-store-management-ayudawp' => array(
                'icon'        => 'dashicons-store',
                'title'       => __( 'Simplify store management', 'native-sitemap-customizer' ),
                'description' => __( 'Clean up WordPress admin for Store Managers. Hide unnecessary menus, keep only orders, products, and customers, plus quick access shortcuts.', 'native-sitemap-customizer' ),
                'button'      => __( 'Install Easy Store', 'native-sitemap-customizer' ),
            ),
            'lightbox-images-for-divi' => array(
                'icon'        => 'dashicons-format-gallery',
                'title'       => __( 'Lightbox for Divi', 'native-sitemap-customizer' ),
                'description' => __( 'Add native lightbox functionality to Divi theme images. No jQuery, fast loading, fully customizable.', 'native-sitemap-customizer' ),
                'button'      => __( 'Install Divi Lightbox', 'native-sitemap-customizer' ),
            ),
            'scheduled-posts-showcase' => array(
                'icon'        => 'dashicons-clock',
                'title'       => __( 'Show visitors what is coming up next', 'native-sitemap-customizer' ),
                'description' => __( 'Display your scheduled and future posts on the frontend to gain and retain visits.', 'native-sitemap-customizer' ),
                'button'      => __( 'Install Scheduled Posts Showcase', 'native-sitemap-customizer' ),
            ),
            'noindexer' => array(
                'icon'        => 'dashicons-dismiss',
                'title'       => __( 'Control search engine indexing', 'native-sitemap-customizer' ),
                'description' => __( 'Lightweight noindex manager. Mark entire post types or individual posts as noindex without a full SEO plugin. Quick Edit, bulk actions, and editor integration.', 'native-sitemap-customizer' ),
                'button'      => __( 'Install NoIndexer', 'native-sitemap-customizer' ),
            ),
            'periscopio' => array(
                'icon'        => 'dashicons-rss',
                'title'       => __( 'Custom Dashboard News', 'native-sitemap-customizer' ),
                'description' => __( 'Add your own custom feeds and links to the news and events dashboard widget and replace WordPress default one.', 'native-sitemap-customizer' ),
                'button'      => __( 'Install Periscope', 'native-sitemap-customizer' ),
            ),
            'core-diet' => array(
            'icon'        => 'dashicons-food',
            'title'       => __( 'Reduce WordPress Fat', 'native-sitemap-customizer' ),
            'description' => __( 'Put your WordPress on a diet. Disable unnecessary default features to improve performance and reduce bloat.', 'native-sitemap-customizer' ),
            'button'      => __( 'Install DietPress', 'native-sitemap-customizer' ),
        ),
        );
    }

    /**
     * Get services catalog.
     *
     * @return array
     */
    private function get_services_catalog() {
        return array(
            'maintenance' => array(
                'icon'        => 'dashicons-admin-tools',
                'title'       => __( 'Need help with your website?', 'native-sitemap-customizer' ),
                'description' => __( 'Professional WordPress maintenance: security monitoring, regular backups, performance optimization, and priority support.', 'native-sitemap-customizer' ),
                'button'      => __( 'Learn more', 'native-sitemap-customizer' ),
                'url'         => 'https://mantenimiento.ayudawp.com',
            ),
            'consultancy' => array(
                'icon'        => 'dashicons-businessman',
                'title'       => __( 'WordPress consultancy', 'native-sitemap-customizer' ),
                'description' => __( 'One-on-one online sessions to solve your WordPress doubts, get expert advice, and make better decisions for your project.', 'native-sitemap-customizer' ),
                'button'      => __( 'Book a session', 'native-sitemap-customizer' ),
                'url'         => 'https://servicios.ayudawp.com/producto/consultoria-online-wordpress/',
            ),
            'hacked' => array(
                'icon'        => 'dashicons-sos',
                'title'       => __( 'Hacked website?', 'native-sitemap-customizer' ),
                'description' => __( 'Fast recovery service for compromised WordPress sites. We clean malware, fix vulnerabilities, and restore your site security.', 'native-sitemap-customizer' ),
                'button'      => __( 'Get help now', 'native-sitemap-customizer' ),
                'url'         => 'https://servicios.ayudawp.com/producto/wordpress-hackeado/',
            ),
            'development' => array(
                'icon'        => 'dashicons-editor-code',
                'title'       => __( 'Custom development', 'native-sitemap-customizer' ),
                'description' => __( 'Need a custom plugin, theme modifications, or specific functionality? We build tailored WordPress solutions for your needs.', 'native-sitemap-customizer' ),
                'button'      => __( 'Request a quote', 'native-sitemap-customizer' ),
                'url'         => 'https://servicios.ayudawp.com/producto/desarrollo-wordpress/',
            ),
            'hosting' => array(
                'icon'        => 'dashicons-cloud-saved',
                'title'       => __( 'Hosting built for WordPress', 'native-sitemap-customizer' ),
                'description' => __( 'Google Cloud servers, automatic geo-located daily backups, and 24/7 expert support. Speed, security, and migration tools included.', 'native-sitemap-customizer' ),
                'button'      => __( 'Learn more', 'native-sitemap-customizer' ),
                /* translators: SiteGround affiliate URL. Change this URL in translations to use a localized landing page. */
                'url'         => __( 'https://stgrnd.co/telladowpbox', 'native-sitemap-customizer' ),
            ),
        );
    }

    /**
     * Get random plugins excluding current.
     *
     * @param int $count Number of plugins to return.
     * @return array
     */
    private function get_random_plugins( $count = 2 ) {
        $plugins = $this->get_plugins_catalog();

        // Remove current plugin.
        unset( $plugins[ $this->current_plugin_slug ] );

        // Get random keys.
        $random_keys = array_rand( $plugins, min( $count, count( $plugins ) ) );

        if ( ! is_array( $random_keys ) ) {
            $random_keys = array( $random_keys );
        }

        $result = array();
        foreach ( $random_keys as $key ) {
            $result[ $key ] = $plugins[ $key ];
        }

        return $result;
    }

    /**
     * Get random service.
     *
     * @return array
     */
    private function get_random_service() {
        $services   = $this->get_services_catalog();
        $random_key = array_rand( $services );

        return $services[ $random_key ];
    }

    /**
     * Render the promotional banner (horizontal 3-column layout).
     */
    public function render() {
        $plugins = $this->get_random_plugins( 2 );
        $service = $this->get_random_service();
        ?>
        <div class="ayudawp-nsm-section ayudawp-nsm-promo-banner">
            <h2><?php esc_html_e( 'Starter kit for your site', 'native-sitemap-customizer' ); ?></h2>
            <div class="ayudawp-nsm-promo-columns">
                
                <?php foreach ( $plugins as $slug => $plugin ) : ?>
                <div class="ayudawp-nsm-promo-column">
                    <span class="dashicons <?php echo esc_attr( $plugin['icon'] ); ?>"></span>
                    <h3><?php echo esc_html( $plugin['title'] ); ?></h3>
                    <p><?php echo esc_html( $plugin['description'] ); ?></p>
                    <a href="<?php echo esc_url( admin_url( 'plugin-install.php?tab=plugin-information&plugin=' . $slug . '&TB_iframe=true&width=772&height=618' ) ); ?>" class="button thickbox">
                        <?php echo esc_html( $plugin['button'] ); ?>
                    </a>
                </div>
                <?php endforeach; ?>
                
                <div class="ayudawp-nsm-promo-column">
                    <span class="dashicons <?php echo esc_attr( $service['icon'] ); ?>"></span>
                    <h3><?php echo esc_html( $service['title'] ); ?></h3>
                    <p><?php echo esc_html( $service['description'] ); ?></p>
                    <a href="<?php echo esc_url( $service['url'] ); ?>" target="_blank" rel="noopener noreferrer" class="button button-primary">
                        <?php echo esc_html( $service['button'] ); ?>
                    </a>
                </div>
                
            </div>
        </div>
        <?php
    }
}