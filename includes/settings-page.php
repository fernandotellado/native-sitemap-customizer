<?php
/**
 * Settings page rendering
 * 
 * @since 1.0.0
 * @since 1.5.0 Redesigned layout with aligned grid, info bar, accordion tips, rotative promo.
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
            __( 'Native SEO Sitemap Customizer', 'native-sitemap-customizer' ),
            __( '<> Sitemap', 'native-sitemap-customizer' ),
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
        
        // Thickbox for plugin installer modals in promo banner
        add_thickbox();

        // Native SEO Core shared tokens and primitives. Loaded as a dependency
        // of the host admin.css so its CSS variables (`--nseo-brand`, etc.)
        // and shared classes (`.nseo-notice`) are available throughout.
        wp_enqueue_style(
            'nseo-core-shared',
            AYUDAWP_NSM_PLUGIN_URL . 'native-seo-core/assets/shared.css',
            array(),
            defined( 'NSEO_CORE_VERSION' ) ? NSEO_CORE_VERSION : '1.0.1'
        );

        wp_enqueue_style(
            'ayudawp-nsm-admin',
            AYUDAWP_NSM_PLUGIN_URL . 'assets/css/admin-styles.css',
            array( 'dashicons', 'nseo-core-shared' ),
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
            <h1>
                <span class="dashicons dashicons-embed-generic" style="font-size: 28px; width: 28px; height: 28px; margin-right: 4px; color: #2271b1; vertical-align: middle;"></span>
                <?php echo esc_html( get_admin_page_title() ); ?>
            </h1>

            <?php
            if ( class_exists( 'NSEO_Core_Sibling_Detector', false ) ) {
                NSEO_Core_Sibling_Detector::render( 'native-sitemap-customizer', 'ayudawp-nsm' );
            }
            ?>

            <?php
            // Show noindex warning if applicable
            if ( '0' === get_option( 'blog_public' ) ) {
                $reading_url = admin_url( 'options-reading.php' );
                ?>
                <div class="notice notice-error">
                    <p>
                        <strong><?php esc_html_e( 'Search Engine Visibility Disabled.', 'native-sitemap-customizer' ); ?></strong>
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
                        <strong><?php esc_html_e( 'SEO plugin detected.', 'native-sitemap-customizer' ); ?></strong>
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

            // Static sitemap file detector: physical .xml files in the site root silently
            // bypass the native dynamic sitemap, so we flag them and offer one-click removal.
            if ( class_exists( 'AyudaWP_NSM_Static_Sitemap_Detector' ) ) {
                AyudaWP_NSM_Static_Sitemap_Detector::get_instance()->render_notice();
            }

            settings_errors( 'ayudawp_nsm_messages' );
            ?>
            
            <!-- Sitemap URL info bar -->
            <div class="ayudawp-nsm-info-bar">
                <span class="dashicons dashicons-admin-site-alt3"></span>
                <?php
                printf(
                    /* translators: %s: sitemap URL */
                    esc_html__( 'Your sitemap URL: %s', 'native-sitemap-customizer' ),
                    '<a href="' . esc_url( home_url( '/wp-sitemap.xml' ) ) . '" target="_blank" rel="noopener"><code>' . esc_html( home_url( '/wp-sitemap.xml' ) ) . '</code></a>'
                );
                ?>
            </div>
            
            <form method="post" action="options.php">
                <?php
                settings_fields( 'ayudawp_nsm_settings_group' );
                ?>
                
                <!-- Row-aligned grid: left and right sections share rows -->
                <div class="ayudawp-nsm-settings-grid">
                    
                    <!-- Row 1: Post Types | Post Exclusions -->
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
                    
                    <!-- Row 2: Taxonomies | Term Exclusions -->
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
                    
                    <!-- Row 3: Users | Advanced Settings -->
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
                                            <?php esc_html_e( 'No supported SEO plugin detected. Install Yoast SEO, Rank Math, All in One SEO, SEOPress, The SEO Framework, NoIndexer, Slim SEO, or SureRank to use this feature.', 'native-sitemap-customizer' ); ?>
                                        <?php endif; ?>
                                    </p>
                                </td>
                            </tr>
                            <tr>
                                <th scope="row">
                                    <?php esc_html_e( 'Last modification dates', 'native-sitemap-customizer' ); ?>
                                </th>
                                <td>
                                    <label>
                                        <input type="checkbox"
                                               name="ayudawp_nsm_settings[enable_lastmod]"
                                               value="1"
                                               <?php checked( $settings['enable_lastmod'] ); ?>>
                                        <?php esc_html_e( 'Include lastmod dates in sitemap entries and index', 'native-sitemap-customizer' ); ?>
                                    </label>
                                    <p class="description">
                                        <?php esc_html_e( 'Adds the last modification date to each URL in the sitemap and to every entry in the sitemap index. Google uses this to prioritize crawling of recently updated content.', 'native-sitemap-customizer' ); ?>
                                    </p>
                                </td>
                            </tr>
                        </table>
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
            
            <!-- Tips and Recommendations (collapsible) -->
            <details class="ayudawp-nsm-tips-accordion">
                <summary><?php esc_html_e( 'Tips & Recommendations', 'native-sitemap-customizer' ); ?></summary>
                <div class="ayudawp-nsm-tips-content">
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
                            <?php esc_html_e( 'Lower "Maximum URLs per sitemap" values can improve site performance, especially on large sites.', 'native-sitemap-customizer' ); ?>
                        </li>
                        <li>
                            <?php esc_html_e( 'Exclude content that you don\'t want search engines to discover through your sitemap.', 'native-sitemap-customizer' ); ?>
                        </li>
                        <li>
                            <?php esc_html_e( 'After activating or deactivating an SEO plugin, WooCommerce, or an LMS plugin, save the settings here (even without changes) to flush permalinks. You can also do this from Settings > Permalinks.', 'native-sitemap-customizer' ); ?>
                        </li>
                    </ul>
                </div>
            </details>
            
            <?php
            // Rotative promotional banner — shared across the Native SEO Suite.
            if ( class_exists( 'NSEO_Core_Promo_Banner', false ) ) {
                $promo_banner = new NSEO_Core_Promo_Banner( 'native-sitemap-customizer', 'ayudawp-nsm' );
                $promo_banner->render();
            }
            ?>
            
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
}