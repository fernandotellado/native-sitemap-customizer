<?php
/**
 * Native SEO family sibling detector.
 *
 * Detects which of the Native SEO family plugins are currently active on the
 * site and renders a small "Native SEO Suite detected" box with deep links
 * to each sibling's settings page. Host plugins call this on their own
 * settings screen to surface cross-navigation when the user has multiple
 * family plugins installed.
 *
 * @package NativeSeoCore
 */

// Prevent direct access.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( class_exists( 'NSEO_Core_Sibling_Detector', false ) ) {
	return;
}

/**
 * Detects sibling family plugins and renders a cross-link notice.
 */
class NSEO_Core_Sibling_Detector {

	/**
	 * Canonical list of family plugins.
	 *
	 * Keys are the WordPress.org slugs. Values carry:
	 *   - main_file:   Plugin main file relative to WP_PLUGIN_DIR (for is_plugin_active).
	 *   - name:        Human-readable name (untranslated — consumers translate on display if desired).
	 *   - page_slug:   Settings submenu slug under `options-general.php?page=`.
	 *   - icon:        Dashicon class for the entry.
	 *   - scope:       Short description of what the plugin covers.
	 *
	 * @return array
	 */
	private static function family() {
		return array(
			'native-sitemap-customizer'      => array(
				'main_file' => 'native-seo-meta-tags/native-seo-meta-tags.php',
				'name'      => __( 'Native SEO Meta Tags', 'native-sitemap-customizer' ),
				'page_slug' => 'native-sitemap-customizer',
				'icon'      => 'dashicons-embed-generic',
				'scope'     => __( 'meta, Open Graph, schema', 'native-sitemap-customizer' ),
			),
			'noindexer'                 => array(
				'main_file' => 'noindexer/noindexer.php',
				'name'      => __( 'Native SEO NoIndexer', 'native-sitemap-customizer' ),
				'page_slug' => 'noindexer',
				'icon'      => 'dashicons-embed-generic',
				'scope'     => __( 'search indexation rules', 'native-sitemap-customizer' ),
			),
			'native-sitemap-customizer' => array(
				'main_file' => 'native-sitemap-customizer/native-sitemap-customizer.php',
				'name'      => __( 'Native SEO Sitemap Customizer', 'native-sitemap-customizer' ),
				'page_slug' => 'native-sitemap-customizer',
				'icon'      => 'dashicons-embed-generic',
				'scope'     => __( 'native XML sitemap', 'native-sitemap-customizer' ),
			),
		);
	}

	/**
	 * All family plugin slugs.
	 *
	 * @return array<int, string>
	 */
	public static function family_slugs() {
		return array_keys( self::family() );
	}

	/**
	 * Is the given family slug active on this site?
	 *
	 * @param string $slug Family slug.
	 * @return bool
	 */
	public static function is_sibling_active( $slug ) {
		$family = self::family();

		if ( ! isset( $family[ $slug ] ) ) {
			return false;
		}

		if ( ! function_exists( 'is_plugin_active' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}

		return is_plugin_active( $family[ $slug ]['main_file'] );
	}

	/**
	 * Active siblings, excluding the current host.
	 *
	 * @param string $current_slug Host plugin slug (WP.org slug, not page slug).
	 * @return array Keyed by family slug; values carry name, page_slug, icon, scope.
	 */
	public static function get_active_siblings( $current_slug ) {
		$active = array();

		foreach ( self::family() as $slug => $data ) {
			if ( $slug === $current_slug ) {
				continue;
			}

			if ( self::is_sibling_active( $slug ) ) {
				$active[ $slug ] = $data;
			}
		}

		return $active;
	}

	/**
	 * Render the sibling notice. No output when no siblings are active.
	 *
	 * Host plugin calls this inside its settings page markup. The CSS prefix
	 * scopes styling to the host, so the host's `admin.css` can theme it.
	 *
	 * Expected CSS classes the host may style (replacing {prefix} with its
	 * own CSS prefix, e.g. `nseo`):
	 *   .{prefix}-suite-notice         Outer container.
	 *   .{prefix}-suite-heading        Heading.
	 *   .{prefix}-suite-list           Flex list of sibling cards.
	 *   .{prefix}-suite-card           Individual sibling card.
	 *
	 * @param string $current_slug Host plugin slug.
	 * @param string $css_prefix   CSS class prefix used by the host.
	 */
	public static function render( $current_slug, $css_prefix ) {
		$siblings = self::get_active_siblings( $current_slug );

		if ( empty( $siblings ) ) {
			return;
		}

		$prefix = $css_prefix;
		?>
		<div class="<?php echo esc_attr( $prefix ); ?>-suite-notice">
			<h4 class="<?php echo esc_attr( $prefix ); ?>-suite-heading">
				<span class="dashicons dashicons-networking" aria-hidden="true"></span>
				<?php esc_html_e( 'Native SEO Suite detected', 'native-sitemap-customizer' ); ?>
			</h4>
			<p>
				<?php esc_html_e( 'You have other plugins from the Native SEO family active. Quick access:', 'native-sitemap-customizer' ); ?>
			</p>
			<ul class="<?php echo esc_attr( $prefix ); ?>-suite-list">
				<?php foreach ( $siblings as $slug => $sibling ) : ?>
					<li class="<?php echo esc_attr( $prefix ); ?>-suite-card">
						<span class="dashicons <?php echo esc_attr( $sibling['icon'] ); ?>" aria-hidden="true"></span>
						<a href="<?php echo esc_url( admin_url( 'options-general.php?page=' . $sibling['page_slug'] ) ); ?>">
							<strong><?php echo esc_html( $sibling['name'] ); ?></strong>
						</a>
						<span class="<?php echo esc_attr( $prefix ); ?>-suite-scope"><?php echo esc_html( $sibling['scope'] ); ?></span>
					</li>
				<?php endforeach; ?>
			</ul>
		</div>
		<?php
	}
}
