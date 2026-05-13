<?php
/**
 * Native SEO Core — shared library for the Native SEO family of plugins.
 *
 * Vendored copy. This file is identical across every host plugin that uses
 * the core (Native SEO Meta Tags, NoIndexer, Native Sitemap Customizer).
 * First-loaded-wins: if another host already loaded a copy earlier in the
 * request, this one returns silently.
 *
 * Host plugins include the core from their bootstrap:
 *
 *     require_once PLUGIN_DIR . 'native-seo-core/native-seo-core.php';
 *
 * Public API classes:
 *   - NSEO_Core_Promo_Banner        Cross-promotion card strip.
 *   - NSEO_Core_Sibling_Detector    "Native SEO Suite detected" notice.
 *
 * @package NativeSeoCore
 * @version 1.0.1
 */

// Prevent direct access.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Another host plugin already loaded a copy of the core. Bail out.
if ( defined( 'NSEO_CORE_VERSION' ) ) {
	return;
}

define( 'NSEO_CORE_VERSION', '1.0.1' );
define( 'NSEO_CORE_DIR', __DIR__ );
define( 'NSEO_CORE_URL', plugin_dir_url( __FILE__ ) );

require_once NSEO_CORE_DIR . '/includes/class-nseo-core-promo-banner.php';
require_once NSEO_CORE_DIR . '/includes/class-nseo-core-sibling-detector.php';
