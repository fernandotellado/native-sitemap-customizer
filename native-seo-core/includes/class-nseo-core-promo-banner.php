<?php
/**
 * Shared promo banner for the Native SEO family of plugins.
 *
 * Renders two random AyudaWP plugins and one random AyudaWP service at the
 * bottom (or side) of a settings page. The host plugin AND any active
 * siblings of the Native SEO Suite are excluded from the plugin rotation —
 * the host slug is passed to the constructor, and `NSEO_Core_Sibling_Detector`
 * is consulted at render time to skip any sibling that is also active.
 *
 * Host plugins are expected to load any Thickbox assets themselves with
 * `add_thickbox()` on the page that renders the banner — the banner's
 * "Install" buttons rely on Thickbox to open the plugin-information modal.
 *
 * @package NativeSeoCore
 */

// Prevent direct access.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( class_exists( 'NSEO_Core_Promo_Banner', false ) ) {
	return;
}

/**
 * Cross-promotion banner for AyudaWP plugins and services.
 */
class NSEO_Core_Promo_Banner {

	/**
	 * Current plugin slug to exclude from recommendations.
	 *
	 * @var string
	 */
	private $current_plugin_slug;

	/**
	 * CSS class prefix. The host plugin provides one (e.g. `nseo`,
	 * `noindexer`, `ayudawp-nsm`) so markup keeps plugin-scoped styling.
	 *
	 * @var string
	 */
	private $css_prefix;

	/**
	 * Constructor.
	 *
	 * @param string $current_plugin_slug WordPress.org slug of the host plugin (excluded from rotation).
	 * @param string $css_prefix          CSS class prefix used on the rendered elements.
	 */
	public function __construct( $current_plugin_slug, $css_prefix ) {
		$this->current_plugin_slug = $current_plugin_slug;
		$this->css_prefix          = $css_prefix;
	}

	/**
	 * Canonical AyudaWP plugins catalog.
	 *
	 * Strings use the host plugin's text domain so WordPress.org extracts
	 * them into each plugin's own .pot. The canonical source lives as a
	 * synced vendored copy — when adopting this file in another host
	 * plugin, sed-replace the literal text domain before committing.
	 *
	 * @return array
	 */
	private function get_plugins_catalog() {
		return array(
			'vigilante'                                                 => array(
				'icon'        => 'dashicons-shield',
				'title'       => __( 'Complete WordPress security', 'native-sitemap-customizer' ),
				'description' => __( 'All-in-one security plugin: firewall, login protection, security headers, 2FA, file integrity monitoring, and activity logging.', 'native-sitemap-customizer' ),
				'button'      => __( 'Install Vigilante', 'native-sitemap-customizer' ),
			),
			'gozer'                                                     => array(
				'icon'        => 'dashicons-admin-network',
				'title'       => __( 'Restrict site access', 'native-sitemap-customizer' ),
				'description' => __( 'Force visitors to log in before accessing your site with extensive exception controls for pages, posts, and user roles.', 'native-sitemap-customizer' ),
				'button'      => __( 'Install Gozer', 'native-sitemap-customizer' ),
			),
			'vigia'                                                     => array(
				'icon'        => 'dashicons-visibility',
				'title'       => __( 'Monitor AI crawler activity', 'native-sitemap-customizer' ),
				'description' => __( 'Track which AI bots visit your site, analyze their behavior, and take control with blocking rules and robots.txt management.', 'native-sitemap-customizer' ),
				'button'      => __( 'Install VigIA', 'native-sitemap-customizer' ),
			),
			'ai-share-summarize'                                        => array(
				'icon'        => 'dashicons-share',
				'title'       => __( 'Boost your AI presence', 'native-sitemap-customizer' ),
				'description' => __( 'Add social sharing and AI summarize buttons. Help visitors share your content and let AIs learn from your site while getting backlinks.', 'native-sitemap-customizer' ),
				'button'      => __( 'Install AI Share & Summarize', 'native-sitemap-customizer' ),
			),
			'ai-content-signals'                                        => array(
				'icon'        => 'dashicons-flag',
				'title'       => __( 'Control AI content usage', 'native-sitemap-customizer' ),
				'description' => __( 'Cloudflare-endorsed plugin to define how AI systems can use your content: for training, search results, or both.', 'native-sitemap-customizer' ),
				'button'      => __( 'Install AI Content Signals', 'native-sitemap-customizer' ),
			),
			'wpo-tweaks'                                                => array(
				'icon'        => 'dashicons-performance',
				'title'       => __( 'Speed up your WordPress', 'native-sitemap-customizer' ),
				'description' => __( 'Comprehensive performance optimizations: critical CSS, lazy loading, cache rules, and 30+ tweaks with zero configuration.', 'native-sitemap-customizer' ),
				'button'      => __( 'Install Zero Config Performance', 'native-sitemap-customizer' ),
			),
			'no-gutenberg'                                              => array(
				'icon'        => 'dashicons-edit-page',
				'title'       => __( 'Back to Classic Editor', 'native-sitemap-customizer' ),
				'description' => __( 'Completely remove Gutenberg, FSE styles, and block widgets. Restore the classic editing experience with better performance.', 'native-sitemap-customizer' ),
				'button'      => __( 'Install No Gutenberg', 'native-sitemap-customizer' ),
			),
			'anticache'                                                 => array(
				'icon'        => 'dashicons-hammer',
				'title'       => __( 'Development toolkit', 'native-sitemap-customizer' ),
				'description' => __( 'Bypass all caching during development. Auto-detects cache plugins, enables debug mode, and includes maintenance screen.', 'native-sitemap-customizer' ),
				'button'      => __( 'Install Anti-Cache Kit', 'native-sitemap-customizer' ),
			),
			'auto-capitalize-names-ayudawp'                             => array(
				'icon'        => 'dashicons-editor-textcolor',
				'title'       => __( 'Fix customer names', 'native-sitemap-customizer' ),
				'description' => __( 'Auto-capitalize names and addresses in WordPress and WooCommerce. Keep invoices and reports professionally formatted.', 'native-sitemap-customizer' ),
				'button'      => __( 'Install Auto Capitalize', 'native-sitemap-customizer' ),
			),
			'easy-actions-scheduler-cleaner-ayudawp'                    => array(
				'icon'        => 'dashicons-database-remove',
				'title'       => __( 'Clean Action Scheduler', 'native-sitemap-customizer' ),
				'description' => __( 'Remove millions of completed, failed, and old actions from WooCommerce Action Scheduler. Reduce database size instantly.', 'native-sitemap-customizer' ),
				'button'      => __( 'Install Scheduler Cleaner', 'native-sitemap-customizer' ),
			),
			'native-seo-meta-tags'                                      => array(
				'icon'        => 'dashicons-embed-generic',
				'title'       => __( 'Automatic SEO meta tags', 'native-sitemap-customizer' ),
				'description' => __( 'Title, meta description, Open Graph, Twitter Card and JSON-LD schema from native WordPress fields. No heavy SEO plugin needed.', 'native-sitemap-customizer' ),
				'button'      => __( 'Install Native SEO Meta Tags', 'native-sitemap-customizer' ),
			),
			'native-sitemap-customizer'                                 => array(
				'icon'        => 'dashicons-embed-generic',
				'title'       => __( 'Customize your sitemap', 'native-sitemap-customizer' ),
				'description' => __( 'Control WordPress native sitemap: exclude post types, taxonomies, specific posts, and authors. No bloat, just options.', 'native-sitemap-customizer' ),
				'button'      => __( 'Install Sitemap Customizer', 'native-sitemap-customizer' ),
			),
			'noindexer'                                                 => array(
				'icon'        => 'dashicons-embed-generic',
				'title'       => __( 'Control search indexing', 'native-sitemap-customizer' ),
				'description' => __( 'Tell search engines what not to index. Apply noindex per post, page, or entire post types with simple override controls.', 'native-sitemap-customizer' ),
				'button'      => __( 'Install NoIndexer', 'native-sitemap-customizer' ),
			),
			'post-visibility-control'                                   => array(
				'icon'        => 'dashicons-hidden',
				'title'       => __( 'Control post visibility', 'native-sitemap-customizer' ),
				'description' => __( 'Hide posts from homepage, archives, feeds, or REST API while keeping them accessible via direct URL.', 'native-sitemap-customizer' ),
				'button'      => __( 'Install Post Visibility', 'native-sitemap-customizer' ),
			),
			'widget-visibility-control'                                 => array(
				'icon'        => 'dashicons-welcome-widgets-menus',
				'title'       => __( 'Smart widget display', 'native-sitemap-customizer' ),
				'description' => __( 'Show or hide widgets based on pages, post types, categories, user roles, and more. Works with any theme.', 'native-sitemap-customizer' ),
				'button'      => __( 'Install Widget Visibility', 'native-sitemap-customizer' ),
			),
			'search-replace-text-blocks'                                => array(
				'icon'        => 'dashicons-search',
				'title'       => __( 'Search & replace in blocks', 'native-sitemap-customizer' ),
				'description' => __( 'Find and replace text across all your Gutenberg blocks. Bulk edit content without touching the database directly.', 'native-sitemap-customizer' ),
				'button'      => __( 'Install Search Replace Blocks', 'native-sitemap-customizer' ),
			),
			'seo-read-more-buttons-ayudawp'                             => array(
				'icon'        => 'dashicons-admin-links',
				'title'       => __( 'Better read more links', 'native-sitemap-customizer' ),
				'description' => __( 'Customize excerpt "read more" links with buttons, custom text, and nofollow option. Improve CTR and SEO.', 'native-sitemap-customizer' ),
				'button'      => __( 'Install SEO Read More', 'native-sitemap-customizer' ),
			),
			'show-only-lowest-prices-in-woocommerce-variable-products'  => array(
				'icon'        => 'dashicons-tag',
				'title'       => __( 'Cleaner variable prices', 'native-sitemap-customizer' ),
				'description' => __( 'Display only the lowest price for WooCommerce variable products instead of confusing price ranges.', 'native-sitemap-customizer' ),
				'button'      => __( 'Install Lowest Price', 'native-sitemap-customizer' ),
			),
			'multiple-sale-prices-scheduler'                            => array(
				'icon'        => 'dashicons-calendar-alt',
				'title'       => __( 'Schedule sale prices', 'native-sitemap-customizer' ),
				'description' => __( 'Set multiple future sale prices for WooCommerce products. Plan promotions in advance with start and end dates.', 'native-sitemap-customizer' ),
				'button'      => __( 'Install Sale Scheduler', 'native-sitemap-customizer' ),
			),
			'easy-store-management-ayudawp'                             => array(
				'icon'        => 'dashicons-store',
				'title'       => __( 'Simplify store management', 'native-sitemap-customizer' ),
				'description' => __( 'Clean up WordPress admin for Store Managers. Hide unnecessary menus, keep only orders, products, and customers, plus quick access shortcuts.', 'native-sitemap-customizer' ),
				'button'      => __( 'Install Easy Store', 'native-sitemap-customizer' ),
			),
			'lightbox-images-for-divi'                                  => array(
				'icon'        => 'dashicons-format-gallery',
				'title'       => __( 'Lightbox for Divi', 'native-sitemap-customizer' ),
				'description' => __( 'Add native lightbox functionality to Divi theme images. No jQuery, fast loading, fully customizable.', 'native-sitemap-customizer' ),
				'button'      => __( 'Install Divi Lightbox', 'native-sitemap-customizer' ),
			),
			'scheduled-posts-showcase'                                  => array(
				'icon'        => 'dashicons-clock',
				'title'       => __( 'Show visitors what is coming up next', 'native-sitemap-customizer' ),
				'description' => __( 'Display your scheduled and future posts on the frontend to gain and retain visits.', 'native-sitemap-customizer' ),
				'button'      => __( 'Install Scheduled Posts Showcase', 'native-sitemap-customizer' ),
			),
			'periscopio'                                                => array(
				'icon'        => 'dashicons-rss',
				'title'       => __( 'Custom Dashboard News', 'native-sitemap-customizer' ),
				'description' => __( 'Add your own custom feeds and links to the news and events dashboard widget and replace WordPress default one.', 'native-sitemap-customizer' ),
				'button'      => __( 'Install Periscope', 'native-sitemap-customizer' ),
			),
			'core-diet'                                                 => array(
				'icon'        => 'dashicons-food',
				'title'       => __( 'Reduce WordPress Fat', 'native-sitemap-customizer' ),
				'description' => __( 'Put your WordPress on a diet. Disable unnecessary default features to improve performance and reduce bloat.', 'native-sitemap-customizer' ),
				'button'      => __( 'Install DietPress', 'native-sitemap-customizer' ),
			),
			'eu-withdrawal-compliance'                                  => array(
				'icon'        => 'dashicons-undo',
				'title'       => __( 'EU withdrawal compliance', 'native-sitemap-customizer' ),
				'description' => __( 'Add the EU online withdrawal function required by Directive 2023/2673 from June 2026. Public form, My Account button, email notice and SHA-256 receipt hash.', 'native-sitemap-customizer' ),
				'button'      => __( 'Install EU Withdrawal', 'native-sitemap-customizer' ),
			),
			'terms-conditions-consent-log'                              => array(
				'icon'        => 'dashicons-yes-alt',
				'title'       => __( 'Tamper-evident consent log', 'native-sitemap-customizer' ),
				'description' => __( 'GDPR art. 7.1 audit trail for any acceptance checkbox: WooCommerce checkout, CF7, WPForms, comments and shortcode. Timestamp, IP, version and SHA-256 sealed text.', 'native-sitemap-customizer' ),
				'button'      => __( 'Install Consent Log', 'native-sitemap-customizer' ),
			),
		);
	}

	/**
	 * AyudaWP services catalog.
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
			'hacked'      => array(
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
			'hosting'     => array(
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
	 * Pick random plugins, excluding the host and any sibling family plugins
	 * already active on the site (so the banner does not pitch an install the
	 * user already has).
	 *
	 * @param int $count Amount to return.
	 * @return array
	 */
	private function get_random_plugins( $count = 2 ) {
		$plugins = $this->get_plugins_catalog();

		// Never advertise the host plugin.
		unset( $plugins[ $this->current_plugin_slug ] );

		// Never advertise already-active siblings.
		if ( class_exists( 'NSEO_Core_Sibling_Detector', false ) ) {
			foreach ( NSEO_Core_Sibling_Detector::family_slugs() as $family_slug ) {
				if ( $family_slug !== $this->current_plugin_slug
					&& NSEO_Core_Sibling_Detector::is_sibling_active( $family_slug )
					&& isset( $plugins[ $family_slug ] )
				) {
					unset( $plugins[ $family_slug ] );
				}
			}
		}

		if ( empty( $plugins ) ) {
			return array();
		}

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
	 * Pick a random service.
	 *
	 * @return array
	 */
	private function get_random_service() {
		$services   = $this->get_services_catalog();
		$random_key = array_rand( $services );

		return $services[ $random_key ];
	}

	/**
	 * Render the promo banner (horizontal, 3 columns).
	 */
	public function render() {
		$plugins = $this->get_random_plugins( 2 );
		$service = $this->get_random_service();
		$prefix  = $this->css_prefix;
		?>
		<div class="<?php echo esc_attr( $prefix ); ?>-promo-notice">
			<h4><?php esc_html_e( 'Starter kit for your site', 'native-sitemap-customizer' ); ?></h4>
			<div class="<?php echo esc_attr( $prefix ); ?>-promo-columns">

				<?php foreach ( $plugins as $slug => $plugin ) : ?>
					<div class="<?php echo esc_attr( $prefix ); ?>-promo-column">
						<span class="dashicons <?php echo esc_attr( $plugin['icon'] ); ?>"></span>
						<h5><?php echo esc_html( $plugin['title'] ); ?></h5>
						<p><?php echo esc_html( $plugin['description'] ); ?></p>
						<a href="<?php echo esc_url( admin_url( 'plugin-install.php?tab=plugin-information&plugin=' . $slug . '&TB_iframe=true&width=772&height=618' ) ); ?>" class="button thickbox">
							<?php echo esc_html( $plugin['button'] ); ?>
						</a>
					</div>
				<?php endforeach; ?>

				<div class="<?php echo esc_attr( $prefix ); ?>-promo-column">
					<span class="dashicons <?php echo esc_attr( $service['icon'] ); ?>"></span>
					<h5><?php echo esc_html( $service['title'] ); ?></h5>
					<p><?php echo esc_html( $service['description'] ); ?></p>
					<a href="<?php echo esc_url( $service['url'] ); ?>" target="_blank" rel="noopener noreferrer" class="button button-primary">
						<?php echo esc_html( $service['button'] ); ?>
					</a>
				</div>

			</div>
		</div>
		<?php
	}

	/**
	 * Render the promo banner as a vertical sidebar (1 column).
	 *
	 * Used on the settings page when the main area is occupied by tabbed
	 * settings and the banner sits to the right.
	 */
	public function render_vertical() {
		$plugins = $this->get_random_plugins( 2 );
		$service = $this->get_random_service();
		$prefix  = $this->css_prefix;
		?>
		<aside class="<?php echo esc_attr( $prefix ); ?>-promo-notice <?php echo esc_attr( $prefix ); ?>-promo-vertical" aria-label="<?php esc_attr_e( 'Starter kit for your site', 'native-sitemap-customizer' ); ?>">
			<h4><?php esc_html_e( 'Starter kit for your site', 'native-sitemap-customizer' ); ?></h4>

			<?php foreach ( $plugins as $slug => $plugin ) : ?>
				<div class="<?php echo esc_attr( $prefix ); ?>-promo-column">
					<span class="dashicons <?php echo esc_attr( $plugin['icon'] ); ?>"></span>
					<h5><?php echo esc_html( $plugin['title'] ); ?></h5>
					<p><?php echo esc_html( $plugin['description'] ); ?></p>
					<a href="<?php echo esc_url( admin_url( 'plugin-install.php?tab=plugin-information&plugin=' . $slug . '&TB_iframe=true&width=772&height=618' ) ); ?>" class="button thickbox">
						<?php echo esc_html( $plugin['button'] ); ?>
					</a>
				</div>
			<?php endforeach; ?>

			<div class="<?php echo esc_attr( $prefix ); ?>-promo-column">
				<span class="dashicons <?php echo esc_attr( $service['icon'] ); ?>"></span>
				<h5><?php echo esc_html( $service['title'] ); ?></h5>
				<p><?php echo esc_html( $service['description'] ); ?></p>
				<a href="<?php echo esc_url( $service['url'] ); ?>" target="_blank" rel="noopener noreferrer" class="button button-primary">
					<?php echo esc_html( $service['button'] ); ?>
				</a>
			</div>
		</aside>
		<?php
	}
}
