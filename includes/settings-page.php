<?php
/**
 * Settings page rendering
 */

// Exit if accessed directly
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class AyudaWP_NSM_Settings_Page {
    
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
        add_action( 'admin_menu', array( $this, 'add_settings_page' ) );
        add_action( 'admin_init', array( 'AyudaWP_NSM_Settings_Register', 'register_settings' ) );
        add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );
        add_action( 'admin_post_ayudawp_nsm_reset_settings', array( $this, 'handle_reset' ) );
        add_filter( 'plugin_action_links_' . AYUDAWP_NSM_PLUGIN_BASENAME, array( $this, 'add_action_links' ) );
        add_action( 'admin_notices', array( $this, 'show_action_notices' ) );
    }
    
    /**
     * Add action links to plugin list page
     */
    public function add_action_links( $links ) {
        $settings_link = '<a href="' . esc_url( admin_url( 'options-general.php?page=native-sitemap-customizer' ) ) . '">' 
            . esc_html__( 'Configure Sitemap', 'native-sitemap-customizer' ) 
            . '</a>';
        
        array_unshift( $links, $settings_link );
        
        return $links;
    }
    
    /**
     * Show action notices from transients
     */
    public function show_action_notices() {
        $screen = get_current_screen();
        
        // Only show on our settings page
        if ( ! isset( $screen->id ) || 'settings_page_native-sitemap-customizer' !== $screen->id ) {
            return;
        }
        
        // Check for reset success
        if ( get_transient( 'ayudawp_nsm_reset_success' ) ) {
            delete_transient( 'ayudawp_nsm_reset_success' );
            ?>
            <div class="notice notice-success is-dismissible">
                <p><?php esc_html_e( 'Settings reset to defaults successfully.', 'native-sitemap-customizer' ); ?></p>
            </div>
            <?php
        }
    }
    
    /**
     * Add settings page to WordPress admin menu
     */
    public function add_settings_page() {
        add_options_page(
            __( 'Sitemap Settings', 'native-sitemap-customizer' ),
            __( 'Sitemap', 'native-sitemap-customizer' ),
            'manage_options',
            'native-sitemap-customizer',
            array( $this, 'render_settings_page' )
        );
    }
    
    /**
     * Enqueue admin assets
     */
    public function enqueue_assets( $hook ) {
        if ( 'settings_page_native-sitemap-customizer' !== $hook ) {
            return;
        }
        
        // Thickbox for plugin installer modals
        add_thickbox();
        
        wp_enqueue_style(
            'ayudawp-nsm-admin',
            AYUDAWP_NSM_PLUGIN_URL . 'assets/css/admin-styles.css',
            array(),
            AYUDAWP_NSM_VERSION
        );
        
        wp_enqueue_script(
            'ayudawp-nsm-admin',
            AYUDAWP_NSM_PLUGIN_URL . 'assets/js/admin-scripts.js',
            array( 'jquery' ),
            AYUDAWP_NSM_VERSION,
            true
        );
        
        wp_localize_script(
            'ayudawp-nsm-admin',
            'nsmAdmin',
            array(
                'resetConfirm' => __( 'Are you sure you want to reset all settings to defaults?', 'native-sitemap-customizer' ),
                /* translators: Singular form for counting items in a list (e.g., "1 entry") */
                'entry'        => __( 'entry', 'native-sitemap-customizer' ),
                /* translators: Plural form for counting items in a list (e.g., "5 entries") */
                'entries'      => __( 'entries', 'native-sitemap-customizer' ),
            )
        );
    }
    
    /**
     * Render settings page
     */
    public function render_settings_page() {
        if ( ! current_user_can( 'manage_options' ) ) {
            return;
        }
        
        $settings = wp_parse_args( get_option( 'ayudawp_nsm_settings', array() ), AyudaWP_NSM_Settings_Register::get_defaults() );
        
        ?>
        <div class="wrap">
            <h1><?php echo esc_html( get_admin_page_title() ); ?></h1>
            
            <?php
            // Show noindex warning if applicable
            if ( '0' === get_option( 'blog_public' ) ) {
                $reading_url = admin_url( 'options-reading.php' );
                ?>
                <div class="notice notice-error">
                    <p>
                        <strong><?php esc_html_e( 'Search Engine Visibility Disabled', 'native-sitemap-customizer' ); ?></strong><br>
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
            
            // Show SEO plugin warning if applicable (always shown on settings page)
            $detected_plugins = AyudaWP_NSM_Plugin_Detector::detect_seo_plugins();
            if ( ! empty( $detected_plugins ) ) {
                ?>
                <div class="notice notice-warning">
                    <p>
                        <strong><?php esc_html_e( 'SEO Plugin Detected', 'native-sitemap-customizer' ); ?></strong><br>
                        <?php
                        printf(
                            /* translators: %s: List of detected plugins */
                            esc_html__( 'The following SEO plugin(s) are active and may generate their own sitemaps: %s. Old sitemap URLs are automatically redirected to the native WordPress sitemap, but we recommend disabling their sitemap functionality to avoid unnecessary code execution, database queries, and potential redirect loops if the SEO plugin tries to redirect the native sitemap to its own.', 'native-sitemap-customizer' ),
                            '<strong>' . esc_html( implode( ', ', $detected_plugins ) ) . '</strong>'
                        );
                        ?>
                    </p>
                </div>
                <?php
            }
            
            settings_errors( 'ayudawp_nsm_messages' );
            ?>
            
            <form method="post" action="options.php">
                <?php
                settings_fields( 'ayudawp_nsm_settings_group' );
                ?>
                
                <div class="ayudawp-nsm-settings-grid">
                    <!-- Left Column -->
                    <div class="ayudawp-nsm-column">
                        
                        <!-- Post Types Section -->
                        <div class="ayudawp-nsm-section">
                            <h2><?php esc_html_e( 'Post Types', 'native-sitemap-customizer' ); ?></h2>
                            <p class="description">
                                <?php esc_html_e( 'Select which post types to exclude from the sitemap.', 'native-sitemap-customizer' ); ?>
                            </p>
                            
                            <?php
                            $post_types = get_post_types( array( 'public' => true ), 'objects' );
                            foreach ( $post_types as $post_type ) {
                                $checked = in_array( $post_type->name, $settings['excluded_post_types'], true );
                                ?>
                                <label>
                                    <input type="checkbox" 
                                           name="ayudawp_nsm_settings[excluded_post_types][]" 
                                           value="<?php echo esc_attr( $post_type->name ); ?>"
                                           <?php checked( $checked ); ?>>
                                    <?php echo esc_html( $post_type->label ); ?>
                                    <code><?php echo esc_html( $post_type->name ); ?></code>
                                </label><br>
                                <?php
                            }
                            ?>
                        </div>
                        
                        <!-- Taxonomies Section -->
                        <div class="ayudawp-nsm-section">
                            <h2><?php esc_html_e( 'Taxonomies', 'native-sitemap-customizer' ); ?></h2>
                            <p class="description">
                                <?php esc_html_e( 'Select which taxonomies to exclude from the sitemap.', 'native-sitemap-customizer' ); ?>
                            </p>
                            
                            <?php
                            $taxonomies = get_taxonomies( array( 'public' => true ), 'objects' );
                            foreach ( $taxonomies as $taxonomy ) {
                                $checked = in_array( $taxonomy->name, $settings['excluded_taxonomies'], true );
                                ?>
                                <label>
                                    <input type="checkbox" 
                                           name="ayudawp_nsm_settings[excluded_taxonomies][]" 
                                           value="<?php echo esc_attr( $taxonomy->name ); ?>"
                                           <?php checked( $checked ); ?>>
                                    <?php echo esc_html( $taxonomy->label ); ?>
                                    <code><?php echo esc_html( $taxonomy->name ); ?></code>
                                </label><br>
                                <?php
                            }
                            ?>
                        </div>
                        
                        <!-- Users Section -->
                        <div class="ayudawp-nsm-section">
                            <h2><?php esc_html_e( 'Users', 'native-sitemap-customizer' ); ?></h2>
                            <p class="description">
                                <?php esc_html_e( 'Select which user roles to exclude from the sitemap.', 'native-sitemap-customizer' ); ?>
                            </p>
                            
                            <?php
                            global $wp_roles;
                            foreach ( $wp_roles->roles as $role_key => $role ) {
                                $checked = in_array( $role_key, $settings['excluded_user_roles'], true );
                                ?>
                                <label>
                                    <input type="checkbox" 
                                           name="ayudawp_nsm_settings[excluded_user_roles][]" 
                                           value="<?php echo esc_attr( $role_key ); ?>"
                                           <?php checked( $checked ); ?>>
                                    <?php echo esc_html( $role['name'] ); ?>
                                    <code><?php echo esc_html( $role_key ); ?></code>
                                </label><br>
                                <?php
                            }
                            ?>
                            
                            <p class="description" style="margin-top: 15px;">
                                <?php esc_html_e( 'Exclude specific users by ID (one per line):', 'native-sitemap-customizer' ); ?>
                            </p>
                            <textarea name="ayudawp_nsm_settings[excluded_user_ids]" 
                                      rows="3" 
                                      class="large-text code"
                                      placeholder="<?php /* translators: Example user IDs, one per line. Do not translate the numbers, just keep the format */ esc_attr_e( '123&#10;456&#10;789', 'native-sitemap-customizer' ); ?>"><?php echo esc_textarea( $settings['excluded_user_ids'] ); ?></textarea>
                        </div>
                        
                    </div>
                    
                    <!-- Right Column -->
                    <div class="ayudawp-nsm-column">
                        
                        <!-- Post Exclusions Section -->
                        <div class="ayudawp-nsm-section">
                            <h2><?php esc_html_e( 'Post exclusions by ID and slug', 'native-sitemap-customizer' ); ?></h2>
                            
                            <p class="description">
                                <?php esc_html_e( 'Exclude specific posts/pages by ID (one per line):', 'native-sitemap-customizer' ); ?>
                            </p>
                            <textarea name="ayudawp_nsm_settings[excluded_post_ids]" 
                                      rows="4" 
                                      class="large-text code"
                                      placeholder="<?php esc_attr_e( '123&#10;456&#10;789', 'native-sitemap-customizer' ); ?>"><?php echo esc_textarea( $settings['excluded_post_ids'] ); ?></textarea>
                            
                            <p class="description" style="margin-top: 15px;">
                                <?php esc_html_e( 'Exclude posts containing specific text in their slug (one per line):', 'native-sitemap-customizer' ); ?>
                            </p>
                            <textarea name="ayudawp_nsm_settings[excluded_slugs]" 
                                      rows="4" 
                                      class="large-text code"
                                      placeholder="<?php /* translators: Example slug patterns, one per line. These are common English words used in slugs - translate to equivalent words in your language */ esc_attr_e( 'draft&#10;test&#10;preview', 'native-sitemap-customizer' ); ?>"><?php echo esc_textarea( $settings['excluded_slugs'] ); ?></textarea>
                        </div>
                        
                        <!-- Term Exclusions Section -->
                        <div class="ayudawp-nsm-section">
                            <h2><?php esc_html_e( 'Term Exclusions by ID and Slug', 'native-sitemap-customizer' ); ?></h2>
                            
                            <p class="description">
                                <?php esc_html_e( 'Exclude specific taxonomy terms (categories, tags, etc.) by ID (one per line):', 'native-sitemap-customizer' ); ?>
                            </p>
                            <textarea name="ayudawp_nsm_settings[excluded_term_ids]" 
                                      rows="4" 
                                      class="large-text code"
                                      placeholder="<?php esc_attr_e( '15&#10;42&#10;108', 'native-sitemap-customizer' ); ?>"><?php echo esc_textarea( $settings['excluded_term_ids'] ); ?></textarea>
                            
                            <p class="description" style="margin-top: 15px;">
                                <?php esc_html_e( 'Exclude terms containing specific text in their slug (one per line):', 'native-sitemap-customizer' ); ?>
                            </p>
                            <textarea name="ayudawp_nsm_settings[excluded_term_slugs]" 
                                      rows="4" 
                                      class="large-text code"
                                      placeholder="<?php /* translators: Example term slug patterns */ esc_attr_e( 'uncategorized&#10;test&#10;old', 'native-sitemap-customizer' ); ?>"><?php echo esc_textarea( $settings['excluded_term_slugs'] ); ?></textarea>
                        </div>
                        
                        <!-- Advanced Settings Section -->
                        <div class="ayudawp-nsm-section">
                            <h2><?php esc_html_e( 'Advanced Settings', 'native-sitemap-customizer' ); ?></h2>
                            
                            <table class="form-table">
                                <tr>
                                    <th scope="row">
                                        <label for="max_urls">
                                            <?php esc_html_e( 'Maximum URLs per sitemap', 'native-sitemap-customizer' ); ?>
                                        </label>
                                    </th>
                                    <td>
                                        <input type="number" 
                                               id="max_urls"
                                               name="ayudawp_nsm_settings[max_urls]" 
                                               value="<?php echo esc_attr( $settings['max_urls'] ); ?>" 
                                               min="1" 
                                               max="50000" 
                                               class="small-text">
                                        <p class="description">
                                            <?php esc_html_e( 'Default: 1000. Maximum allowed by sitemaps protocol: 50,000. Lower values improve performance.', 'native-sitemap-customizer' ); ?>
                                        </p>
                                    </td>
                                </tr>
                                <tr>
                                    <th scope="row">
                                        <?php esc_html_e( 'Users Sitemap', 'native-sitemap-customizer' ); ?>
                                    </th>
                                    <td>
                                        <label>
                                            <input type="checkbox" 
                                                   name="ayudawp_nsm_settings[disable_users_sitemap]" 
                                                   value="1"
                                                   <?php checked( $settings['disable_users_sitemap'] ); ?>>
                                            <?php esc_html_e( 'Completely disable users sitemap', 'native-sitemap-customizer' ); ?>
                                        </label>
                                        <p class="description">
                                            <strong><?php esc_html_e( 'Warning:', 'native-sitemap-customizer' ); ?></strong>
                                            <?php esc_html_e( 'Only recommended for sites with a single author. This removes the entire users sitemap (author archives) from your sitemap index.', 'native-sitemap-customizer' ); ?>
                                        </p>
                                    </td>
                                </tr>
                                <tr>
                                    <th scope="row">
                                        <?php esc_html_e( 'SEO Plugin Integration', 'native-sitemap-customizer' ); ?>
                                    </th>
                                    <td>
                                        <?php
                                        $noindex_detector = AyudaWP_NSM_SEO_Noindex_Detector::get_instance();
                                        $active_seo_plugins = $noindex_detector->get_active_seo_plugins();
                                        ?>
                                        <label>
                                            <input type="checkbox" 
                                                   name="ayudawp_nsm_settings[exclude_seo_noindex]" 
                                                   value="1"
                                                   <?php checked( $settings['exclude_seo_noindex'] ); ?>
                                                   <?php disabled( empty( $active_seo_plugins ) ); ?>>
                                            <?php esc_html_e( 'Automatically exclude noindex content', 'native-sitemap-customizer' ); ?>
                                        </label>
                                        <p class="description">
                                            <?php if ( ! empty( $active_seo_plugins ) ) : ?>
                                                <?php
                                                printf(
                                                    /* translators: %s: List of detected SEO plugins */
                                                    esc_html__( 'Detected: %s. Posts and taxonomy terms marked as noindex will be automatically excluded from the sitemap.', 'native-sitemap-customizer' ),
                                                    '<strong>' . esc_html( implode( ', ', $active_seo_plugins ) ) . '</strong>'
                                                );
                                                ?>
                                            <?php else : ?>
                                                <?php esc_html_e( 'No supported SEO plugin detected. Install Yoast SEO, Rank Math, All in One SEO, SEOPress, or The SEO Framework to use this feature.', 'native-sitemap-customizer' ); ?>
                                            <?php endif; ?>
                                        </p>
                                    </td>
                                </tr>
                            </table>
                        </div>
                        
                    </div>
                </div>
                
                <!-- Action Buttons -->
                <div class="ayudawp-nsm-actions">
                    <?php submit_button( __( 'Save Changes', 'native-sitemap-customizer' ), 'primary', 'submit', false ); ?>

                    <button type="button"
                            class="button button-link-delete"
                            onclick="if(confirm('<?php echo esc_js( __( 'Are you sure you want to reset all settings to defaults?', 'native-sitemap-customizer' ) ); ?>')){document.getElementById('reset-form').submit();}">
                        <?php esc_html_e( 'Reset to Defaults', 'native-sitemap-customizer' ); ?>
                    </button>
                </div>
            </form>
            
            <!-- Hidden form for reset action -->
            <form id="reset-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="display:none;">
                <?php wp_nonce_field( 'ayudawp_nsm_reset_settings', 'ayudawp_nsm_reset_nonce' ); ?>
                <input type="hidden" name="action" value="ayudawp_nsm_reset_settings">
            </form>
            
            <!-- Tips and Recommendations -->
            <div class="ayudawp-nsm-section ayudawp-nsm-tips">
                <h2><?php esc_html_e( 'Tips and Recommendations', 'native-sitemap-customizer' ); ?></h2>
                <ul>
                    <li>
                        <?php
                        printf(
                            /* translators: %s: URL to Google Search Console */
                            esc_html__( 'Submit your sitemap to %s for better indexing.', 'native-sitemap-customizer' ),
                            '<a href="https://search.google.com/search-console" target="_blank" rel="noopener">Google Search Console</a>'
                        );
                        ?>
                    </li>
                    <li>
                        <?php
                        printf(
                            /* translators: %s: URL to Bing Webmaster Tools */
                            esc_html__( 'Also submit your sitemap to %s.', 'native-sitemap-customizer' ),
                            '<a href="https://www.bing.com/webmasters" target="_blank" rel="noopener">Bing Webmaster Tools</a>'
                        );
                        ?>
                    </li>
                    <li>
                        <?php
                        printf(
                            /* translators: %s: sitemap URL */
                            esc_html__( 'Your sitemap URL is: %s', 'native-sitemap-customizer' ),
                            '<a href="' . esc_url( home_url( '/wp-sitemap.xml' ) ) . '" target="_blank" rel="noopener"><code>' . esc_html( home_url( '/wp-sitemap.xml' ) ) . '</code></a>'
                        );
                        ?>
                    </li>
                    <li>
                        <?php esc_html_e( 'Lower "Maximum URLs per sitemap" values can improve site performance, especially on large sites.', 'native-sitemap-customizer' ); ?>
                    </li>
                    <li>
                        <?php esc_html_e( 'Exclude content that you don\'t want search engines to discover through your sitemap.', 'native-sitemap-customizer' ); ?>
                    </li>
                </ul>
            </div>
            
            <!-- Plugins and Services Promo -->
            <div class="ayudawp-nsm-section ayudawp-nsm-promo-cards">
                <h2><?php esc_html_e( 'Need help?', 'native-sitemap-customizer' ); ?></h2>
                <div class="ayudawp-promo-grid">
                    
                    <!-- Card 1: SEO Read More Buttons -->
                    <div class="ayudawp-promo-card">
                        <span class="dashicons dashicons-migrate"></span>
                        <h3><?php esc_html_e( 'Want to improve your blog SEO?', 'native-sitemap-customizer' ); ?></h3>
                        <p><?php esc_html_e( 'Convert "read more" links into buttons to eliminate duplicate links, improve crawl budget and optimize link juice distribution.', 'native-sitemap-customizer' ); ?></p>
                        <a href="#TB_inline?width=770&height=550&inlineId=ayudawp-install-seo-read-more" class="button thickbox">
                            <?php esc_html_e( 'Install SEO Read More Buttons', 'native-sitemap-customizer' ); ?>
                        </a>
                    </div>
                    
                    <!-- Card 2: AI Share & Summarize -->
                    <div class="ayudawp-promo-card">
                        <span class="dashicons dashicons-share"></span>
                        <h3><?php esc_html_e( 'Want to improve your presence in AIs?', 'native-sitemap-customizer' ); ?></h3>
                        <p><?php esc_html_e( 'Install our social sharing buttons plugin for social networks and AIs. Get your visitors to train the AIs while getting you incoming links and encouraging them to share your content.', 'native-sitemap-customizer' ); ?></p>
                        <a href="#TB_inline?width=770&height=550&inlineId=ayudawp-install-ai-share" class="button thickbox">
                            <?php esc_html_e( 'Install AI Share & Summarize', 'native-sitemap-customizer' ); ?>
                        </a>
                    </div>
                    
                    <!-- Card 3: VigIA -->
                    <div class="ayudawp-promo-card">
                        <span class="dashicons dashicons-visibility"></span>
                        <h3><?php esc_html_e( 'Want to know which AIs crawl your site?', 'native-sitemap-customizer' ); ?></h3>
                        <p><?php esc_html_e( 'Monitor and control the activity of over 50 AI crawlers on your site. Detailed analytics, bot blocking and robots.txt management in one plugin.', 'native-sitemap-customizer' ); ?></p>
                        <a href="#TB_inline?width=770&height=550&inlineId=ayudawp-install-vigia" class="button thickbox">
                            <?php esc_html_e( 'Install VigIA', 'native-sitemap-customizer' ); ?>
                        </a>
                    </div>
                    
                    <!-- Card 4: Maintenance Services -->
                    <div class="ayudawp-promo-card">
                        <span class="dashicons dashicons-hammer"></span>
                        <h3><?php esc_html_e( 'Need help with your website?', 'native-sitemap-customizer' ); ?></h3>
                        <p><?php esc_html_e( 'We offer professional maintenance services: security monitoring, regular backups, performance optimization and priority support.', 'native-sitemap-customizer' ); ?></p>
                        <a href="https://mantenimiento.ayudawp.com" target="_blank" rel="noopener" class="button button-primary">
                            <?php esc_html_e( 'Learn more', 'native-sitemap-customizer' ); ?>
                        </a>
                    </div>
                    
                </div>
            </div>
            
            <!-- Hidden plugin installer modals -->
            <div id="ayudawp-install-seo-read-more" style="display:none;">
                <?php $this->render_plugin_installer_modal( 'seo-read-more-buttons-ayudawp' ); ?>
            </div>
            <div id="ayudawp-install-ai-share" style="display:none;">
                <?php $this->render_plugin_installer_modal( 'ai-share-summarize' ); ?>
            </div>
            <div id="ayudawp-install-vigia" style="display:none;">
                <?php $this->render_plugin_installer_modal( 'vigia' ); ?>
            </div>
            
        </div>
        <?php
    }
    
    /**
     * Handle reset settings action
     */
    public function handle_reset() {
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_die( esc_html__( 'You do not have permission to perform this action.', 'native-sitemap-customizer' ) );
        }
        
        check_admin_referer( 'ayudawp_nsm_reset_settings', 'ayudawp_nsm_reset_nonce' );
        
        AyudaWP_NSM_Settings_Register::reset_to_defaults();
        
        // Set transient for success message
        set_transient( 'ayudawp_nsm_reset_success', 1, 30 );

        wp_safe_redirect( admin_url( 'options-general.php?page=native-sitemap-customizer' ) );
        exit;
    }
    
    /**
     * Render plugin installer modal content
     *
     * @param string $plugin_slug Plugin slug from WordPress.org.
     */
    private function render_plugin_installer_modal( $plugin_slug ) {
        // Include plugin install functions
        if ( ! function_exists( 'plugins_api' ) ) {
            require_once ABSPATH . 'wp-admin/includes/plugin-install.php';
        }
        
        $plugin_info = plugins_api( 'plugin_information', array(
            'slug'   => $plugin_slug,
            'fields' => array(
                'sections'       => true,
                'short_description' => true,
                'icons'          => true,
                'banners'        => true,
                'rating'         => true,
                'num_ratings'    => true,
                'downloaded'     => true,
                'active_installs' => true,
                'version'        => true,
                'author'         => true,
                'requires'       => true,
                'tested'         => true,
                'requires_php'   => true,
                'last_updated'   => true,
            ),
        ) );
        
        if ( is_wp_error( $plugin_info ) ) {
            echo '<p>' . esc_html__( 'Could not retrieve plugin information.', 'native-sitemap-customizer' ) . '</p>';
            return;
        }
        
        // Check if plugin is already installed
        $installed_plugins = get_plugins();
        $plugin_file = '';
        foreach ( $installed_plugins as $file => $data ) {
            if ( strpos( $file, $plugin_slug ) !== false ) {
                $plugin_file = $file;
                break;
            }
        }
        
        $is_installed = ! empty( $plugin_file );
        $is_active = $is_installed && is_plugin_active( $plugin_file );
        
        ?>
        <div class="ayudawp-plugin-installer">
            <?php if ( ! empty( $plugin_info->banners['low'] ) ) : ?>
                <div class="plugin-banner">
                    <img src="<?php echo esc_url( $plugin_info->banners['low'] ); ?>" alt="<?php echo esc_attr( $plugin_info->name ); ?>">
                </div>
            <?php endif; ?>
            
            <div class="plugin-header">
                <?php if ( ! empty( $plugin_info->icons['1x'] ) ) : ?>
                    <img src="<?php echo esc_url( $plugin_info->icons['1x'] ); ?>" class="plugin-icon" alt="">
                <?php endif; ?>
                <div class="plugin-title">
                    <h2><?php echo esc_html( $plugin_info->name ); ?></h2>
                    <p class="plugin-author">
                        <?php
                        printf(
                            /* translators: %s: plugin author */
                            esc_html__( 'By %s', 'native-sitemap-customizer' ),
                            wp_kses_post( $plugin_info->author )
                        );
                        ?>
                    </p>
                </div>
            </div>
            
            <div class="plugin-description">
                <?php echo wp_kses_post( $plugin_info->sections['description'] ); ?>
            </div>
            
            <div class="plugin-meta">
                <span><strong><?php esc_html_e( 'Version:', 'native-sitemap-customizer' ); ?></strong> <?php echo esc_html( $plugin_info->version ); ?></span>
                <span><strong><?php esc_html_e( 'Active installs:', 'native-sitemap-customizer' ); ?></strong> <?php echo esc_html( number_format_i18n( $plugin_info->active_installs ) ); ?>+</span>
                <span><strong><?php esc_html_e( 'Tested up to:', 'native-sitemap-customizer' ); ?></strong> <?php echo esc_html( $plugin_info->tested ); ?></span>
                <span><strong><?php esc_html_e( 'Requires PHP:', 'native-sitemap-customizer' ); ?></strong> <?php echo esc_html( $plugin_info->requires_php ); ?>+</span>
            </div>
            
            <div class="plugin-actions">
                <?php if ( $is_active ) : ?>
                    <span class="button button-disabled"><?php esc_html_e( 'Active', 'native-sitemap-customizer' ); ?></span>
                <?php elseif ( $is_installed ) : ?>
                    <a href="<?php echo esc_url( wp_nonce_url( admin_url( 'plugins.php?action=activate&plugin=' . urlencode( $plugin_file ) ), 'activate-plugin_' . $plugin_file ) ); ?>" class="button button-primary">
                        <?php esc_html_e( 'Activate', 'native-sitemap-customizer' ); ?>
                    </a>
                <?php else : ?>
                    <a href="<?php echo esc_url( wp_nonce_url( admin_url( 'update.php?action=install-plugin&plugin=' . urlencode( $plugin_slug ) ), 'install-plugin_' . $plugin_slug ) ); ?>" class="button button-primary">
                        <?php esc_html_e( 'Install Now', 'native-sitemap-customizer' ); ?>
                    </a>
                <?php endif; ?>
                <a href="<?php echo esc_url( 'https://wordpress.org/plugins/' . $plugin_slug . '/' ); ?>" target="_blank" rel="noopener" class="button">
                    <?php esc_html_e( 'More Details', 'native-sitemap-customizer' ); ?>
                </a>
            </div>
        </div>
        <?php
    }
}